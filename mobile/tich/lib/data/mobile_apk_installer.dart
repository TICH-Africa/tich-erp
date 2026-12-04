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

    await _ensureInstallPermission();

    final dir = await getTemporaryDirectory();
    final file = File('${dir.path}/tich-mobile-update.apk');
    if (file.existsSync()) {
      await file.delete();
    }

    final response = await _client
        .get(Uri.parse(downloadUrl))
        .timeout(const Duration(minutes: 10));

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        'Could not download the update (${response.statusCode})',
        statusCode: response.statusCode,
      );
    }

    await file.writeAsBytes(response.bodyBytes, flush: true);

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