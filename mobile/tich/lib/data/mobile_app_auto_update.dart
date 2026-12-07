import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'mobile_apk_installer.dart';
import 'mobile_app_update.dart';

const _stagedBuildKey = 'tich.mobile_app_staged_apk_build_v1';
const _notifiedBuildKey = 'tich.mobile_app_update_notified_build_v1';
const _appUpdateNotificationId = 91042;
const appUpdateNotificationPayload = 'app_update';

/// Play Store–style sideload updates: download from ICT /mobile-app, then Android install UI.
class MobileAppAutoUpdate {
  MobileAppAutoUpdate({MobileApkInstaller? installer})
      : _installer = installer ?? MobileApkInstaller();

  final MobileApkInstaller _installer;

  static bool installQueuedFromNotification = false;
  static bool _apkPrefetchInFlight = false;

  /// Background download only (no install UI). Used at startup and Workmanager.
  static Future<bool> prefetchApkIfNeeded({
    required MobileAppReleaseRequirement requirement,
  }) async {
    if (!MobileApkInstaller.supported || _apkPrefetchInFlight) {
      return false;
    }

    final staged = await readStagedBuildNumber();
    if (staged == requirement.buildNumber) {
      return true;
    }

    _apkPrefetchInFlight = true;
    try {
      final file = await stagedApkFile();
      await MobileApkInstaller().downloadApkToFile(
        downloadUrl: requirement.downloadDirectUrl,
        destination: file,
      );
      await _rememberStagedBuild(requirement.buildNumber);
      return true;
    } catch (e) {
      if (kDebugMode) {
        debugPrint('APK prefetch failed: $e');
      }
      return false;
    } finally {
      _apkPrefetchInFlight = false;
    }
  }

  static Future<File> stagedApkFile() async {
    final dir = await getApplicationSupportDirectory();
    return File('${dir.path}/tich-mobile-update-staged.apk');
  }

  static Future<int?> readStagedBuildNumber() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final value = prefs.getInt(_stagedBuildKey);
      if (value == null || value < 1) return null;
      final file = await stagedApkFile();
      if (!file.existsSync() || file.lengthSync() < 1024) return null;
      return value;
    } catch (_) {
      return null;
    }
  }

  static Future<void> _rememberStagedBuild(int buildNumber) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setInt(_stagedBuildKey, buildNumber);
    } catch (_) {}
  }

  static Future<void> clearStagedApk() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_stagedBuildKey);
      final file = await stagedApkFile();
      if (file.existsSync()) {
        await file.delete();
      }
    } catch (_) {}
  }

  /// Returns true when an APK for [requirement] is on disk and the installer was opened.
  Future<bool> installStagedIfReady({
    required MobileAppReleaseRequirement requirement,
  }) async {
    if (!MobileApkInstaller.supported) return false;
    final staged = await readStagedBuildNumber();
    if (staged == null || staged != requirement.buildNumber) return false;

    final file = await stagedApkFile();
    await _installer.installApkFile(file);
    return true;
  }

  /// Downloads when needed, then opens Android's update/install screen.
  Future<void> downloadAndInstall({
    required MobileAppReleaseRequirement requirement,
    void Function(double progress)? onProgress,
  }) async {
    if (!MobileApkInstaller.supported) {
      throw StateError('In-app update is only supported on Android.');
    }

    final staged = await readStagedBuildNumber();
    final file = await stagedApkFile();
    if (staged == requirement.buildNumber && file.existsSync()) {
      onProgress?.call(1);
      await _installer.installApkFile(file);
      return;
    }

    await clearStagedApk();

    await _installer.downloadApkToFile(
      downloadUrl: requirement.downloadDirectUrl,
      destination: file,
      onProgress: onProgress,
    );

    await _rememberStagedBuild(requirement.buildNumber);
    await _installer.installApkFile(file);
  }

  /// Background / periodic: prefetch APK and surface a notification when ready.
  static Future<bool> backgroundPrefetchAndNotify({
    required Future<void> Function({
      required String title,
      required String body,
    }) showNotification,
  }) async {
    if (!mobileAppUpdateChecksEnabled() || !MobileApkInstaller.supported) {
      return false;
    }

    final installedBuild = await currentAppBuildNumber();
    final check = await runMobileAppUpdateCheck();
    final requirement = check.requirement;
    if (requirement == null ||
        !mobileAppUpdateRequired(
          requirement: requirement,
          installedBuild: installedBuild,
        )) {
      return false;
    }

    final staged = await readStagedBuildNumber();
    if (staged == requirement.buildNumber) {
      if (!await _markUpdateNotified(requirement.buildNumber)) {
        return false;
      }
      await showNotification(
        title: 'TICH Mobile update ready',
        body:
            'Version ${requirement.versionLabel} is downloaded. Open the app to install.',
      );
      return true;
    }

    final downloaded = await prefetchApkIfNeeded(requirement: requirement);
    if (!downloaded) {
      return false;
    }
    if (!await _markUpdateNotified(requirement.buildNumber)) {
      return true;
    }
    await showNotification(
      title: 'TICH Mobile update ready',
      body:
          'Version ${requirement.versionLabel} is ready. Open TICH to finish installing.',
    );
    return true;
  }

  static int get notificationId => _appUpdateNotificationId;

  static Future<bool> _markUpdateNotified(int buildNumber) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final last = prefs.getInt(_notifiedBuildKey);
      if (last == buildNumber) return false;
      await prefs.setInt(_notifiedBuildKey, buildNumber);
      return true;
    } catch (_) {
      return true;
    }
  }
}