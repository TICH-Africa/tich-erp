import 'package:flutter/material.dart';

import '../../adaptive/adaptive.dart';
import '../../data/api_client.dart';
import '../../data/employee_api.dart';
import '../../theme/tich_theme.dart';
import '../widgets/date_time_pickers.dart';
import '../widgets/tich_widgets.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_page_skeleton.dart';
import '../widgets/tich_portal_chrome.dart';
import 'employee_module_nav.dart';
import 'employee_prefetch.dart';
import 'policies_page.dart';
import 'portal_helpers.dart';

class LeavePage extends StatefulWidget {
  const LeavePage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<LeavePage> createState() => _LeavePageState();
}

class _LeavePageState extends State<LeavePage> {
  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;
  _LeaveRequestFilter _requestFilter = _LeaveRequestFilter.all;

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: 'portal.leave',
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.leave(),
    );
  }

  Future<void> _reload({bool fresh = false}) => portalCachedReload(
        mounted: () => mounted,
        setState: setState,
        fetch: () => widget.api.leave(),
        fetchFresh: () => widget.api.leave(fresh: true),
        onData: (data) => _dataCache = data,
        persistKey: 'portal.leave',
        fresh: fresh,
      );

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.leave(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.leave',
    );
  }

  Future<void> _openApply(Map<String, dynamic> data) async {
    final result = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => LeaveApplyPage(api: widget.api, leaveData: data),
      ),
    );
    if (result == true) _reload(fresh: true);
  }

  void _openApplyFromCache() {
    final cached = _dataCache;
    if (cached is Map<String, dynamic>) {
      _openApply(cached);
      return;
    }
    _future.then((data) {
      if (mounted) _openApply(data);
    });
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: 'Leave',
        hideAppBar: true,
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            final merged = tichMergeSnapshot(snap, _dataCache as dynamic, persistKey: 'portal.leave');
            if (tichShowLoadingSpinner(snap, merged)) {
              return tichInstantWaitBody(onRefresh: () async => _reload());
            }
            if (merged == null && snap.hasError) {
              return TichErrorRefresh(
                message: snap.error.toString(),
                onRetry: _reload,
              );
            }
            final data = merged! as Map<String, dynamic>;
            return _LeavePageBody(
              api: widget.api,
              data: data,
              requestFilter: _requestFilter,
              onFilterChanged: (f) => setState(() => _requestFilter = f),
              onReload: _reload,
              onApply: _openApplyFromCache,
            );
          },
        ),
      ),
    );
  }
}

enum _LeaveRequestFilter { all, pending, approved, declined }

class _LeavePageBody extends StatelessWidget {
  const _LeavePageBody({
    required this.api,
    required this.data,
    required this.requestFilter,
    required this.onFilterChanged,
    required this.onReload,
    required this.onApply,
  });

  final EmployeeApi api;
  final Map<String, dynamic> data;
  final _LeaveRequestFilter requestFilter;
  final ValueChanged<_LeaveRequestFilter> onFilterChanged;
  final Future<void> Function({bool fresh}) onReload;
  final VoidCallback onApply;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final pageBg = isDark ? TichColors.darkBackground : TichColors.neutral;
    final cardBg = scheme.surface;
    final heading = scheme.onSurface;
    final muted = scheme.onSurfaceVariant;
    final accentHeading = isDark ? TichColors.blueLight : TichColors.blueDark;
    final linkColor = accentHeading;
    final heroBg = isDark ? TichColors.blueDark : TichColors.blue;
    final iconWell = isDark ? const Color(0xFF24384A) : TichColors.blueLight;
    final borderColor = isDark ? TichColors.darkBorder : TichColors.neutralBorder;

    final balances = (data['balances'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final requests = (data['requests'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final pending = (data['pending_coverages'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();

    final annual = _pickAnnualBalance(balances);
    final otherBalances = balances.where((b) => b != annual).toList();
    final filteredRequests =
        requests.where((r) => _matchesRequestFilter(r, requestFilter)).toList();

    return ColoredBox(
      color: pageBg,
      child: RefreshIndicator(
        onRefresh: () async => onReload(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'TICH IN AFRICA',
                        style: tichUiSans(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 1.1,
                          color: muted,
                        ),
                      ),
                      Text(
                        'Leave',
                        style: TichTheme.display(fontSize: 28, color: accentHeading),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'Manage your time off',
                        style: tichUi(fontSize: 14, color: muted),
                      ),
                    ],
                  ),
                ),
                Material(
                  color: iconWell,
                  shape: const CircleBorder(),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: onApply,
                    child: const SizedBox(
                      width: 44,
                      height: 44,
                      child: Icon(Icons.event_available_outlined, color: TichColors.blueDark),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            if (annual != null)
              _AnnualLeaveHeroCard(
                background: heroBg,
                title: annual['leave_type_name']?.toString() ?? 'Annual leave',
                days: _leaveDaysLabel(annual['balance_days']),
                onApply: onApply,
              )
            else if (balances.isEmpty)
              Material(
                color: heroBg,
                borderRadius: BorderRadius.circular(16),
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Text(
                    'No leave balances on file yet.',
                    style: tichUi(color: TichColors.white),
                  ),
                ),
              ),
            if (otherBalances.isNotEmpty) ...[
              const SizedBox(height: 24),
              Text(
                'Other leave balances',
                style: TichTheme.display(fontSize: 18, color: accentHeading),
              ),
              const SizedBox(height: 12),
              LayoutBuilder(
                builder: (context, constraints) {
                  final tileW = (constraints.maxWidth - 10) / 2;
                  return Wrap(
                    spacing: 10,
                    runSpacing: 10,
                    children: otherBalances
                        .map(
                          (b) => _OtherBalanceTile(
                            width: tileW,
                            cardBg: cardBg,
                            borderColor: borderColor,
                            muted: muted,
                            heading: heading,
                            name: b['leave_type_name']?.toString() ?? 'Leave',
                            days: _leaveDaysLabel(b['balance_days']),
                          ),
                        )
                        .toList(),
                  );
                },
              ),
            ],
            if (pending.isNotEmpty) ...[
              const SizedBox(height: 24),
              Text(
                'Stand-in requests',
                style: TichTheme.display(fontSize: 18, color: accentHeading),
              ),
              const SizedBox(height: 12),
              ...pending.map(
                (c) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _StandInCoverageCard(
                    cardBg: cardBg,
                    borderColor: borderColor,
                    muted: muted,
                    heading: heading,
                    coverage: c,
                    onAccept: () async {
                      try {
                        await api.acceptCoverage((c['id'] as num).toInt());
                        onReload(fresh: true);
                      } on ApiException catch (e) {
                        if (!context.mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(e.message)),
                        );
                      }
                    },
                    onDecline: () async {
                      try {
                        await api.declineCoverage((c['id'] as num).toInt());
                        onReload(fresh: true);
                      } on ApiException catch (e) {
                        if (!context.mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(e.message)),
                        );
                      }
                    },
                  ),
                ),
              ),
            ],
            const SizedBox(height: 24),
            Row(
              children: [
                Expanded(
                  child: Text(
                    'My requests',
                    style: TichTheme.display(fontSize: 18, color: accentHeading),
                  ),
                ),
                TextButton(
                  onPressed: () => onFilterChanged(_LeaveRequestFilter.all),
                  style: TextButton.styleFrom(foregroundColor: linkColor),
                  child: Text(
                    'View all',
                    style: tichUiSans(
                      fontWeight: FontWeight.w600,
                      color: linkColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            _LeaveFilterPills(
              selected: requestFilter,
              heroBg: heroBg,
              cardBg: cardBg,
              muted: muted,
              heading: heading,
              borderColor: borderColor,
              onSelected: onFilterChanged,
            ),
            const SizedBox(height: 12),
            if (filteredRequests.isEmpty)
              _RequestsEmptyCard(
                cardBg: cardBg,
                borderColor: borderColor,
                muted: muted,
                heading: heading,
                iconWell: iconWell,
                accent: accentHeading,
                onCreate: onApply,
              )
            else
              ...filteredRequests.map(
                (r) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _LeaveRequestCard(
                    cardBg: cardBg,
                    borderColor: borderColor,
                    muted: muted,
                    heading: heading,
                    request: r,
                    onCancel: r['editable'] == true
                        ? () async {
                            try {
                              await api.cancelLeave((r['id'] as num).toInt());
                              onReload(fresh: true);
                            } on ApiException catch (e) {
                              if (!context.mounted) return;
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(e.message)),
                              );
                            }
                          }
                        : null,
                  ),
                ),
              ),
            const SizedBox(height: 16),
            Center(
              child: TextButton.icon(
                onPressed: () {
                  EmployeePrefetch.policies(api);
                  employeePushPage(context, api, PoliciesPage(api: api));
                },
                icon: Icon(Icons.menu_book_outlined, size: 18, color: linkColor),
                label: Text(
                  'View employee leave policy',
                  style: tichUiSans(fontWeight: FontWeight.w600, color: linkColor),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

Map<String, dynamic>? _pickAnnualBalance(List<Map<String, dynamic>> balances) {
  if (balances.isEmpty) return null;
  for (final b in balances) {
    final name = (b['leave_type_name'] ?? '').toString().toLowerCase();
    if (name.contains('annual')) return b;
  }
  return balances.first;
}

String _leaveDaysLabel(dynamic value) {
  final n = (value as num?)?.toDouble();
  if (n == null) return '0';
  if (n == n.roundToDouble()) return '${n.toInt()}';
  return n.toStringAsFixed(1);
}

bool _matchesRequestFilter(Map<String, dynamic> r, _LeaveRequestFilter filter) {
  final status = (r['overall_status'] ?? '').toString().toLowerCase();
  return switch (filter) {
    _LeaveRequestFilter.all => true,
    _LeaveRequestFilter.pending =>
      status.contains('pending') || status.contains('await'),
    _LeaveRequestFilter.approved => status.contains('approv'),
    _LeaveRequestFilter.declined =>
      status.contains('declin') || status.contains('reject') || status.contains('cancel'),
  };
}

class _AnnualLeaveHeroCard extends StatelessWidget {
  const _AnnualLeaveHeroCard({
    required this.background,
    required this.title,
    required this.days,
    required this.onApply,
  });

  final Color background;
  final String title;
  final String days;
  final VoidCallback onApply;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: background,
      borderRadius: BorderRadius.circular(16),
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    '$title balance',
                    style: tichUiSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: TichColors.white.withValues(alpha: 0.92),
                    ),
                  ),
                ),
                Icon(Icons.event_available, color: TichColors.white.withValues(alpha: 0.9)),
              ],
            ),
            const SizedBox(height: 14),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  days,
                  style: TichTheme.display(fontSize: 40, color: TichColors.white, height: 1),
                ),
                const SizedBox(width: 8),
                Padding(
                  padding: const EdgeInsets.only(bottom: 6),
                  child: Text(
                    'days available',
                    style: tichUi(fontSize: 14, color: TichColors.white.withValues(alpha: 0.88)),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              'Your remaining $title balance',
              style: tichUi(fontSize: 13, color: TichColors.white.withValues(alpha: 0.85)),
            ),
            const SizedBox(height: 16),
            Material(
              color: TichColors.white,
              borderRadius: BorderRadius.circular(999),
              child: InkWell(
                borderRadius: BorderRadius.circular(999),
                onTap: onApply,
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(Icons.add, color: background, size: 20),
                      const SizedBox(width: 6),
                      Text(
                        'Apply for leave',
                        style: tichUiSans(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: background,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _OtherBalanceTile extends StatelessWidget {
  const _OtherBalanceTile({
    required this.width,
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.name,
    required this.days,
  });

  final double width;
  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final String name;
  final String days;

  @override
  Widget build(BuildContext context) {
    final style = _leaveTypeStyle(name, Theme.of(context).brightness == Brightness.dark);
    return SizedBox(
      width: width,
      child: Material(
        color: cardBg,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(12),
          side: BorderSide(color: borderColor),
        ),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(
                  color: style.well,
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Icon(style.icon, size: 18, color: style.ink),
              ),
              const SizedBox(height: 10),
              Text(name, style: tichUiSans(fontSize: 12, color: muted)),
              const SizedBox(height: 4),
              Text.rich(
                TextSpan(
                  children: [
                    TextSpan(
                      text: days,
                      style: TichTheme.display(fontSize: 20, color: heading),
                    ),
                    TextSpan(
                      text: ' days',
                      style: tichUi(fontSize: 13, color: muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _LeaveTypeStyle {
  const _LeaveTypeStyle({required this.well, required this.ink, required this.icon});
  final Color well;
  final Color ink;
  final IconData icon;
}

_LeaveTypeStyle _leaveTypeStyle(String name, bool isDark) {
  final n = name.toLowerCase();
  if (n.contains('sick')) {
    return _LeaveTypeStyle(
      well: isDark ? const Color(0xFF1E3A24) : TichColors.greenLight,
      ink: isDark ? TichColors.greenLight : TichColors.greenDark,
      icon: Icons.medical_services_outlined,
    );
  }
  if (n.contains('compassion')) {
    return _LeaveTypeStyle(
      well: isDark ? const Color(0xFF2E2438) : const Color(0xFFF3E8FF),
      ink: isDark ? const Color(0xFFD8B4FE) : const Color(0xFF7E22CE),
      icon: Icons.favorite_border,
    );
  }
  if (n.contains('bereav') || n.contains('mourning')) {
    return _LeaveTypeStyle(
      well: isDark ? const Color(0xFF2A2E35) : TichColors.neutral,
      ink: mutedInk(isDark),
      icon: Icons.volunteer_activism_outlined,
    );
  }
  if (n.contains('matern') || n.contains('patern')) {
    return _LeaveTypeStyle(
      well: isDark ? const Color(0xFF3D2A32) : const Color(0xFFFFE4EC),
      ink: isDark ? const Color(0xFFF9A8D4) : const Color(0xFFBE185D),
      icon: Icons.child_care_outlined,
    );
  }
  if (n.contains('study') || n.contains('exam')) {
    return _LeaveTypeStyle(
      well: isDark ? const Color(0xFF1E3348) : TichColors.blueLight,
      ink: isDark ? TichColors.blueLight : TichColors.blueDark,
      icon: Icons.school_outlined,
    );
  }
  return _LeaveTypeStyle(
    well: isDark ? const Color(0xFF3D3420) : TichColors.warningSoft,
    ink: isDark ? TichColors.warningSoft : TichColors.warningText,
    icon: Icons.calendar_month_outlined,
  );
}

Color mutedInk(bool isDark) =>
    isDark ? TichColors.darkOnSurface : TichColors.grey;

class _LeaveFilterPills extends StatelessWidget {
  const _LeaveFilterPills({
    required this.selected,
    required this.heroBg,
    required this.cardBg,
    required this.muted,
    required this.heading,
    required this.borderColor,
    required this.onSelected,
  });

  final _LeaveRequestFilter selected;
  final Color heroBg;
  final Color cardBg;
  final Color muted;
  final Color heading;
  final Color borderColor;
  final ValueChanged<_LeaveRequestFilter> onSelected;

  @override
  Widget build(BuildContext context) {
    Widget pill(String label, _LeaveRequestFilter value) {
      final on = selected == value;
      return Padding(
        padding: const EdgeInsets.only(right: 8),
        child: Material(
          color: on ? heroBg : cardBg,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(999),
            side: BorderSide(color: on ? heroBg : borderColor),
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(999),
            onTap: () => onSelected(value),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
              child: Text(
                label,
                style: tichUiSans(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: on ? TichColors.white : heading,
                ),
              ),
            ),
          ),
        ),
      );
    }

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          pill('All', _LeaveRequestFilter.all),
          pill('Pending', _LeaveRequestFilter.pending),
          pill('Approved', _LeaveRequestFilter.approved),
          pill('Declined', _LeaveRequestFilter.declined),
        ],
      ),
    );
  }
}

class _RequestsEmptyCard extends StatelessWidget {
  const _RequestsEmptyCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.iconWell,
    required this.accent,
    required this.onCreate,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Color iconWell;
  final Color accent;
  final VoidCallback onCreate;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 28, 20, 24),
        child: Column(
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(color: iconWell, shape: BoxShape.circle),
              child: Icon(Icons.event_busy_outlined, color: accent, size: 28),
            ),
            const SizedBox(height: 14),
            Text(
              'No leave requests yet',
              style: TichTheme.display(fontSize: 17, color: heading),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 8),
            Text(
              'Your leave applications and their approval status will appear here.',
              textAlign: TextAlign.center,
              style: tichUi(fontSize: 14, color: muted, height: 1.35),
            ),
            const SizedBox(height: 14),
            TextButton.icon(
              onPressed: onCreate,
              icon: Icon(Icons.add, size: 18, color: accent),
              label: Text(
                'Create a request',
                style: tichUiSans(fontWeight: FontWeight.w700, color: accent),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _LeaveRequestCard extends StatelessWidget {
  const _LeaveRequestCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.request,
    this.onCancel,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Map<String, dynamic> request;
  final VoidCallback? onCancel;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    request['leave_type_name']?.toString() ?? 'Leave',
                    style: tichUi(fontWeight: FontWeight.w700, color: heading),
                  ),
                ),
                TichStatusChip(
                  request['overall_status']?.toString() ?? '',
                  tone: toneForStatus(request['overall_status']?.toString()),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              '${request['start_date']} → ${request['end_date']} · ${request['days_requested']} day(s)',
              style: tichUi(fontSize: 13, color: muted),
            ),
            if (request['reason'] != null &&
                request['reason'].toString().trim().isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                request['reason'].toString(),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: tichUi(fontSize: 12, color: muted),
              ),
            ],
            if (onCancel != null) ...[
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton(
                  onPressed: onCancel,
                  child: const Text('Cancel request'),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _StandInCoverageCard extends StatelessWidget {
  const _StandInCoverageCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.coverage,
    required this.onAccept,
    required this.onDecline,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Map<String, dynamic> coverage;
  final VoidCallback onAccept;
  final VoidCallback onDecline;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: borderColor),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              '${coverage['applicant']} · ${coverage['leave_type']}',
              style: tichUi(fontWeight: FontWeight.w700, color: heading),
            ),
            const SizedBox(height: 4),
            Text(
              '${coverage['start_date']} → ${coverage['end_date']}',
              style: tichUi(fontSize: 12, color: muted),
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(onPressed: onDecline, child: const Text('Decline')),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: FilledButton(onPressed: onAccept, child: const Text('Accept')),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class LeaveApplyPage extends StatefulWidget {
  const LeaveApplyPage({
    super.key,
    required this.api,
    required this.leaveData,
  });

  final EmployeeApi api;
  final Map<String, dynamic> leaveData;

  @override
  State<LeaveApplyPage> createState() => _LeaveApplyPageState();
}

class _LeaveApplyPageState extends State<LeaveApplyPage> {
  final _reason = TextEditingController();
  int? _typeId;
  DateTime? _start;
  DateTime? _end;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  Future<void> _pickDate({required bool start}) async {
    final today = DateTime.now();
    final todayDate = DateTime(today.year, today.month, today.day);
    final picked = await pickDateOnly(
      context,
      initial: start ? (_start ?? todayDate) : (_end ?? _start ?? todayDate),
      firstDate: todayDate,
      lastDate: todayDate.add(const Duration(days: 365)),
    );
    if (picked == null) return;
    setState(() {
      if (start) {
        _start = picked;
        if (_end != null && _end!.isBefore(picked)) _end = picked;
      } else {
        _end = picked;
      }
    });
  }

  Future<void> _submit() async {
    if (_typeId == null || _start == null || _end == null || _reason.text.trim().isEmpty) {
      setState(() => _error = 'Leave type, dates, and reason are required.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.api.submitLeave({
        'leave_type_id': _typeId,
        'start_date': dateApi.format(_start!),
        'end_date': dateApi.format(_end!),
        'reason': _reason.text.trim(),
      });
      if (!mounted) return;
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final types = (widget.leaveData['leave_types'] as List? ?? const [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();

    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final reasonFill = isDark ? const Color(0xFF1F2C34) : const Color(0xFFF0F2F5);
    final reasonBorder = isDark ? const Color(0xFF2A3942) : const Color(0xFFE9EDEF);

    return AdaptiveScaffold(
      title: 'Apply for leave',
      body: TichPortalSecondaryChrome(
        subtitle: 'Submit a new leave request to HR',
        child: ListView(
        padding: TichPortalPageColors.listPadding,
        children: [
          TichDropdownFormField<int>(
            value: _typeId,
            decoration: const InputDecoration(labelText: 'Leave type'),
            items: types
                .map(
                  (t) => DropdownMenuItem(
                    value: (t['id'] as num).toInt(),
                    child: Text(
                      '${t['name']} (${t['available_balance']} left)',
                    ),
                  ),
                )
                .toList(),
            onChanged: _busy ? null : (v) => setState(() => _typeId = v),
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: _busy ? null : () => _pickDate(start: true),
                  child: Text(
                    _start == null ? 'Start date' : dateDisplay.format(_start!),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: _busy ? null : () => _pickDate(start: false),
                  child: Text(
                    _end == null ? 'End date' : dateDisplay.format(_end!),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            'Reason',
            style: tichUi(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: scheme.onSurface.withValues(alpha: 0.75),
            ),
          ),
          const SizedBox(height: 8),
          Container(
            decoration: BoxDecoration(
              color: reasonFill,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: reasonBorder),
            ),
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
            child: TextField(
              controller: _reason,
              enabled: !_busy,
              minLines: 4,
              maxLines: 8,
              keyboardType: TextInputType.multiline,
              textCapitalization: TextCapitalization.sentences,
              style: tichUi(
                fontSize: 16,
                height: 1.35,
                color: scheme.onSurface,
              ),
              decoration: InputDecoration(
                hintText: 'Type a message…',
                hintStyle: tichUi(
                  fontSize: 16,
                  color: scheme.onSurface.withValues(alpha: 0.45),
                ),
                border: InputBorder.none,
                enabledBorder: InputBorder.none,
                focusedBorder: InputBorder.none,
                filled: false,
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 10,
                ),
              ),
            ),
          ),
          if (_error != null) ...[
            const SizedBox(height: 12),
            Text(_error!, style: TextStyle(color: scheme.error)),
          ],
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _busy ? null : _submit,
            child: _busy
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: const TichBusySkeleton(width: 20, height: 20, onPrimary: true),
                  )
                : const Text('Submit leave request'),
          ),
        ],
      ),
      ),
    );
  }
}
