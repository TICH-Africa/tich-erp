import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:package_info_plus/package_info_plus.dart';

/// Headers that mark traffic from the official TICH Flutter app.
const Map<String, String> tichMobileClientHeadersBase = {
  'X-TICH-Client': 'mobile',
};

String mobileAppPlatformKey() {
  if (kIsWeb) return 'android';
  if (Platform.isIOS) return 'ios';
  return 'android';
}

PackageInfo? _cachedPackageInfo;

/// Includes build/version so the API can reject outdated installs (even legacy APKs).
Future<Map<String, String>> tichMobileClientHeaders() async {
  _cachedPackageInfo ??= await PackageInfo.fromPlatform();
  final info = _cachedPackageInfo!;
  final build = int.tryParse(info.buildNumber) ?? 0;

  return {
    ...tichMobileClientHeadersBase,
    'X-TICH-App-Build': '$build',
    'X-TICH-App-Version': info.version,
    'X-TICH-App-Platform': mobileAppPlatformKey(),
  };
}