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
  bool _manualFallbackDialogOpen = false;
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
    setState(() {
      _installedBuild = result.installedBuild;
      _installedVersion = result.installedVersion;
      _requirement = result.requirement;
      _checking = false;
      _initialCheckComplete = markInitialComplete || _initialCheckComplete;
      _checkFailed = result.fetchFailed && result.requirement == null;
    });
    _scheduleAutoUpdateIfNeeded();
  }

  void _scheduleAutoUpdateIfNeeded() {
    if (!_blocked || _autoUpdateStarted) return;

    if (!kIsWeb && Platform.isIOS && !_iosAutoPrompted) {
      _iosAutoPrompted = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        unawaited(_openDownload());
      });
      return;
    }

    if (!MobileApkInstaller.supported) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _presentManualDownloadFallback(
          reason:
              'Install the latest version from TICH to continue using the app.',
        );
      });
      return;
    }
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
      if (installed) return;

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
        _installError = message;
        _autoUpdateStarted = false;
      });
      _presentManualDownloadFallback(
        reason:
            'The automatic update could not finish. Tap Download update to get the latest APK from tich.africa/mobile-app.\n\n$message',
      );
    } finally {
      if (mounted) {
        setState(() => _installing = false);
      }
    }
  }

  Future<void> _installUpdate() => _runAutoUpdate();

  void _presentManualDownloadFallback({required String reason}) {
    if (!mounted || _manualFallbackDialogOpen || !_blocked) return;
    _manualFallbackDialogOpen = true;
    final requirement = _requirement!;
    unawaited(
      showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) {
          return PopScope(
            canPop: false,
            child: AlertDialog(
              title: const Text('Update required'),
              content: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(reason, style: tichUi(height: 1.4)),
                    const SizedBox(height: 12),
                    Text(
                      'Required: ${requirement.versionLabel} (build ${requirement.buildNumber})',
                      style: tichUi(fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              ),
              actions: [
                FilledButton(
                  onPressed: () {
                    Navigator.of(dialogContext).pop();
                    unawaited(_openDownload());
                  },
                  child: const Text('Download update'),
                ),
                if (MobileApkInstaller.supported)
                  TextButton(
                    onPressed: () {
                      Navigator.of(dialogContext).pop();
                      _autoUpdateStarted = false;
                      unawaited(_runAutoUpdate());
                    },
                    child: const Text('Try automatic install'),
                  ),
              ],
            ),
          );
        },
      ).whenComplete(() {
        _manualFallbackDialogOpen = false;
      }),
    );
  }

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

    return PopScope(
      canPop: false,
      child: Scaffold(
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Update required',
                  style: TichTheme.display(fontSize: 24, color: TichColors.blueDark),
                ),
                const SizedBox(height: 12),
                Expanded(
                  child: SingleChildScrollView(
                    child: _UpdatePromptBody(
                      installedVersion: _installedVersion,
                      installedBuild: _installedBuild,
                      requirement: requirement,
                      installError: _installError,
                      checkFailed: _checkFailed,
                      installing: _installing,
                      downloadProgress: _downloadProgress,
                      androidHint: android,
                    ),
                  ),
                ),
                FilledButton(
                  onPressed: _openDownload,
                  child: const Text('Download update'),
                ),
                const SizedBox(height: 10),
                if (android) ...[
                  OutlinedButton(
                    onPressed: _installing ? null : _installUpdate,
                    child: _installing
                        ? const SizedBox(
                            width: 22,
                            height: 22,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : Text(
                            _installError != null
                                ? 'Retry automatic install'
                                : 'Install update in app',
                          ),
                  ),
                  const SizedBox(height: 10),
                ],
                const SizedBox(height: 10),
                OutlinedButton(
                  onPressed: _installing ? null : _runCheck,
                  child: const Text('Check again'),
                ),
              ],
            ),
          ),
        ),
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

class _UpdatePromptBody extends StatelessWidget {
  const _UpdatePromptBody({
    required this.installedVersion,
    required this.installedBuild,
    required this.requirement,
    required this.installError,
    required this.checkFailed,
    required this.installing,
    this.downloadProgress,
    this.androidHint = false,
  });

  final String installedVersion;
  final int installedBuild;
  final MobileAppReleaseRequirement requirement;
  final String? installError;
  final bool checkFailed;
  final bool installing;
  final double? downloadProgress;
  final bool androidHint;

  @override
  Widget build(BuildContext context) {
    final notes = requirement.releaseNotes?.trim();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          androidHint
              ? 'A newer version is on tich.africa/mobile-app. We try to download and install it automatically; if that fails, use Download update below.'
              : 'This install is out of date. Download the latest version from TICH to continue.',
          style: tichUi(height: 1.4),
        ),
        const SizedBox(height: 12),
        Text('Your version: $installedVersion (build $installedBuild)'),
        Text(
          'Required: ${requirement.versionLabel} (build ${requirement.buildNumber})',
        ),
        if (notes != null && notes.isNotEmpty) ...[
          const SizedBox(height: 8),
          Text('What\'s new', style: tichUi(fontWeight: FontWeight.w600)),
          Text(notes, style: tichUi(fontSize: 13, height: 1.35)),
        ],
        if (installError != null) ...[
          const SizedBox(height: 8),
          Text(installError!, style: tichUi(fontSize: 13, color: TichColors.danger)),
        ],
        if (checkFailed) ...[
          const SizedBox(height: 8),
          Text(
            'Could not reach the server to confirm the latest version. Connect to the internet and tap Check again.',
            style: tichUi(fontSize: 13, color: TichColors.neutralMuted),
          ),
        ],
        if (installing) ...[
          const SizedBox(height: 12),
          if (downloadProgress != null && downloadProgress! > 0) ...[
            LinearProgressIndicator(value: downloadProgress!.clamp(0.0, 1.0)),
            const SizedBox(height: 8),
            Text(
              'Downloading… ${(downloadProgress!.clamp(0.0, 1.0) * 100).round()}%',
              style: tichUi(fontSize: 13, color: TichColors.neutralMuted),
            ),
          ] else
            const Center(child: AdaptiveProgress()),
        ],
      ],
    );
  }
}