import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart' show VoidCallback, kDebugMode;
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../config/api_config.dart';
import '../config/mobile_client.dart';
import 'api_client.dart';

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
      downloadPageUrl: json['download_page_url']?.toString() ??
          ApiConfig.webUri('/mobile-app').toString(),
      downloadDirectUrl: json['download_direct_url']?.toString() ??
          ApiConfig.webUri('/mobile-app/download/android').toString(),
      releaseNotes: json['release_notes']?.toString(),
    );
  }

  Map<String, dynamic> toJson() => {
        'version_label': versionLabel,
        'build_number': buildNumber,
        'download_page_url': downloadPageUrl,
        'download_direct_url': downloadDirectUrl,
        'release_notes': releaseNotes,
      };
}

const _skipUpdateCheck = bool.fromEnvironment(
  'SKIP_MOBILE_UPDATE_CHECK',
  defaultValue: false,
);

/// Set `FORCE_MOBILE_UPDATE_CHECK=true` to test the gate in debug (`flutter run --dart-define=...`).
const _forceUpdateCheck = bool.fromEnvironment(
  'FORCE_MOBILE_UPDATE_CHECK',
  defaultValue: false,
);

const _requirementCacheKey = 'tich.mobile_app_release_requirement_v1';

bool mobileAppUpdateChecksEnabled() {
  if (_skipUpdateCheck) return false;
  if (kDebugMode && !_forceUpdateCheck) return false;
  return true;
}

/// Builds requirement data from an API **426** / `mobile_app_update_required` body.
MobileAppReleaseRequirement? mobileAppReleaseRequirementFromBlockedBody(
  Map<String, dynamic> body,
) {
  final code = body['code']?.toString();
  final flagged = body['mobile_app_update_required'] == true;
  if (code != 'mobile_app_update_required' && !flagged) {
    return null;
  }

  final build = (body['required_build_number'] as num?)?.toInt() ?? 0;
  if (build < 1) return null;

  final version =
      body['required_version_label']?.toString().trim() ?? '';
  final page = body['download_page_url']?.toString();
  final direct = body['download_direct_url']?.toString();

  return MobileAppReleaseRequirement(
    versionLabel: version.isNotEmpty ? version : 'latest',
    buildNumber: build,
    downloadPageUrl:
        page ?? ApiConfig.webUri('/mobile-app').toString(),
    downloadDirectUrl: direct ??
        ApiConfig.webUri('/mobile-app/download/android').toString(),
    releaseNotes: body['release_notes']?.toString(),
  );
}

/// Result of a startup / resume update check.
class MobileAppUpdateCheckResult {
  const MobileAppUpdateCheckResult({
    required this.installedBuild,
    required this.installedVersion,
    this.requirement,
    this.fromCache = false,
    this.fetchFailed = false,
  });

  final int installedBuild;
  final String installedVersion;
  final MobileAppReleaseRequirement? requirement;
  final bool fromCache;
  final bool fetchFailed;

  bool get updateRequired {
    final requirement = this.requirement;
    if (requirement == null) return false;
    return mobileAppUpdateRequired(
      requirement: requirement,
      installedBuild: installedBuild,
    );
  }
}

/// Prefetch before [runApp] so the first frame can show the update blocker.
class MobileAppUpdateBootstrap {
  MobileAppUpdateBootstrap._();

  static MobileAppUpdateCheckResult? _prefetched;

  static MobileAppUpdateCheckResult? get prefetched => _prefetched;

  static Future<void> prewarm() async {
    if (!mobileAppUpdateChecksEnabled()) {
      _prefetched = null;
      return;
    }
    _prefetched = await runMobileAppUpdateCheck();
  }

  static void clearPrefetch() {
    _prefetched = null;
  }

  /// API returned 426 — re-run the version check so the update UI can appear.
  static void onServerRejectedOutdatedClient() {
    for (final listener in onServerRejectedOutdatedClientListeners) {
      listener();
    }
  }

  static final List<VoidCallback> onServerRejectedOutdatedClientListeners =
      [];

  static MobileAppReleaseRequirement? _ingestedBlockedRequirement;

  /// Called when any API response indicates the install is below the published build.
  static void ingestServerUpdateBlock(Map<String, dynamic> body) {
    final requirement = mobileAppReleaseRequirementFromBlockedBody(body);
    if (requirement == null) return;
    _ingestedBlockedRequirement = requirement;
    unawaited(_cacheRequirement(requirement));
    onServerRejectedOutdatedClient();
  }

  static MobileAppReleaseRequirement? takeIngestedBlockedRequirement() {
    final requirement = _ingestedBlockedRequirement;
    _ingestedBlockedRequirement = null;
    return requirement;
  }
}

Future<MobileAppUpdateCheckResult> runMobileAppUpdateCheck() async {
  final installedBuild = await currentAppBuildNumber();
  final installedVersion = await currentAppVersionLabel();
  final fetched = await _fetchRequirementFromNetwork();
  if (fetched.requirement != null || !fetched.fetchFailed) {
    return MobileAppUpdateCheckResult(
      installedBuild: installedBuild,
      installedVersion: installedVersion,
      requirement: fetched.requirement,
      fetchFailed: fetched.fetchFailed,
    );
  }

  final cached = await _loadCachedRequirement();
  return MobileAppUpdateCheckResult(
    installedBuild: installedBuild,
    installedVersion: installedVersion,
    requirement: cached,
    fromCache: cached != null,
    fetchFailed: true,
  );
}

Future<MobileAppReleaseRequirement?> fetchMobileAppReleaseRequirement() async {
  final result = await _fetchRequirementFromNetwork();
  return result.requirement ?? _loadCachedRequirement();
}

Future<({MobileAppReleaseRequirement? requirement, bool fetchFailed})>
    _fetchRequirementFromNetwork() async {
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
    if (response.statusCode == 426) {
      final parsed = _decodeJsonObject(response.body);
      final requirement = parsed != null
          ? mobileAppReleaseRequirementFromBlockedBody(parsed)
          : null;
      if (requirement != null) {
        await _cacheRequirement(requirement);
        return (requirement: requirement, fetchFailed: false);
      }
      return (requirement: null, fetchFailed: true);
    }
    if (response.statusCode < 200 || response.statusCode >= 300) {
      return (requirement: null, fetchFailed: true);
    }
    final body = jsonDecode(response.body);
    if (body is! Map<String, dynamic> || body['available'] != true) {
      await _clearCachedRequirement();
      return (requirement: null, fetchFailed: false);
    }
    final requirement = MobileAppReleaseRequirement.fromJson(body);
    await _cacheRequirement(requirement);
    return (requirement: requirement, fetchFailed: false);
  } catch (_) {
    return (requirement: null, fetchFailed: true);
  }
}

Future<void> _cacheRequirement(MobileAppReleaseRequirement requirement) async {
  try {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      _requirementCacheKey,
      jsonEncode(requirement.toJson()),
    );
  } catch (_) {}
}

Future<void> _clearCachedRequirement() async {
  try {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_requirementCacheKey);
  } catch (_) {}
}

Map<String, dynamic>? _decodeJsonObject(String body) {
  try {
    final decoded = jsonDecode(body);
    if (decoded is Map<String, dynamic>) return decoded;
    if (decoded is Map) return Map<String, dynamic>.from(decoded);
  } catch (_) {}
  return null;
}

Future<MobileAppReleaseRequirement?> _loadCachedRequirement() async {
  try {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_requirementCacheKey);
    if (raw == null || raw.isEmpty) return null;
    final decoded = jsonDecode(raw);
    if (decoded is! Map<String, dynamic>) return null;
    return MobileAppReleaseRequirement.fromJson(decoded);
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