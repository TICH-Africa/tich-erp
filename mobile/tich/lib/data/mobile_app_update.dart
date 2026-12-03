import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';

import '../config/api_config.dart';
import '../config/mobile_client.dart';
import '../data/api_client.dart';

class MobileAppReleaseRequirement {
  const MobileAppReleaseRequirement({
    required this.versionLabel,
    required this.buildNumber,
    required this.downloadPageUrl,
    required this.downloadDirectUrl,
    this.releaseNotes,
  });

  final String versionLabel;
  final int buildNumber;
  final String downloadPageUrl;
  final String downloadDirectUrl;
  final String? releaseNotes;

  factory MobileAppReleaseRequirement.fromJson(Map<String, dynamic> json) {
    return MobileAppReleaseRequirement(
      versionLabel: json['version_label']?.toString() ?? '',
      buildNumber: (json['build_number'] as num?)?.toInt() ?? 0,
      downloadPageUrl: json['download_page_url']?.toString() ?? ApiConfig.webUri('/mobile-app').toString(),
      downloadDirectUrl: json['download_direct_url']?.toString() ?? ApiConfig.webUri('/mobile-app/download/android').toString(),
      releaseNotes: json['release_notes']?.toString(),
    );
  }
}

const _skipUpdateCheck = bool.fromEnvironment(
  'SKIP_MOBILE_UPDATE_CHECK',
  defaultValue: false,
);

bool mobileAppUpdateChecksEnabled() {
  if (_skipUpdateCheck) return false;
  if (kDebugMode) return false;
  return true;
}

Future<MobileAppReleaseRequirement?> fetchMobileAppReleaseRequirement() async {
  final platform = mobileAppPlatformKey();
  final uri = ApiConfig.uri('/mobile-app/requirement').replace(
    queryParameters: {'platform': platform},
  );
  try {
    final response = await http
        .get(
          uri,
          headers: {
            'Accept': 'application/json',
            ...(await tichMobileClientHeaders()),
          },
        )
        .timeout(ApiClient.timeout);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      return null;
    }
    final body = jsonDecode(response.body);
    if (body is! Map<String, dynamic> || body['available'] != true) {
      return null;
    }
    return MobileAppReleaseRequirement.fromJson(body);
  } catch (_) {
    return null;
  }
}

Future<int> currentAppBuildNumber() async {
  final info = await PackageInfo.fromPlatform();
  return int.tryParse(info.buildNumber) ?? 0;
}

Future<String> currentAppVersionLabel() async {
  final info = await PackageInfo.fromPlatform();
  return info.version;
}

bool mobileAppUpdateRequired({
  required MobileAppReleaseRequirement requirement,
  required int installedBuild,
}) {
  if (requirement.buildNumber < 1) return false;
  return installedBuild < requirement.buildNumber;
}