import 'package:flutter/material.dart';

import '../../adaptive/adaptive.dart';
import '../../data/api_client.dart';
import '../../data/employee_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/date_time_pickers.dart';
import '../widgets/tich_form_dialog.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_widgets.dart';
import '../widgets/tich_page_skeleton.dart';
import '../widgets/tich_portal_chrome.dart';
import 'employee_prefetch.dart';
import 'portal_helpers.dart';
import 'time_log_detail_page.dart';

class TimeLogsPage extends StatefulWidget {
  const TimeLogsPage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<TimeLogsPage> createState() => _TimeLogsPageState();
}

class _TimeLogsPageState extends State<TimeLogsPage> {
  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: 'portal.time_logs',
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.timeLogs(),
      mounted: () => mounted,
      scheduleLiveRefresh: _liveRefresh,
    );
  }

  Future<void> _reload() => tichRefreshCached<Map<String, dynamic>>(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.timeLogs(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.time_logs',
    );

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.timeLogs(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.time_logs',
    );
  }

  Future<void> _openWeek() async {
    final data = await _future;
    final meta = Map<String, dynamic>.from(data['meta'] as Map? ?? {});
    var year = (meta['current_year'] as num?)?.toInt() ?? DateTime.now().year;
    var month = (meta['current_month'] as num?)?.toInt() ?? DateTime.now().month;
    var weekOptions = (meta['week_options'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final hold = data['hold'] as Map?;
    if (hold != null) {
      year = (hold['year'] as num?)?.toInt() ?? year;
      month = (hold['month'] as num?)?.toInt() ?? month;
    }
    var weekNumber = (meta['current_week_number'] as num?)?.toInt() ??
        (weekOptions.isNotEmpty
            ? (weekOptions.first['week_number'] as num?)?.toInt() ?? 1
            : 1);

    if (!mounted) return;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) {
        return tichWrapDialogRoute(
          StatefulBuilder(
          builder: (ctx, setModal) {
            var loadingWeeks = weekOptions.isEmpty;

            Future<void> refreshWeeks() async {
              setModal(() => loadingWeeks = true);
              try {
                final res = await widget.api.timeLogWeeks(
                  year: year,
                  month: month,
                );
                setModal(() {
                  weekOptions = (res['weeks'] as List? ?? const [])
                      .map((e) => Map<String, dynamic>.from(e as Map))
                      .toList();
                  final needsAttention = weekOptions
                      .where((w) => w['needs_attention'] == true)
                      .toList();
                  if (needsAttention.isNotEmpty) {
                    weekNumber =
                        (needsAttention.first['week_number'] as num?)?.toInt() ??
                            weekNumber;
                  } else if (weekOptions.isNotEmpty) {
                    weekNumber =
                        (weekOptions.first['week_number'] as num?)?.toInt() ??
                            weekNumber;
                  }
                  loadingWeeks = false;
                });
              } on ApiException catch (e) {
                if (ctx.mounted) {
                  ScaffoldMessenger.of(ctx)
                      .showSnackBar(SnackBar(content: Text(e.message)));
                }
                setModal(() => loadingWeeks = false);
              }
            }

            if (weekOptions.isEmpty) {
              WidgetsBinding.instance.addPostFrameCallback((_) => refreshWeeks());
            }

            return TichFormDialog(
              title: const Text('Open weekly time sheet'),
              scrollable: true,
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                    Row(
                      children: [
                        const Text('Year'),
                        IconButton(
                          onPressed: () => setModal(() => year -= 1),
                          icon: const Icon(Icons.remove),
                        ),
                        Text('$year', style: tichUi(fontWeight: FontWeight.w700)),
                        IconButton(
                          onPressed: () => setModal(() => year += 1),
                          icon: const Icon(Icons.add),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    TichDropdownFormField<int>(
                      value: month,
                      decoration: const InputDecoration(labelText: 'Month'),
                      items: List.generate(
                        12,
                        (i) => DropdownMenuItem(
                          value: i + 1,
                          child: Text(_monthName(i + 1)),
                        ),
                      ),
                      onChanged: (v) async {
                        if (v == null) return;
                        setModal(() => month = v);
                        await refreshWeeks();
                      },
                    ),
                    const SizedBox(height: 8),
                    if (loadingWeeks && weekOptions.isEmpty)
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 8),
                        child: const TichCompactSkeleton(),
                      )
                    else if (weekOptions.isEmpty)
                      const Text('No weeks for this month.')
                    else
                      TichDropdownFormField<int>(
                        value: weekNumber,
                        decoration: const InputDecoration(labelText: 'Week'),
                        items: [
                          for (final w in weekOptions)
                            DropdownMenuItem(
                              value: (w['week_number'] as num).toInt(),
                              child: Text(
                                '${w['label'] ?? 'Week'} · ${w['week_ref'] ?? ''}${w['needs_attention'] == true ? ' · Submit required' : ''}',
                                style: w['needs_attention'] == true
                                    ? const TextStyle(
                                        fontWeight: FontWeight.w700,
                                        color: Color(0xFF9A3412),
                                      )
                                    : null,
                              ),
                            ),
                        ],
                        onChanged: (v) {
                          if (v != null) setModal(() => weekNumber = v);
                        },
                      ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(ctx, false),
                  child: const Text('Cancel'),
                ),
                FilledButton(
                  onPressed: weekOptions.isEmpty || loadingWeeks
                      ? null
                      : () => Navigator.pop(ctx, true),
                  child: const Text('Open week'),
                ),
              ],
            );
          },
        ),
        );
      },
    );
    if (ok != true || !mounted) return;

    try {
      final res = await widget.api.createTimeLog(
        year: year,
        month: month,
        weekNumber: weekNumber,
      );
      final log = Map<String, dynamic>.from(res['log'] as Map? ?? {});
      final id = (log['id'] as num?)?.toInt();
      if (id == null) return;
      if (!mounted) return;
      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => TimeLogDetailPage(api: widget.api, timeLogId: id),
        ),
      );
      _reload();
    } on ApiException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    }
  }

  void _openExisting(int id) {
    EmployeePrefetch.timeLogDetail(widget.api, id);
    Navigator.of(context)
        .push(
      MaterialPageRoute(
        builder: (_) => TimeLogDetailPage(api: widget.api, timeLogId: id),
      ),
    )
        .then((_) => _reload());
  }

  static String _monthName(int month) {
    const names = [
      'January',
      'February',
      'March',
      'April',
      'May',
      'June',
      'July',
      'August',
      'September',
      'October',
      'November',
      'December',
    ];
    return names[month - 1];
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: 'Weekly time sheets',
        portalSecondaryIntro: false,
        floatingActionButton: FloatingActionButton.extended(
          heroTag: 'portal-time-logs',
          onPressed: _openWeek,
          icon: const Icon(Icons.add),
          label: const Text('Open week'),
        ),
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            final merged = tichMergeSnapshot(snap, _dataCache as dynamic, persistKey: 'portal.time_logs');
            if (tichShowLoadingSpinner(snap, merged)) { return tichInstantWaitBody(onRefresh: () async => _reload()); }
            if (merged == null && snap.hasError) {
              return TichErrorRefresh(
                message: snap.error.toString(),
                onRetry: _reload,
              );
            }
            final data = merged! as Map<String, dynamic>;
            final weeks = data['weeks'] as List? ?? const [];
            final hold = data['hold'] as Map?;
            final message = data['message']?.toString();
            if (weeks.isEmpty) {
              return TichPortalPageCanvas(
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        TichEmpty(message ?? 'No weekly time sheets yet.'),
                        const SizedBox(height: 16),
                        AdaptiveFilledButton(
                          onPressed: _openWeek,
                          child: const Text('Open a week'),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }
            return TichPortalPageCanvas(
              child: RefreshIndicator(
              onRefresh: () async => _reload(),
              child: ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 88),
                itemCount: weeks.length + (hold != null ? 1 : 0) + 1,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (context, i) {
                  if (i == 0) {
                    return const TichPortalInBodyHeader(
                      mode: TichPortalHeaderMode.compact,
                      title: '',
                      subtitle: 'Open weeks, submit hours, and track approvals',
                    );
                  }
                  final row = i - 1;
                  if (hold != null && row == 0) {
                    final open = (hold['incomplete_weeks'] as List? ?? const []);
                    return Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF7ED),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: const Color(0xFFFED7AA)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            hold['window_end'] != null
                                ? 'Submit time sheets for ${hold['month_label'] ?? 'this month'} through the week of the 20th (window ends ${hold['window_end']}) to unlock the portal.'
                                : 'Submit time sheets for ${hold['month_label'] ?? 'this month'} through the week of the 20th to unlock the portal.',
                            style: tichUi(fontWeight: FontWeight.w600),
                          ),
                          if (open.isNotEmpty) ...[
                            const SizedBox(height: 8),
                            for (final row in open)
                              Padding(
                                padding: const EdgeInsets.only(bottom: 4),
                                child: Text(
                                  '· ${row['label'] ?? 'Week'} · ${row['week_ref'] ?? ''}',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF9A3412),
                                  ),
                                ),
                              ),
                          ],
                        ],
                      ),
                    );
                  }
                  final idx = hold != null ? row - 1 : row;
                  final w = Map<String, dynamic>.from(weeks[idx] as Map);
                  final id = (w['id'] as num?)?.toInt();
                  return TichPortalSurfaceCard(
                    onTap: id == null ? null : () => _openExisting(id),
                    onTapDown: id == null
                        ? null
                        : (_) => EmployeePrefetch.timeLogDetail(
                              widget.api,
                              id,
                            ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                w['log_code']?.toString() ??
                                    w['week_ref']?.toString() ??
                                    'Time sheet',
                                style: tichUi(fontWeight: FontWeight.w700),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${formatDate(w['week_start'])} → ${formatDate(w['week_end'])}',
                                style: tichUi(
                                  fontSize: 12,
                                  color: TichColors.neutralMuted,
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (w['total_hours'] != null)
                          Padding(
                            padding: const EdgeInsets.only(right: 8),
                            child: Text('${w['total_hours']}h'),
                          ),
                        TichStatusChip(
                          w['status']?.toString() ?? '',
                          tone: toneForStatus(w['status']?.toString()),
                        ),
                        const Icon(Icons.chevron_right, size: 20),
                      ],
                    ),
                  );
                },
              ),
            ),
            );
          },
        ),
      ),
    );
  }
}
