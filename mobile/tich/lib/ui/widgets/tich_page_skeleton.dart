import 'package:flutter/material.dart';

import '../../theme/tich_theme.dart';

/// Shimmering placeholder blocks for full-page and inline loading (no spinners).
class TichShimmer extends StatefulWidget {
  const TichShimmer({super.key, required this.child});

  final Widget child;

  @override
  State<TichShimmer> createState() => _TichShimmerState();
}

class _TichShimmerState extends State<TichShimmer>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1400),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return _ShimmerScope(
          t: _controller.value,
          child: child!,
        );
      },
      child: widget.child,
    );
  }
}

class _ShimmerScope extends InheritedWidget {
  const _ShimmerScope({required this.t, required super.child});

  final double t;

  static double of(BuildContext context) {
    return context
            .dependOnInheritedWidgetOfExactType<_ShimmerScope>()
            ?.t ??
        0;
  }

  @override
  bool updateShouldNotify(_ShimmerScope oldWidget) => oldWidget.t != t;
}

class TichSkeletonBox extends StatelessWidget {
  const TichSkeletonBox({
    super.key,
    required this.height,
    this.width,
    this.borderRadius = 12,
    this.onPrimary = false,
  });

  final double height;
  final double? width;
  final double borderRadius;
  /// Lighter blocks on filled buttons (sign-in, submit).
  final bool onPrimary;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final t = _ShimmerScope.of(context);
    final pulse = 0.35 + 0.25 * (1 + _sinWave(t)) / 2;

    Color base;
    Color highlight;
    if (onPrimary) {
      base = Colors.white.withValues(alpha: 0.28 * pulse);
      highlight = Colors.white.withValues(alpha: 0.42 * pulse);
    } else if (isDark) {
      base = TichColors.darkBorder.withValues(alpha: 0.35 + 0.15 * pulse);
      highlight = TichColors.darkBorder.withValues(alpha: 0.55 + 0.15 * pulse);
    } else {
      base = TichColors.neutralMuted.withValues(alpha: 0.12 + 0.08 * pulse);
      highlight = TichColors.neutralMuted.withValues(alpha: 0.2 + 0.1 * pulse);
    }

    final gradient = LinearGradient(
      begin: Alignment(-1 + 2 * t, 0),
      end: Alignment(0 + 2 * t, 0),
      colors: [base, highlight, base],
    );

    return Container(
      height: height,
      width: width,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(borderRadius),
        gradient: gradient,
      ),
    );
  }
}

double _sinWave(double t) {
  return (1 - (2 * (t - 0.5)).abs()).clamp(0.0, 1.0);
}

/// Filled button / compact control busy state.
class TichBusySkeleton extends StatelessWidget {
  const TichBusySkeleton({
    super.key,
    this.width = 56,
    this.height = 14,
    this.onPrimary = false,
  });

  final double width;
  final double height;
  final bool onPrimary;

  @override
  Widget build(BuildContext context) {
    return TichShimmer(
      child: TichSkeletonBox(
        width: width,
        height: height,
        borderRadius: height / 2,
        onPrimary: onPrimary,
      ),
    );
  }
}

/// Small square for toolbar icon slots while an action runs.
class TichIconBusySkeleton extends StatelessWidget {
  const TichIconBusySkeleton({super.key, this.size = 18});

  final double size;

  @override
  Widget build(BuildContext context) {
    return TichShimmer(
      child: TichSkeletonBox(
        width: size,
        height: size,
        borderRadius: 4,
      ),
    );
  }
}

/// Lightweight placeholders shown the same frame a route opens (no blank gap).
class TichPageSkeleton extends StatelessWidget {
  const TichPageSkeleton({super.key, this.cardCount = 4});

  final int cardCount;

  @override
  Widget build(BuildContext context) {
    return TichShimmer(
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const TichSkeletonBox(height: 88, borderRadius: 12),
          const SizedBox(height: 16),
          for (var i = 0; i < cardCount; i++) ...[
            const TichSkeletonBox(height: 72, borderRadius: 12),
            const SizedBox(height: 10),
          ],
        ],
      ),
    );
  }
}

/// Document / PDF viewer loading layout.
class TichDocumentSkeleton extends StatelessWidget {
  const TichDocumentSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return TichShimmer(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Padding(
            padding: EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: TichSkeletonBox(height: 36, borderRadius: 8),
          ),
          const SizedBox(height: 16),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
              child: const TichSkeletonBox(
                height: double.infinity,
                borderRadius: 6,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// List “load more” tail instead of a spinner.
class TichListFooterSkeleton extends StatelessWidget {
  const TichListFooterSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: TichShimmer(
        child: const TichSkeletonBox(height: 72, borderRadius: 12),
      ),
    );
  }
}

/// Modal / dropdown field loading (e.g. week picker).
class TichCompactSkeleton extends StatelessWidget {
  const TichCompactSkeleton({super.key, this.lineCount = 2});

  final int lineCount;

  @override
  Widget build(BuildContext context) {
    return TichShimmer(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            for (var i = 0; i < lineCount; i++) ...[
              TichSkeletonBox(height: i == 0 ? 18 : 14, width: i == 0 ? null : 160),
              if (i < lineCount - 1) const SizedBox(height: 8),
            ],
          ],
        ),
      ),
    );
  }
}