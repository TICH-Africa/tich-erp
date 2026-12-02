import 'package:flutter/material.dart';

import '../../theme/tich_theme.dart';

/// Shared layout tokens for employee-style portal screens (flat, card-based).
class TichPortalPageColors {
  const TichPortalPageColors({
    required this.pageBg,
    required this.cardBg,
    required this.heading,
    required this.muted,
    required this.accent,
    required this.link,
    required this.hero,
    required this.iconWell,
    required this.border,
    required this.isDark,
  });

  final Color pageBg;
  final Color cardBg;
  final Color heading;
  final Color muted;
  final Color accent;
  final Color link;
  final Color hero;
  final Color iconWell;
  final Color border;
  final bool isDark;

  static TichPortalPageColors of(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    return TichPortalPageColors(
      pageBg: isDark ? TichColors.darkBackground : TichColors.neutral,
      cardBg: scheme.surface,
      heading: scheme.onSurface,
      muted: scheme.onSurfaceVariant,
      accent: isDark ? TichColors.blueLight : TichColors.blueDark,
      link: isDark ? TichColors.blueLight : TichColors.blueDark,
      hero: isDark ? TichColors.blueDark : TichColors.blue,
      iconWell: isDark ? const Color(0xFF24384A) : TichColors.blueLight,
      border: isDark ? TichColors.darkBorder : TichColors.neutralBorder,
      isDark: isDark,
    );
  }

  static const listPadding = EdgeInsets.fromLTRB(16, 12, 16, 24);
}

enum TichPortalHeaderMode { full, compact }

/// In-body page header (employee home, leave, clock-in, payslips pattern).
class TichPortalInBodyHeader extends StatelessWidget {
  const TichPortalInBodyHeader({
    super.key,
    required this.title,
    this.subtitle,
    this.mode = TichPortalHeaderMode.full,
    this.eyebrow = 'TICH IN AFRICA',
    this.trailing,
  });

  final String title;
  final String? subtitle;
  final TichPortalHeaderMode mode;
  final String eyebrow;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final colors = TichPortalPageColors.of(context);

    if (mode == TichPortalHeaderMode.compact) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            eyebrow,
            style: tichUiSans(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.1,
              color: colors.muted,
            ),
          ),
          if (subtitle != null && subtitle!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              subtitle!,
              style: tichUi(fontSize: 14, color: colors.muted, height: 1.3),
            ),
          ],
        ],
      );
    }

    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                eyebrow,
                style: tichUiSans(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.1,
                  color: colors.muted,
                ),
              ),
              Text(
                title,
                style: TichTheme.display(fontSize: 28, color: colors.accent),
              ),
              if (subtitle != null && subtitle!.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(
                  subtitle!,
                  style: tichUi(fontSize: 14, color: colors.muted),
                ),
              ],
            ],
          ),
        ),
        if (trailing != null) trailing!,
      ],
    );
  }
}

class TichPortalSectionHeading extends StatelessWidget {
  const TichPortalSectionHeading(
    this.label, {
    super.key,
    this.trailing,
  });

  final String label;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    final colors = TichPortalPageColors.of(context);
    return Row(
      children: [
        Expanded(
          child: Text(
            label,
            style: TichTheme.display(fontSize: 18, color: colors.accent),
          ),
        ),
        if (trailing != null) trailing!,
      ],
    );
  }
}

/// Bordered surface card matching leave / payslip tiles.
class TichPortalSurfaceCard extends StatelessWidget {
  const TichPortalSurfaceCard({
    super.key,
    required this.child,
    this.onTap,
    this.onTapDown,
    this.padding = const EdgeInsets.all(14),
  });

  final Widget child;
  final VoidCallback? onTap;
  final void Function(TapDownDetails)? onTapDown;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    final colors = TichPortalPageColors.of(context);
    final card = Material(
      color: colors.cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: colors.border),
      ),
      child: Padding(padding: padding, child: child),
    );
    if (onTap == null && onTapDown == null) return card;
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: onTap,
      onTapDown: onTapDown,
      child: card,
    );
  }
}

/// Page background + pull-to-refresh list with optional header block.
class TichPortalScrollFrame extends StatelessWidget {
  const TichPortalScrollFrame({
    super.key,
    required this.onRefresh,
    required this.children,
    this.header,
    this.padding = TichPortalPageColors.listPadding,
    this.physics,
  });

  final Future<void> Function() onRefresh;
  final List<Widget> children;
  final Widget? header;
  final EdgeInsetsGeometry padding;
  final ScrollPhysics? physics;

  @override
  Widget build(BuildContext context) {
    final colors = TichPortalPageColors.of(context);
    return ColoredBox(
      color: colors.pageBg,
      child: RefreshIndicator(
        onRefresh: onRefresh,
        child: ListView(
          physics: physics,
          padding: padding,
          children: [
            if (header != null) ...[
              header!,
              const SizedBox(height: 16),
            ],
            ...children,
          ],
        ),
      ),
    );
  }
}

/// Wraps an arbitrary scrollable or body with the portal page background.
class TichPortalPageCanvas extends StatelessWidget {
  const TichPortalPageCanvas({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
  final colors = TichPortalPageColors.of(context);
    return ColoredBox(color: colors.pageBg, child: child);
  }
}

/// Subtitle under the app bar on pushed portal screens (title stays in the app bar).
class TichPortalSecondaryChrome extends StatelessWidget {
  const TichPortalSecondaryChrome({
    super.key,
    required this.subtitle,
    required this.child,
  });

  final String subtitle;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: TichPortalInBodyHeader(
            mode: TichPortalHeaderMode.compact,
            title: '',
            subtitle: subtitle,
          ),
        ),
        Expanded(child: child),
      ],
    );
  }
}