import 'dart:async';

import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';

import '../../adaptive/adaptive.dart';
import '../../data/employee_api.dart';
import '../../data/employee_badge_service.dart';
import '../../theme/tich_theme.dart';
import '../shell/employee_portal_nav.dart';
import '../widgets/date_time_pickers.dart';
import '../widgets/employee_avatar.dart';
import '../widgets/tich_live_refresh.dart';
import 'attendance_page.dart';
import 'employee_module_nav.dart';
import 'portal_helpers.dart';
import 'profile_page.dart';

class DashboardPage extends StatefulWidget {
  const DashboardPage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;
  int _notifCount = 0;
  bool? _clockedInToday;
  EmployeeBadgeService? _badges;
  VoidCallback? _badgeListener;
  bool _badgeListenerAttached = false;
  bool _recoverScheduled = false;

  void _syncFromBadges(EmployeeBadgeSnapshot? snap) {
    if (snap == null) return;
    setState(() {
      _notifCount = snap.unreadCount;
      _clockedInToday = snap.clockedInToday;
    });
  }

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: 'portal.dashboard',
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: () => widget.api.dashboard(),
      mounted: () => mounted,
      scheduleLiveRefresh: _liveRefresh,
    );
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_badgeListenerAttached) return;
    final badges = context.read<EmployeeBadgeService>();
    _badges = badges;
    _badgeListener = () => _syncFromBadges(badges.snapshot);
    badges.addListener(_badgeListener!);
    _badgeListenerAttached = true;
    _syncFromBadges(badges.snapshot);
  }

  @override
  void dispose() {
    if (_badgeListener != null) {
      _badges?.removeListener(_badgeListener!);
    }
    super.dispose();
  }

  EmployeeBadgeService get _badgeService => context.read<EmployeeBadgeService>();

  Future<void> _reload() async {
    await tichRefreshCached<Map<String, dynamic>>(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.dashboard(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.dashboard',
    );
    await _badgeService.refresh(force: true);
  }

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.dashboard(),
      onData: (data) => _dataCache = data,
      persistKey: 'portal.dashboard',
    );
    unawaited(_badgeService.refresh());
  }

  Future<void> _refreshBadgesAfterNavigation() async {
    await _badgeService.refresh(force: true);
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: 'Employee Portal',
        hideAppBar: true,
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            final merged = tichMergeSnapshot(snap, _dataCache as dynamic, persistKey: 'portal.dashboard');
            if (tichShowLoadingSpinner(snap, merged)) {
              return tichInstantWaitBody(onRefresh: () async => _reload());
            }
            if (merged == null && snap.hasError) {
              if (!_recoverScheduled) {
                _recoverScheduled = true;
                WidgetsBinding.instance.addPostFrameCallback((_) {
                  if (mounted) unawaited(_reload());
                });
              }
              return tichInstantWaitBody(onRefresh: () async => _reload());
            }
            final data = merged! as Map<String, dynamic>;
            final staff = Map<String, dynamic>.from(data['staff'] as Map? ?? {});
            final contract = Map<String, dynamic>.from(data['contract'] as Map? ?? {});

            return _EmployeeDashboardBody(
              api: widget.api,
              staff: staff,
              contract: contract,
              employmentDuration: data['employment_duration']?.toString(),
              notifCount: _notifCount,
              clockedInToday: _clockedInToday,
              onRefresh: _reload,
              onAfterNavigation: _refreshBadgesAfterNavigation,
            );
          },
        ),
      ),
    );
  }
}

class _EmployeeDashboardBody extends StatelessWidget {
  const _EmployeeDashboardBody({
    required this.api,
    required this.staff,
    required this.contract,
    required this.employmentDuration,
    required this.notifCount,
    required this.clockedInToday,
    required this.onRefresh,
    required this.onAfterNavigation,
  });

  final EmployeeApi api;
  final Map<String, dynamic> staff;
  final Map<String, dynamic> contract;
  final String? employmentDuration;
  final int notifCount;
  final bool? clockedInToday;
  final Future<void> Function() onRefresh;
  final Future<void> Function() onAfterNavigation;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final pageBg = isDark ? TichColors.darkBackground : TichColors.neutral;
    final cardBg = scheme.surface;
    final heading = scheme.onSurface;
    final muted = scheme.onSurfaceVariant;
    final accentHeading = isDark ? TichColors.blueLight : TichColors.blueDark;
    final iconWell = isDark ? const Color(0xFF24384A) : TichColors.blueLight;
    final attendanceBg = isDark ? TichColors.blueDark : TichColors.blue;

    final name = staff['full_name']?.toString() ?? 'Employee';
    final roleLine = [
      staff['job_title'],
      staff['department'],
    ].where((e) => e != null && e.toString().isNotEmpty).join(' · ');

    final statusLabel = _labelEmploymentStatus(staff['employment_status']?.toString());
    final daysRemaining = (contract['days_remaining'] as num?)?.toInt();
    final isPermanent = contract['is_permanent'] == true;
    final contractStatus = contract['status']?.toString();
    final showExpiryBanner = !isPermanent &&
        daysRemaining != null &&
        daysRemaining >= 0 &&
        (contractStatus == 'expiring_soon' || daysRemaining <= 60);

    final contractDaysLabel = isPermanent
        ? 'Permanent'
        : (daysRemaining != null && daysRemaining >= 0)
            ? '$daysRemaining days'
            : _contractSummaryLabel(contract);
    final contractFooter = isPermanent
        ? 'No fixed end date'
        : (contract['end_date'] != null && contract['end_date'].toString().isNotEmpty)
            ? 'Ends ${_formatEmploymentDate(contract['end_date'])}'
            : 'Open-ended';
    final sinceLabel = staff['employment_start_date'] != null
        ? 'Since ${_formatEmploymentDate(staff['employment_start_date'])}'
        : '';

    final clockedIn = clockedInToday == true;
    final clockTitle = clockedInToday == null
        ? 'Checking attendance…'
        : (clockedIn ? 'Clocked in' : 'Not clocked in');
    final clockSubtitle = clockedInToday == null
        ? 'Loading today\'s attendance record.'
        : (clockedIn
            ? 'Your attendance is recorded for today.'
            : 'Your attendance has not been recorded today.');

    return ColoredBox(
      color: pageBg,
      child: RefreshIndicator(
        onRefresh: onRefresh,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            _DashboardTopBar(
              muted: muted,
              heading: heading,
              accentHeading: accentHeading,
              iconWell: iconWell,
              notifCount: notifCount,
              photoUrl: staff['photo_url']?.toString(),
              name: name,
              onNotifications: () async {
                await openEmployeeNotifications(context, api);
                onAfterNavigation();
              },
              onProfile: () => employeePushPage(
                context,
                api,
                ProfilePage(api: api),
              ),
            ),
            const SizedBox(height: 20),
            Text(
              DateFormat('EEEE, d MMMM').format(DateTime.now()),
              style: tichUiSans(fontSize: 14, color: muted),
            ),
            const SizedBox(height: 6),
            Text(
              _timeGreeting(name),
              style: TichTheme.display(
                fontSize: 28,
                color: accentHeading,
                height: 1.15,
              ),
            ),
            if (roleLine.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                roleLine,
                style: tichUi(fontSize: 14, color: muted),
              ),
            ],
            const SizedBox(height: 12),
            _StatusChip(
              label: statusLabel == '-' ? 'Active employee' : statusLabel,
              isDark: isDark,
            ),
            const SizedBox(height: 20),
            _AttendanceHeroCard(
              background: attendanceBg,
              title: "Today's attendance",
              status: clockTitle,
              subtitle: clockSubtitle,
              clockedIn: clockedIn,
              loading: clockedInToday == null,
              onClock: () async {
                await Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => AttendancePage(api: api)),
                );
                onAfterNavigation();
              },
              onOpenClockTab: () {
                EmployeePortalNav.requestTab(2);
              },
            ),
            const SizedBox(height: 24),
            Text(
              'Quick actions',
              style: TichTheme.display(fontSize: 18, color: accentHeading),
            ),
            const SizedBox(height: 12),
            _QuickActionsRow(
              cardBg: cardBg,
              iconWell: iconWell,
              muted: muted,
              heading: heading,
              onLeave: () {
                EmployeePortalNav.requestTab(1);
              },
              onPayslips: () {
                EmployeePortalNav.requestTab(3);
              },
              onContract: () => employeePushPage(
                context,
                api,
                ProfilePage(api: api),
              ),
              onProfile: () => openEmployeeProfile(api),
            ),
            const SizedBox(height: 24),
            Text(
              'Employment overview',
              style: TichTheme.display(fontSize: 18, color: accentHeading),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: _OverviewStatCard(
                    cardBg: cardBg,
                    muted: muted,
                    heading: heading,
                    accent: isDark ? TichColors.warningText : const Color(0xFFB45309),
                    icon: Icons.event_outlined,
                    label: 'Contract remaining',
                    value: contractDaysLabel,
                    footer: contractFooter,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _OverviewStatCard(
                    cardBg: cardBg,
                    muted: muted,
                    heading: heading,
                    accent: accentHeading,
                    icon: Icons.work_outline,
                    label: 'Time with TICH',
                    value: (employmentDuration?.isNotEmpty == true) ? employmentDuration! : '-',
                    footer: sinceLabel,
                  ),
                ),
              ],
            ),
            if (showExpiryBanner) ...[
              const SizedBox(height: 12),
              _ExpiryBanner(
                isDark: isDark,
                daysRemaining: daysRemaining!,
                onTap: () => employeePushPage(
                  context,
                  api,
                  ProfilePage(api: api),
                ),
              ),
            ],
            const SizedBox(height: 24),
            Row(
              children: [
                Expanded(
                  child: Text(
                    'Notifications',
                    style: TichTheme.display(fontSize: 18, color: accentHeading),
                  ),
                ),
                if (notifCount > 0)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: iconWell,
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      notifCount > 99 ? '99+ new' : '$notifCount new',
                      style: tichUiSans(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: accentHeading,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              'View your latest employee updates',
              style: tichUi(fontSize: 13, color: muted),
            ),
            const SizedBox(height: 12),
            Material(
              color: cardBg,
              borderRadius: BorderRadius.circular(TichRadius.lg),
              child: InkWell(
                borderRadius: BorderRadius.circular(TichRadius.lg),
                onTap: () async {
                  await openEmployeeNotifications(context, api);
                  onAfterNavigation();
                },
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                  child: Row(
                    children: [
                      Icon(Icons.notifications_outlined, color: accentHeading),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          notifCount > 0
                              ? 'You have $notifCount unread notification${notifCount == 1 ? '' : 's'}'
                              : 'No new notifications',
                          style: tichUi(fontWeight: FontWeight.w600, color: heading),
                        ),
                      ),
                      Icon(Icons.chevron_right, color: muted),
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

class _DashboardTopBar extends StatelessWidget {
  const _DashboardTopBar({
    required this.muted,
    required this.heading,
    required this.accentHeading,
    required this.iconWell,
    required this.notifCount,
    required this.photoUrl,
    required this.name,
    required this.onNotifications,
    required this.onProfile,
  });

  final Color muted;
  final Color heading;
  final Color accentHeading;
  final Color iconWell;
  final int notifCount;
  final String? photoUrl;
  final String name;
  final VoidCallback onNotifications;
  final VoidCallback onProfile;

  @override
  Widget build(BuildContext context) {
    return Row(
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
              const SizedBox(height: 2),
              Text(
                'Employee Portal',
                style: TichTheme.display(fontSize: 22, color: accentHeading),
              ),
            ],
          ),
        ),
        _IconCircleButton(
          well: iconWell,
          icon: Icons.notifications_outlined,
          iconColor: accentHeading,
          badge: notifCount,
          onTap: onNotifications,
        ),
        const SizedBox(width: 10),
        GestureDetector(
          onTap: onProfile,
          child: EmployeeAvatar(
            name: name,
            radius: 22,
            photoUrl: photoUrl,
          ),
        ),
      ],
    );
  }
}

class _IconCircleButton extends StatelessWidget {
  const _IconCircleButton({
    required this.well,
    required this.icon,
    required this.iconColor,
    required this.onTap,
    this.badge = 0,
  });

  final Color well;
  final IconData icon;
  final Color iconColor;
  final VoidCallback onTap;
  final int badge;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: well,
      shape: const CircleBorder(),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onTap,
        child: SizedBox(
          width: 44,
          height: 44,
          child: Stack(
            clipBehavior: Clip.none,
            alignment: Alignment.center,
            children: [
              Icon(icon, color: iconColor, size: 22),
              if (badge > 0)
                Positioned(
                  right: 6,
                  top: 6,
                  child: Container(
                    width: 8,
                    height: 8,
                    decoration: const BoxDecoration(
                      color: TichColors.danger,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _StatusChip extends StatelessWidget {
  const _StatusChip({required this.label, required this.isDark});

  final String label;
  final bool isDark;

  @override
  Widget build(BuildContext context) {
    final bg = isDark ? const Color(0xFF1E3A24) : TichColors.greenLight;
    final ink = isDark ? TichColors.greenLight : TichColors.greenDark;
    return Align(
      alignment: Alignment.centerLeft,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(999),
        ),
        child: Text(
          label,
          style: tichUiSans(fontSize: 12, fontWeight: FontWeight.w700, color: ink),
        ),
      ),
    );
  }
}

class _AttendanceHeroCard extends StatelessWidget {
  const _AttendanceHeroCard({
    required this.background,
    required this.title,
    required this.status,
    required this.subtitle,
    required this.clockedIn,
    required this.loading,
    required this.onClock,
    required this.onOpenClockTab,
  });

  final Color background;
  final String title;
  final String status;
  final String subtitle;
  final bool clockedIn;
  final bool loading;
  final VoidCallback onClock;
  final VoidCallback onOpenClockTab;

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
                    title,
                    style: tichUiSans(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: TichColors.white.withValues(alpha: 0.92),
                    ),
                  ),
                ),
                Icon(Icons.fingerprint, color: TichColors.white.withValues(alpha: 0.9)),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              status,
              style: TichTheme.display(
                fontSize: 26,
                color: TichColors.white,
                height: 1.1,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              subtitle,
              style: tichUi(fontSize: 14, color: TichColors.white.withValues(alpha: 0.88)),
            ),
            const SizedBox(height: 16),
            Material(
              color: TichColors.white,
              borderRadius: BorderRadius.circular(999),
              child: InkWell(
                borderRadius: BorderRadius.circular(999),
                onTap: loading ? null : (clockedIn ? onOpenClockTab : onClock),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        clockedIn ? Icons.check_circle_outline : Icons.login,
                        color: background,
                        size: 20,
                      ),
                      const SizedBox(width: 8),
                      Text(
                        clockedIn ? 'View attendance' : 'Clock in',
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

class _QuickActionsRow extends StatelessWidget {
  const _QuickActionsRow({
    required this.cardBg,
    required this.iconWell,
    required this.muted,
    required this.heading,
    required this.onLeave,
    required this.onPayslips,
    required this.onContract,
    required this.onProfile,
  });

  final Color cardBg;
  final Color iconWell;
  final Color muted;
  final Color heading;
  final VoidCallback onLeave;
  final VoidCallback onPayslips;
  final VoidCallback onContract;
  final VoidCallback onProfile;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(child: _QuickAction(icon: Icons.event_available_outlined, label: 'Leave', cardBg: cardBg, iconWell: iconWell, muted: muted, heading: heading, onTap: onLeave)),
        const SizedBox(width: 10),
        Expanded(child: _QuickAction(icon: Icons.payments_outlined, label: 'Payslips', cardBg: cardBg, iconWell: iconWell, muted: muted, heading: heading, onTap: onPayslips)),
        const SizedBox(width: 10),
        Expanded(child: _QuickAction(icon: Icons.description_outlined, label: 'Contract', cardBg: cardBg, iconWell: iconWell, muted: muted, heading: heading, onTap: onContract)),
        const SizedBox(width: 10),
        Expanded(child: _QuickAction(icon: Icons.person_outline, label: 'Profile', cardBg: cardBg, iconWell: iconWell, muted: muted, heading: heading, onTap: onProfile)),
      ],
    );
  }
}

class _QuickAction extends StatelessWidget {
  const _QuickAction({
    required this.icon,
    required this.label,
    required this.cardBg,
    required this.iconWell,
    required this.muted,
    required this.heading,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final Color cardBg;
  final Color iconWell;
  final Color muted;
  final Color heading;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final accent = Theme.of(context).brightness == Brightness.dark
      ? TichColors.blueLight
      : TichColors.blueDark;
    return Material(
      color: cardBg,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 6),
          child: Column(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: iconWell,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: accent, size: 22),
              ),
              const SizedBox(height: 8),
              Text(
                label,
                textAlign: TextAlign.center,
                style: tichUiSans(fontSize: 11, fontWeight: FontWeight.w600, color: heading),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OverviewStatCard extends StatelessWidget {
  const _OverviewStatCard({
    required this.cardBg,
    required this.muted,
    required this.heading,
    required this.accent,
    required this.icon,
    required this.label,
    required this.value,
    required this.footer,
  });

  final Color cardBg;
  final Color muted;
  final Color heading;
  final Color accent;
  final IconData icon;
  final String label;
  final String value;
  final String footer;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: cardBg,
      borderRadius: BorderRadius.circular(12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(icon, size: 18, color: accent),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    label,
                    style: tichUiSans(fontSize: 12, color: muted),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              value,
              style: TichTheme.display(fontSize: 22, color: heading),
            ),
            if (footer.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                footer,
                style: tichUi(fontSize: 12, color: accent),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _ExpiryBanner extends StatelessWidget {
  const _ExpiryBanner({
    required this.isDark,
    required this.daysRemaining,
    required this.onTap,
  });

  final bool isDark;
  final int daysRemaining;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final bg = isDark ? const Color(0xFF3D3420) : TichColors.warningSoft;
    final border = isDark ? const Color(0xFF5C4E2A) : TichColors.warningBorder;
    final ink = isDark ? TichColors.warningSoft : TichColors.warningText;
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    return Material(
      color: bg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: border),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Icon(Icons.warning_amber_rounded, color: ink, size: 22),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Upcoming contract expiry',
                      style: tichUi(fontWeight: FontWeight.w700, color: ink),
                    ),
                    Text(
                      'Your contract ends in $daysRemaining days',
                      style: tichUi(fontSize: 13, color: muted),
                    ),
                  ],
                ),
              ),
              Icon(Icons.chevron_right, color: muted),
            ],
          ),
        ),
      ),
    );
  }
}

String _timeGreeting(String fullName) {
  final parts = fullName.trim().split(RegExp(r'\s+'));
  final first = parts.isNotEmpty ? parts.first : 'there';
  final hour = DateTime.now().hour;
  final slot = hour < 12
      ? 'morning'
      : hour < 17
          ? 'afternoon'
          : 'evening';
  return 'Good $slot, $first!';
}

String _labelEmploymentStatus(String? raw) {
  if (raw == null || raw.isEmpty) return '-';
  return raw
      .split('_')
      .map((w) =>
          w.isEmpty ? w : '${w[0].toUpperCase()}${w.substring(1).toLowerCase()}')
      .join(' ');
}

String _contractSummaryLabel(Map<String, dynamic> contract) {
  if (contract['is_permanent'] == true) return 'Permanent';
  final status = contract['status']?.toString();
  if (status == 'permanent') return 'Permanent';
  if (status == 'open_ended') return 'Open-ended';
  final days = (contract['days_remaining'] as num?)?.toInt();
  if (days != null && days >= 0) return '$days days left';
  if (contract['end_date'] != null &&
      contract['end_date'].toString().isNotEmpty) {
    return 'Expired';
  }
  return 'Not set';
}

String _formatEmploymentDate(dynamic value) {
  if (value == null || value.toString().isEmpty) return '-';
  return formatDate(value);
}