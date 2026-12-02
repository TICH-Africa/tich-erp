import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../adaptive/adaptive.dart';
import '../../data/employee_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/tich_widgets.dart';
import 'portal_helpers.dart';

class AttendanceReportPage extends StatefulWidget {
  const AttendanceReportPage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<AttendanceReportPage> createState() => _AttendanceReportPageState();
}

class _AttendanceReportPageState extends State<AttendanceReportPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabs;
  late Future<Map<String, dynamic>> _weekFuture;
  late Future<Map<String, dynamic>> _monthFuture;
  Object? _weekCache;
  Object? _monthCache;

  @override
  void initState() {
    super.initState();
    _tabs = TabController(length: 2, vsync: this);
    _prime('week');
    _prime('month');
  }

  void _prime(String period) {
    portalPrimeScreen(
      persistKey: 'portal.attendance.report.$period',
      setCache: (c) => period == 'week' ? _weekCache = c : _monthCache = c,
      setFuture: (f) => period == 'week' ? _weekFuture = f : _monthFuture = f,
      fetch: () => widget.api.attendanceReport(period: period),
    );
  }

  Future<void> _reload(String period, {bool fresh = false}) =>
      portalCachedReload(
        mounted: () => mounted,
        setState: setState,
        fetch: () => widget.api.attendanceReport(period: period),
        fetchFresh: () => widget.api.attendanceReport(period: period, fresh: true),
        onData: (data) =>
            period == 'week' ? _weekCache = data : _monthCache = data,
        persistKey: 'portal.attendance.report.$period',
        fresh: fresh,
      );

  @override
  void dispose() {
    _tabs.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final headerBg = isDark ? TichColors.blueDark : TichColors.blue;

    return AdaptiveScaffold(
      title: 'Attendance Report',
      portalSecondaryIntro: false,
      body: TichPortalPageCanvas(
        child: Column(
        children: [
          Material(
            color: headerBg,
            child: TabBar(
              controller: _tabs,
              indicatorColor: TichColors.white,
              labelColor: TichColors.white,
              unselectedLabelColor: TichColors.white.withValues(alpha: 0.7),
              tabs: const [
                Tab(text: 'Weekly'),
                Tab(text: 'Monthly'),
              ],
            ),
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: TichPortalInBodyHeader(
              mode: TichPortalHeaderMode.compact,
              title: '',
              subtitle: 'Weekly and monthly attendance summaries',
            ),
          ),
          Expanded(
            child: TabBarView(
              controller: _tabs,
              children: [
                _ReportTab(
                  period: 'week',
                  future: _weekFuture,
                  cache: _weekCache,
                  onReload: _reload,
                ),
                _ReportTab(
                  period: 'month',
                  future: _monthFuture,
                  cache: _monthCache,
                  onReload: _reload,
                ),
              ],
            ),
          ),
        ],
        ),
      ),
    );
  }
}

class _ReportTab extends StatelessWidget {
  const _ReportTab({
    required this.period,
    required this.future,
    required this.cache,
    required this.onReload,
  });

  final String period;
  final Future<Map<String, dynamic>> future;
  final Object? cache;
  final Future<void> Function(String period, {bool fresh}) onReload;

  @override
  Widget build(BuildContext context) {
  final persistKey = 'portal.attendance.report.$period';
    return FutureBuilder<Map<String, dynamic>>(
      future: future,
      builder: (context, snap) {
        final merged = tichMergeSnapshot(snap, cache as dynamic, persistKey: persistKey);
        if (tichShowLoadingSpinner(snap, merged)) {
          return tichInstantWaitBody(onRefresh: () async => onReload(period));
        }
        if (merged == null && snap.hasError) {
          return TichErrorRefresh(
            message: snap.error.toString(),
            onRetry: () => onReload(period, fresh: true),
          );
        }
        return _AttendanceReportBody(
          data: merged! as Map<String, dynamic>,
          onRefresh: () => onReload(period, fresh: true),
        );
      },
    );
  }
}

class _AttendanceReportBody extends StatelessWidget {
  const _AttendanceReportBody({
    required this.data,
    required this.onRefresh,
  });

  final Map<String, dynamic> data;
  final Future<void> Function() onRefresh;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final pageBg = isDark ? TichColors.darkBackground : TichColors.neutral;
    final cardBg = scheme.surface;
    final heading = scheme.onSurface;
    final muted = scheme.onSurfaceVariant;
    final accent = isDark ? TichColors.blueLight : TichColors.blueDark;
    final borderColor = isDark ? TichColors.darkBorder : TichColors.neutralBorder;

    final current = Map<String, dynamic>.from(data['current'] as Map? ?? {});
    final previous = Map<String, dynamic>.from(data['previous'] as Map? ?? {});
    final daily = (data['daily'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final range = Map<String, dynamic>.from(data['range'] as Map? ?? {});
    final prevRange = Map<String, dynamic>.from(data['previous_range'] as Map? ?? {});
    final onTimeBy = data['on_time_by']?.toString() ?? '08:30';

    final rangeLabel = _formatRange(range);
    final prevRangeLabel = _formatRange(prevRange);

    final segments = _overviewSegments(current);

    return ColoredBox(
      color: pageBg,
      child: RefreshIndicator(
        onRefresh: onRefresh,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
          children: [
            Text(
              rangeLabel,
              style: tichUi(fontSize: 13, color: muted),
            ),
            const SizedBox(height: 4),
            Text(
              'On time by $onTimeBy',
              style: tichUi(fontSize: 12, color: muted),
            ),
            const SizedBox(height: 16),
            Material(
              color: cardBg,
              borderRadius: BorderRadius.circular(16),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 20, 12, 16),
                child: Column(
                  children: [
                    SizedBox(
                      height: 200,
                      child: _AttendanceOverviewChart(segments: segments),
                    ),
                    const SizedBox(height: 4),
                    Wrap(
                      alignment: WrapAlignment.center,
                      spacing: 12,
                      runSpacing: 6,
                      children: segments.map((seg) {
                        return Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Container(
                              width: 8,
                              height: 8,
                              decoration: BoxDecoration(color: seg.color, shape: BoxShape.circle),
                            ),
                            const SizedBox(width: 4),
                            Text(
                              '${seg.label} ${seg.value.toInt()}',
                              style: tichUi(fontSize: 11, color: muted),
                            ),
                          ],
                        );
                      }).toList(),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            Text(
              'This period',
              style: tichUiSans(fontWeight: FontWeight.w700, color: muted, fontSize: 12),
            ),
            const SizedBox(height: 8),
            _MetricRow(
              cardBg: cardBg,
              borderColor: borderColor,
              muted: muted,
              heading: heading,
              metrics: [
                _MetricTile(
                  value: '${current['working_days'] ?? 0}',
                  label: 'Working days',
                  color: accent,
                ),
                _MetricTile(
                  value: '${current['on_time'] ?? 0}',
                  label: 'On time',
                  color: TichColors.green,
                ),
                _MetricTile(
                  value: '${current['late'] ?? 0}',
                  label: 'Late',
                  color: const Color(0xFF7E22CE),
                ),
              ],
            ),
            const SizedBox(height: 8),
            _MetricRow(
              cardBg: cardBg,
              borderColor: borderColor,
              muted: muted,
              heading: heading,
              metrics: [
                _MetricTile(
                  value: '${current['absent'] ?? 0}',
                  label: 'Absent',
                  color: TichColors.danger,
                ),
                _MetricTile(
                  value: '${current['leave'] ?? 0}',
                  label: 'Leave',
                  color: const Color(0xFFEAB308),
                ),
                _MetricTile(
                  value: '${current['missing_clock_out'] ?? 0}',
                  label: 'No clock-out',
                  color: TichColors.grey,
                ),
              ],
            ),
            const SizedBox(height: 20),
            Text(
              'Previous · $prevRangeLabel',
              style: tichUiSans(fontWeight: FontWeight.w700, color: muted, fontSize: 12),
            ),
            const SizedBox(height: 8),
            _MetricRow(
              cardBg: cardBg,
              borderColor: borderColor,
              muted: muted,
              heading: heading,
              comparePrevious: true,
              metrics: [
                _MetricTile(
                  value: '${previous['working_days'] ?? 0}',
                  label: 'Working days',
                  color: TichColors.grey,
                ),
                _MetricTile(
                  value: '${previous['on_time'] ?? 0}',
                  label: 'On time',
                  color: const Color(0xFFEAB308),
                ),
                _MetricTile(
                  value: '${previous['late'] ?? 0}',
                  label: 'Late',
                  color: const Color(0xFFC4B5FD),
                ),
              ],
            ),
            const SizedBox(height: 24),
            Text(
              'Daily report',
              style: TichTheme.display(fontSize: 18, color: accent),
            ),
            const SizedBox(height: 12),
            Material(
              color: cardBg,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
                side: BorderSide(color: borderColor),
              ),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 16, 12, 12),
                child: _DailyHoursChart(
                  daily: daily,
                  accent: accent,
                  muted: muted,
                  isDark: isDark,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  static String _formatRange(Map<String, dynamic> range) {
    final start = range['start']?.toString();
    final end = range['end']?.toString();
    if (start == null || end == null) return '—';
    try {
      final s = DateTime.parse(start);
      final e = DateTime.parse(end);
      final fmt = DateFormat('d MMM');
      return '${fmt.format(s)} – ${fmt.format(e)} ${e.year}';
    } catch (_) {
      return '$start – $end';
    }
  }
}

class _MetricTile {
  const _MetricTile({required this.value, required this.label, required this.color});
  final String value;
  final String label;
  final Color color;
}

class _MetricRow extends StatelessWidget {
  const _MetricRow({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.metrics,
    this.comparePrevious = false,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final List<_MetricTile> metrics;
  final bool comparePrevious;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: metrics.map((m) {
        return Expanded(
          child: Padding(
            padding: const EdgeInsets.only(right: 8),
            child: Material(
              color: cardBg,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
                side: BorderSide(color: borderColor),
              ),
              child: Padding(
                padding: const EdgeInsets.fromLTRB(10, 12, 10, 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      m.value,
                      style: TichTheme.display(
                        fontSize: 22,
                        color: comparePrevious ? muted : heading,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(m.label, style: tichUi(fontSize: 11, color: muted)),
                    const SizedBox(height: 8),
                    Container(
                      height: 3,
                      decoration: BoxDecoration(
                        color: m.color,
                        borderRadius: BorderRadius.circular(99),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      }).toList(),
    );
  }
}

class _OverviewSegment {
  _OverviewSegment({required this.value, required this.color, required this.label});
  final double value;
  final Color color;
  final String label;
}

List<_OverviewSegment> _overviewSegments(Map<String, dynamic> current) {
  final onTime = (current['on_time'] as num?)?.toDouble() ?? 0;
  final late = (current['late'] as num?)?.toDouble() ?? 0;
  final absent = (current['absent'] as num?)?.toDouble() ?? 0;
  final leave = (current['leave'] as num?)?.toDouble() ?? 0;
  final missing = (current['missing_clock_out'] as num?)?.toDouble() ?? 0;
  final rejected = (current['rejected'] as num?)?.toDouble() ?? 0;

  final total = onTime + late + absent + leave + missing + rejected;
  if (total <= 0) {
    return [
      _OverviewSegment(value: 1, color: TichColors.neutralBorder, label: '—'),
    ];
  }

  return [
    if (onTime > 0)
      _OverviewSegment(value: onTime, color: TichColors.green, label: 'On time'),
    if (late > 0)
      _OverviewSegment(value: late, color: const Color(0xFF7E22CE), label: 'Late'),
    if (absent > 0)
      _OverviewSegment(value: absent, color: TichColors.danger, label: 'Absent'),
    if (leave > 0)
      _OverviewSegment(value: leave, color: const Color(0xFFEAB308), label: 'Leave'),
    if (missing > 0)
      _OverviewSegment(value: missing, color: TichColors.grey, label: 'No out'),
    if (rejected > 0)
      _OverviewSegment(value: rejected, color: Colors.black87, label: 'Rejected'),
  ];
}

class _AttendanceOverviewChart extends StatelessWidget {
  const _AttendanceOverviewChart({required this.segments});

  final List<_OverviewSegment> segments;

  @override
  Widget build(BuildContext context) {
    final total = segments.fold<double>(0, (s, e) => s + e.value);
    return Stack(
      alignment: Alignment.center,
      children: [
        CustomPaint(
          size: const Size(double.infinity, 200),
          painter: _DonutChartPainter(segments: segments, total: total),
        ),
        Text(
          'Overview',
          style: tichUiSans(fontSize: 14, fontWeight: FontWeight.w600),
        ),
      ],
    );
  }
}

class _DonutChartPainter extends CustomPainter {
  _DonutChartPainter({required this.segments, required this.total});

  final List<_OverviewSegment> segments;
  final double total;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = math.min(size.width, size.height) * 0.38;
    const stroke = 22.0;

    final track = Paint()
      ..color = TichColors.neutralBorder
      ..style = PaintingStyle.stroke
      ..strokeWidth = stroke
      ..strokeCap = StrokeCap.butt;
    canvas.drawCircle(center, radius, track);

    if (total <= 0) return;

    var start = -math.pi / 2;
    for (final seg in segments) {
      final sweep = (seg.value / total) * 2 * math.pi;
      final paint = Paint()
        ..color = seg.color
        ..style = PaintingStyle.stroke
        ..strokeWidth = stroke
        ..strokeCap = StrokeCap.butt;
      canvas.drawArc(
        Rect.fromCircle(center: center, radius: radius),
        start,
        sweep,
        false,
        paint,
      );
      start += sweep;
    }
  }

  @override
  bool shouldRepaint(covariant _DonutChartPainter oldDelegate) =>
      oldDelegate.segments != segments || oldDelegate.total != total;
}

class _DailyHoursChart extends StatelessWidget {
  const _DailyHoursChart({
    required this.daily,
    required this.accent,
    required this.muted,
    required this.isDark,
  });

  final List<Map<String, dynamic>> daily;
  final Color accent;
  final Color muted;
  final bool isDark;

  @override
  Widget build(BuildContext context) {
    if (daily.isEmpty) {
      return const Padding(
        padding: EdgeInsets.all(16),
        child: TichEmpty('No daily data for this period.'),
      );
    }

    final maxHours = daily.fold<double>(
      1,
      (m, d) => math.max(m, (d['hours'] as num?)?.toDouble() ?? 0),
    );
    final barMaxHeight = 120.0;
    final barWidth = daily.length > 20 ? 10.0 : 14.0;

    final chart = Row(
      crossAxisAlignment: CrossAxisAlignment.end,
      children: daily.map((d) {
        final hours = (d['hours'] as num?)?.toDouble() ?? 0;
        final status = d['status']?.toString() ?? '';
        final h = hours <= 0 ? 6.0 : (hours / maxHours) * barMaxHeight;
        final active = status == 'on_time' || status == 'late' || status == 'open';
        final barColor = switch (status) {
          'late' => const Color(0xFF7E22CE),
          'on_time' => accent,
          'open' => isDark ? TichColors.blueLight : TichColors.blue,
          'absent' => TichColors.danger.withValues(alpha: 0.35),
          'leave' => const Color(0xFFEAB308).withValues(alpha: 0.5),
          _ => muted.withValues(alpha: 0.25),
        };

        return Padding(
          padding: EdgeInsets.only(right: daily.length > 20 ? 4 : 6),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              Container(
                width: barWidth,
                height: h,
                decoration: BoxDecoration(
                  color: barColor,
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(6)),
                ),
              ),
              const SizedBox(height: 6),
              Text(
                d['label']?.toString() ?? '',
                style: tichUi(fontSize: 10, color: active ? accent : muted),
              ),
            ],
          ),
        );
      }).toList(),
    );

    if (daily.length > 14) {
      return SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: chart,
      );
    }
    return chart;
  }
}