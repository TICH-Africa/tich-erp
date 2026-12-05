import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';
import 'package:permission_handler/permission_handler.dart';

import 'api_client.dart';

/// Downloads the published APK and opens Android's install / update screen.
/// Works as an in-place update when the new APK uses the same signing key.
class MobileApkInstaller {
  MobileApkInstaller({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;

  static const _channel = MethodChannel('com.tich.africa.tich/apk_update');

  static bool get supported => !kIsWeb && Platform.isAndroid;

  Future<void> downloadAndInstall({required String downloadUrl}) async {
    if (!supported) {
      throw StateError('In-app APK install is only supported on Android.');
    }

    final dir = await getTemporaryDirectory();
    final file = File('${dir.path}/tich-mobile-update.apk');
    await downloadApkToFile(downloadUrl: downloadUrl, destination: file);
    await installApkFile(file);
  }

  Future<void> downloadApkToFile({
    required String downloadUrl,
    required File destination,
    void Function(double progress)? onProgress,
  }) async {
    if (!supported) {
      throw StateError('In-app APK install is only supported on Android.');
    }

    if (destination.existsSync()) {
      await destination.delete();
    }
    if (destination.parent.existsSync() == false) {
      await destination.parent.create(recursive: true);
    }

    final uri = Uri.parse(downloadUrl);
    final request = http.Request('GET', uri)
      ..headers['Accept'] = 'application/vnd.android.package-archive';

    final response = await _client
        .send(request)
        .timeout(const Duration(minutes: 15));

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        'Could not download the update (${response.statusCode})',
        statusCode: response.statusCode,
      );
    }

    final total = response.contentLength ?? 0;
    var received = 0;
    final sink = destination.openWrite();
    try {
      await for (final chunk in response.stream) {
        received += chunk.length;
        sink.add(chunk);
        if (total > 0) {
          onProgress?.call(received / total);
        } else if (received > 0) {
          onProgress?.call(0);
        }
      }
    } finally {
      await sink.close();
    }

    if (total > 0) {
      onProgress?.call(1);
    }
  }

  Future<void> installApkFile(File file) async {
    if (!supported) {
      throw StateError('In-app APK install is only supported on Android.');
    }
    if (!file.existsSync()) {
      throw ApiException('Update file not found.');
    }

    await _ensureInstallPermission();

    try {
      await _channel.invokeMethod<void>('installApk', {'path': file.path});
    } on PlatformException catch (e) {
      throw ApiException(
        e.message ?? 'Could not start the installer.',
      );
    }
  }

  Future<void> _ensureInstallPermission() async {
    if (!Platform.isAndroid) return;

    final status = await Permission.requestInstallPackages.status;
    if (status.isGranted) return;

    final requested = await Permission.requestInstallPackages.request();
    if (!requested.isGranted) {
      throw ApiException(
        'Allow “Install unknown apps” for TICH so updates can install over the current version.',
      );
    }
  }
}