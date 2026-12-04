import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../data/api_client.dart';
import '../../data/mobile_apk_installer.dart';
import '../../data/mobile_app_update.dart';
import '../../theme/tich_theme.dart';
import 'tich_portal_chrome.dart';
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
  bool _checkFailed = false;
  bool _installing = false;
  String? _installError;

  final _apkInstaller = MobileApkInstaller();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _runCheck();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _runCheck();
    }
  }

  Future<void> _runCheck() async {
    if (!mobileAppUpdateChecksEnabled()) {
      if (!mounted) return;
      setState(() {
        _checking = false;
        _requirement = null;
        _checkFailed = false;
      });
      return;
    }

    setState(() {
      _checking = true;
      _checkFailed = false;
      _installError = null;
    });

    final installedBuild = await currentAppBuildNumber();
    final installedVersion = await currentAppVersionLabel();
    final requirement = await fetchMobileAppReleaseRequirement();

    if (!mounted) return;
    setState(() {
      _installedBuild = installedBuild;
      _installedVersion = installedVersion;
      _requirement = requirement;
      _checking = false;
      _checkFailed = requirement == null;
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

  Future<void> _installUpdate() async {
    final requirement = _requirement;
    if (requirement == null || !MobileApkInstaller.supported) {
      await _openDownload();
      return;
    }

    setState(() {
      _installing = true;
      _installError = null;
    });

    try {
      await _apkInstaller.downloadAndInstall(
        downloadUrl: requirement.downloadDirectUrl,
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _installError = tichDescribeError(e);
      });
    } finally {
      if (mounted) {
        setState(() => _installing = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_checking) {
      return widget.child;
    }

    if (!_blocked) {
      return widget.child;
    }

    final requirement = _requirement!;
    final notes = requirement.releaseNotes?.trim();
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
                Text(
                  android
                      ? 'A newer version is available. Install it over this app to continue — same TICH app, no uninstall needed when signing matches.'
                      : 'This install is out of date. Get the latest version from TICH to continue.',
                  style: tichUi(height: 1.4),
                ),
                const SizedBox(height: 16),
                TichPortalSurfaceCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Your version',
                        style: tichUi(fontWeight: FontWeight.w600),
                      ),
                      Text('$_installedVersion (build $_installedBuild)'),
                      const SizedBox(height: 12),
                      Text(
                        'Required',
                        style: tichUi(fontWeight: FontWeight.w600),
                      ),
                      Text(
                        '${requirement.versionLabel} (build ${requirement.buildNumber})',
                      ),
                      if (notes != null && notes.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Text('What\'s new', style: tichUi(fontWeight: FontWeight.w600)),
                        Text(notes, style: tichUi(fontSize: 13, height: 1.35)),
                      ],
                    ],
                  ),
                ),
                if (_installError != null) ...[
                  const SizedBox(height: 12),
                  Text(
                    _installError!,
                    style: tichUi(fontSize: 13, color: TichColors.danger),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'If the phone says the app conflicts with an existing package, uninstall TICH once, then install from tich.africa/mobile-app. '
                    'All ICT releases after that must use the same production signing key so future updates install in place.',
                    style: tichUi(fontSize: 12, height: 1.35, color: TichColors.neutralMuted),
                  ),
                ],
                if (_checkFailed) ...[
                  const SizedBox(height: 12),
                  Text(
                    'Could not confirm the latest version. Check your connection and try again.',
                    style: tichUi(fontSize: 13, color: TichColors.neutralMuted),
                  ),
                ],
                const Spacer(),
                if (android) ...[
                  FilledButton(
                    onPressed: _installing ? null : _installUpdate,
                    child: _installing
                        ? const SizedBox(
                            width: 22,
                            height: 22,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Text('Download and install update'),
                  ),
                  const SizedBox(height: 10),
                  OutlinedButton(
                    onPressed: _installing ? null : _openDownload,
                    child: const Text('Open download page'),
                  ),
                ] else ...[
                  FilledButton(
                    onPressed: _openDownload,
                    child: const Text('Download update'),
                  ),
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