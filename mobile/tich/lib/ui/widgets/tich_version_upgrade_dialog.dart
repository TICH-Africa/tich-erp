import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../data/mobile_app_update.dart';
import '../../adaptive/adaptive.dart';
import '../../theme/tich_theme.dart';

const _ictSupportEmail = 'ict@tich.africa';

/// Mandatory update card — no close button; user must tap Update (or the download link).
class TichVersionUpgradeDialog extends StatelessWidget {
  const TichVersionUpgradeDialog({
    super.key,
    required this.requirement,
    required this.installedVersion,
    required this.installedBuild,
    required this.onUpdate,
    required this.downloadPageUrl,
    this.installing = false,
    this.downloadProgress,
    this.installError,
    this.showRetryInstall = false,
    this.onRetryInstall,
  });

  final MobileAppReleaseRequirement requirement;
  final String installedVersion;
  final int installedBuild;
  final VoidCallback onUpdate;
  final String downloadPageUrl;
  final bool installing;
  final double? downloadProgress;
  final String? installError;
  final bool showRetryInstall;
  final VoidCallback? onRetryInstall;

  static String formatVersionLabel(String raw) {
    final trimmed = raw.trim();
    if (trimmed.isEmpty) return 'Latest';
    return trimmed.toLowerCase().startsWith('v') ? trimmed : 'V$trimmed';
  }

  static List<String> releaseNoteLines(String? notes) {
    final trimmed = notes?.trim();
    if (trimmed == null || trimmed.isEmpty) {
      return const [
        'Fixes and improvements for a smoother experience.',
        'Security and performance updates.',
      ];
    }
    final raw = trimmed.split(RegExp(r'\r?\n'));
    final lines = <String>[];
    for (final line in raw) {
      var item = line.trim();
      if (item.isEmpty) continue;
      item = item.replaceFirst(RegExp(r'^[\-*•]\s*'), '');
      item = item.replaceFirst(RegExp(r'^\d+[\).\s]+'), '');
      if (item.isNotEmpty) lines.add(item);
    }
    return lines.isEmpty ? [trimmed] : lines;
  }

  Future<void> _openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bullets = releaseNoteLines(requirement.releaseNotes);
    final versionLabel = formatVersionLabel(requirement.versionLabel);
    final pageUrl = downloadPageUrl.trim().isNotEmpty
        ? downloadPageUrl
        : requirement.downloadPageUrl;

    return PopScope(
      canPop: false,
      child: Material(
      color: Colors.transparent,
      child: Container(
        constraints: const BoxConstraints(maxWidth: 360),
        decoration: BoxDecoration(
          color: TichColors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: const [
            BoxShadow(
              color: Color(0x33000000),
              blurRadius: 24,
              offset: Offset(0, 8),
            ),
          ],
        ),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(22, 22, 22, 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                'Version Upgrade',
                textAlign: TextAlign.center,
                style: tichUiSans(
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: TichColors.grey,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                versionLabel,
                textAlign: TextAlign.center,
                style: tichUiSans(
                  fontSize: 15,
                  color: TichColors.neutralMuted,
                ),
              ),
              if (installing && installError == null) ...[
                const SizedBox(height: 4),
                Text(
                  'Updating automatically…',
                  textAlign: TextAlign.center,
                  style: tichUiSans(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                    color: TichColors.green,
                  ),
                ),
                const SizedBox(height: 12),
              ] else
                const SizedBox(height: 18),
              ...List.generate(bullets.length, (index) {
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${index + 1}. ',
                        style: tichUi(
                          fontSize: 14,
                          height: 1.45,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Expanded(
                        child: Text(
                          bullets[index],
                          style: tichUi(fontSize: 14, height: 1.45),
                        ),
                      ),
                    ],
                  ),
                );
              }),
              if (installError != null) ...[
                const SizedBox(height: 4),
                Text(
                  installError!,
                  style: tichUi(fontSize: 13, color: TichColors.danger, height: 1.35),
                ),
              ],
              if (installing) ...[
                const SizedBox(height: 14),
                if (downloadProgress != null && downloadProgress! > 0) ...[
                  LinearProgressIndicator(
                    value: downloadProgress!.clamp(0.0, 1.0),
                    minHeight: 6,
                    borderRadius: BorderRadius.circular(4),
                    backgroundColor: TichColors.neutralBorder,
                    color: TichColors.green,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Downloading… ${(downloadProgress!.clamp(0.0, 1.0) * 100).round()}%',
                    textAlign: TextAlign.center,
                    style: tichUiSans(fontSize: 12, color: TichColors.neutralMuted),
                  ),
                ] else
                  const Center(child: AdaptiveProgress()),
              ],
              const SizedBox(height: 18),
              FilledButton(
                onPressed: installing ? null : onUpdate,
                style: FilledButton.styleFrom(
                  backgroundColor: TichColors.green,
                  foregroundColor: TichColors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                  textStyle: tichUiSans(
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                child: const Text('Update'),
              ),
              if (showRetryInstall && onRetryInstall != null) ...[
                const SizedBox(height: 8),
                TextButton(
                  onPressed: installing ? null : onRetryInstall,
                  child: const Text('Try automatic install again'),
                ),
              ],
              const SizedBox(height: 14),
              Text(
                'Or tap the link below to download:',
                textAlign: TextAlign.center,
                style: tichUiSans(fontSize: 12, color: TichColors.neutralMuted),
              ),
              const SizedBox(height: 6),
              Text.rich(
                textAlign: TextAlign.center,
                TextSpan(
                  text: pageUrl,
                  style: tichUiSans(fontSize: 13, color: TichColors.blue).copyWith(
                    decoration: TextDecoration.underline,
                  ),
                  recognizer: TapGestureRecognizer()
                    ..onTap = () => _openUrl(pageUrl),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'Current version: $installedVersion (build $installedBuild)',
                textAlign: TextAlign.center,
                style: tichUiSans(fontSize: 11, color: TichColors.neutralMuted),
              ),
              const SizedBox(height: 4),
              Text.rich(
                textAlign: TextAlign.center,
                TextSpan(
                  style: tichUiSans(fontSize: 11, color: TichColors.neutralMuted),
                  children: [
                    const TextSpan(text: 'Contact us: '),
                    TextSpan(
                      text: _ictSupportEmail,
                      style: const TextStyle(
                        color: TichColors.blue,
                        decoration: TextDecoration.underline,
                      ),
                      recognizer: TapGestureRecognizer()
                        ..onTap = () => _openUrl('mailto:$_ictSupportEmail'),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
      ),
    );
  }
}