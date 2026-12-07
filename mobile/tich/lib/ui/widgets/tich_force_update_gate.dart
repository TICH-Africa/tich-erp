import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../data/api_client.dart';
import '../../data/mobile_apk_installer.dart';
import '../../data/mobile_app_auto_update.dart';
import '../../data/mobile_app_update.dart';
import '../../adaptive/adaptive.dart';
import '../../theme/tich_theme.dart';
import 'tich_brand_logo.dart';
import 'tich_version_upgrade_dialog.dart';

/// Blocks the app when ICT has published a newer build on /mobile-app (sideload users).
class TichForceUpdateGate extends StatefulWidget {
  const TichForceUpdateGate({super.key, required this.child});

  final Widget child;

  @override
  State<TichForceUpdateGate> createState() => _TichForceUpdateGateState();
}

class _TichForceUpdateGateState extends State<TichForceUpdateGate>
    with WidgetsBindingObserver {
  MobileAppReleaseRequirement? _requirement;
  int _installedBuild = 0;
  String _installedVersion = '';
  bool _checking = true;
  bool _initialCheckComplete = false;
  bool _checkFailed = false;
  bool _installing = false;
  String? _installError;
  double? _downloadProgress;
  bool _autoUpdateStarted = false;
  bool _iosAutoPrompted = false;
  final _autoUpdater = MobileAppAutoUpdate();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    MobileAppUpdateBootstrap.onServerRejectedOutdatedClientListeners
        .add(_onServerRejectedOutdatedClient);
    _applyPrefetchOrCheck();
  }

  @override
  void dispose() {
    MobileAppUpdateBootstrap.onServerRejectedOutdatedClientListeners
        .remove(_onServerRejectedOutdatedClient);
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  void _onServerRejectedOutdatedClient() {
    _runCheck();
  }

  void _applyPrefetchOrCheck() {
    final prefetched = MobileAppUpdateBootstrap.prefetched;
    MobileAppUpdateBootstrap.clearPrefetch();
    if (prefetched != null) {
      _applyCheckResult(prefetched, markInitialComplete: true);
      return;
    }
    _runCheck(markInitialComplete: true);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _runCheck();
    }
  }

  Future<void> _runCheck({bool markInitialComplete = false}) async {
    if (!mobileAppUpdateChecksEnabled()) {
      if (!mounted) return;
      setState(() {
        _checking = false;
        _initialCheckComplete = true;
        _requirement = null;
        _checkFailed = false;
      });
      return;
    }

    if (!_initialCheckComplete) {
      setState(() {
        _checking = true;
        _checkFailed = false;
        _installError = null;
      });
    }

    final ingested = MobileAppUpdateBootstrap.takeIngestedBlockedRequirement();
    if (ingested != null) {
      if (!mounted) return;
      _applyCheckResult(
        MobileAppUpdateCheckResult(
          installedBuild: await currentAppBuildNumber(),
          installedVersion: await currentAppVersionLabel(),
          requirement: ingested,
        ),
        markInitialComplete: markInitialComplete || _initialCheckComplete,
      );
      return;
    }

    final result = await runMobileAppUpdateCheck();

    if (!mounted) return;
    _applyCheckResult(
      result,
      markInitialComplete: markInitialComplete || _initialCheckComplete,
    );
  }

  void _applyCheckResult(
    MobileAppUpdateCheckResult result, {
    required bool markInitialComplete,
  }) {
    final requirement = result.requirement;
    final stillOutdated = requirement != null &&
        mobileAppUpdateRequired(
          requirement: requirement,
          installedBuild: result.installedBuild,
        );

    setState(() {
      _installedBuild = result.installedBuild;
      _installedVersion = result.installedVersion;
      _requirement = requirement;
      _checking = false;
      _initialCheckComplete = markInitialComplete || _initialCheckComplete;
      _checkFailed = result.fetchFailed && result.requirement == null;
      if (stillOutdated) {
        if (!_installing) {
          _autoUpdateStarted = false;
        }
      } else {
        _autoUpdateStarted = false;
        _installError = null;
        _iosAutoPrompted = false;
      }
    });

    if (stillOutdated) {
      unawaited(
        MobileAppAutoUpdate.prefetchApkIfNeeded(requirement: requirement),
      );
    }
    _scheduleAutoUpdateIfNeeded();
  }

  void _scheduleAutoUpdateIfNeeded() {
    if (!_blocked) return;

    if (!kIsWeb && Platform.isIOS) {
      if (!_iosAutoPrompted) {
        _iosAutoPrompted = true;
        WidgetsBinding.instance.addPostFrameCallback((_) {
          unawaited(_openDownload());
        });
      }
      return;
    }

    if (!MobileApkInstaller.supported) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        setState(() {
          _installError ??=
              'Install the latest version from TICH to continue using the app.';
        });
      });
      return;
    }

    if (_autoUpdateStarted || _installing) return;

    if (MobileAppAutoUpdate.installQueuedFromNotification) {
      MobileAppAutoUpdate.installQueuedFromNotification = false;
    }

    _autoUpdateStarted = true;
    WidgetsBinding.instance.addPostFrameCallback((_) {
      unawaited(_runAutoUpdate());
    });
  }

  bool get _blocked {
    final requirement = _requirement;
    if (requirement == null) return false;
    return mobileAppUpdateRequired(
      requirement: requirement,
      installedBuild: _installedBuild,
    );
  }

  Future<void> _openDownload() async {
    final requirement = _requirement;
    if (requirement == null) return;
    final page = Uri.parse(requirement.downloadPageUrl);
    final direct = Uri.parse(requirement.downloadDirectUrl);
    if (await canLaunchUrl(direct)) {
      await launchUrl(direct, mode: LaunchMode.externalApplication);
      return;
    }
    await launchUrl(page, mode: LaunchMode.externalApplication);
  }

  Future<void> _runAutoUpdate() async {
    final requirement = _requirement;
    if (requirement == null || !MobileApkInstaller.supported) {
      await _openDownload();
      return;
    }

    if (!mounted) return;
    setState(() {
      _installing = true;
      _installError = null;
      _downloadProgress = null;
    });

    try {
      final installed = await _autoUpdater.installStagedIfReady(
        requirement: requirement,
      );
      if (installed) {
        if (mounted) {
          setState(() {
            _installing = false;
            _downloadProgress = null;
          });
        }
        return;
      }

      await _autoUpdater.downloadAndInstall(
        requirement: requirement,
        onProgress: (progress) {
          if (!mounted) return;
          setState(() => _downloadProgress = progress);
        },
      );
    } catch (e) {
      if (!mounted) return;
      final message = tichDescribeError(e);
      setState(() {
        _installError =
            'The automatic update could not finish. Tap Update to retry or use the download link below.\n\n$message';
        _autoUpdateStarted = false;
      });
    } finally {
      if (mounted) {
        setState(() => _installing = false);
      }
    }
  }

  Future<void> _installUpdate() => _runAutoUpdate();

  @override
  Widget build(BuildContext context) {
    if (!mobileAppUpdateChecksEnabled()) {
      return widget.child;
    }

    if (!_initialCheckComplete || _checking) {
      return const _UpdateCheckSplash();
    }

    if (_blocked) {
      return _buildFullScreenBlocker();
    }

    return widget.child;
  }

  Widget _buildFullScreenBlocker() {
    final requirement = _requirement!;
    final android = !kIsWeb && Platform.isAndroid;

    VoidCallback onUpdate;
    if (android && MobileApkInstaller.supported) {
      onUpdate = _installUpdate;
    } else {
      onUpdate = _openDownload;
    }

    return PopScope(
      canPop: false,
      child: Stack(
        fit: StackFit.expand,
        children: [
          AbsorbPointer(child: widget.child),
          const ColoredBox(color: Color(0x99000000)),
          SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 28),
                child: TichVersionUpgradeDialog(
                  requirement: requirement,
                  installedVersion: _installedVersion,
                  installedBuild: _installedBuild,
                  installing: _installing,
                  downloadProgress: _downloadProgress,
                  installError: _installError ??
                      (_checkFailed
                          ? 'Could not reach the server. Connect to the internet, then tap Update.'
                          : null),
                  downloadPageUrl: requirement.downloadPageUrl,
                  showRetryInstall:
                      android && MobileApkInstaller.supported && _installError != null,
                  onUpdate: onUpdate,
                  onRetryInstall: _installUpdate,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _UpdateCheckSplash extends StatelessWidget {
  const _UpdateCheckSplash();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(32),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const TichBrandLogo(markSize: 72),
                const SizedBox(height: 24),
                const AdaptiveProgress(),
                const SizedBox(height: 16),
                Text(
                  'Checking for updates…',
                  style: tichUi(color: TichColors.neutralMuted),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
