import 'dart:async';

import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';

import '../../adaptive/adaptive.dart';
import '../../data/api_client.dart';
import '../../data/employee_api.dart';
import '../../data/tich_screen_cache.dart';
import '../../notifications/tich_notifications.dart';
import '../../permissions/tich_permission_disclosures.dart';
import '../../utils/tich_clock_in_messages.dart';
import '../../theme/tich_theme.dart';
import '../widgets/date_time_pickers.dart';
import '../widgets/tich_widgets.dart';
import '../shell/employee_portal_signals.dart';
import '../widgets/tich_live_refresh.dart';
import 'attendance_report_page.dart';
import 'portal_helpers.dart';

enum _WorkLocationMode { main, otherCampus, otherLocation }

class AttendancePage extends StatefulWidget {
  const AttendancePage({super.key, required this.api});

  final EmployeeApi api;

  @override
  State<AttendancePage> createState() => _AttendancePageState();
}

class _AttendancePageState extends State<AttendancePage> {
  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;
  bool _busy = false;
  DateTime? _lastClockMutationAt;
  _WorkLocationMode _locationMode = _WorkLocationMode.main;
  final _campusOther = TextEditingController();
  Object? _selectedCampusId;
  List<Map<String, dynamic>> _clockInSites = const [];
  Timer? _liveClockTimer;
  final _scrollController = ScrollController();

  bool get _offCampus => _locationMode != _WorkLocationMode.main;

  List<Map<String, dynamic>> get _campusOnlySites => _clockInSites
      .where((s) {
        final id = s['id']?.toString();
        return id != _otherSiteId && id != 'other';
      })
      .toList();

  Future<Map<String, dynamic>> _fetchAttendance() async {
    final data = await widget.api.attendance();
    final today = data['today'] as Map?;
    final clockedIn = today != null && today['clock_in_at'] != null;
    final clockedOut = today != null && today['clock_out_at'] != null;
    final status = data['clock_in_status'];
    final needsClockOut =
        status is Map && status['needs_clock_out'] == true;
    // ignore: unawaited_futures
    TichNotifications.instance
        .scheduleClockInReminders(alreadyClockedIn: clockedIn);
    // ignore: unawaited_futures
    TichNotifications.instance.scheduleClockOutReminders(
      needsClockOut: needsClockOut && !clockedOut,
    );
    return data;
  }

  @override
  void initState() {
    super.initState();
    portalPrimeScreen(
      persistKey: _cacheKey,
      setCache: (c) => _dataCache = c,
      setFuture: (f) => _future = f,
      fetch: _fetchAttendance,
    );
    _liveClockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void dispose() {
    _liveClockTimer?.cancel();
    _scrollController.dispose();
    _campusOther.dispose();
    super.dispose();
  }

  static const _otherSiteId = 'other';

  bool get _otherCampusSelected =>
      _selectedCampusId == _otherSiteId || _selectedCampusId == 'other';

  String? _validateSiteSelection() {
    if (_locationMode == _WorkLocationMode.main) {
      return null;
    }
    if (_locationMode == _WorkLocationMode.otherLocation) {
      if (_campusOther.text.trim().isEmpty) {
        return 'Enter where you are reporting from when you select Other.';
      }
      return null;
    }
    if (_selectedCampusId == null || _otherCampusSelected) {
      return 'Select the campus or community college you are clocking in from.';
    }
    return null;
  }

  static const _cacheKey = 'portal.attendance';

  void _mergeTodayFromMutation(Map<String, dynamic> response) {
    final today = response['today'];
    if (today is! Map) return;
    final base = _dataCache is Map<String, dynamic>
        ? Map<String, dynamic>.from(_dataCache as Map<String, dynamic>)
        : <String, dynamic>{};
    base['today'] = Map<String, dynamic>.from(today);
    final status = response['clock_in_status'];
    if (status is Map) {
      base['clock_in_status'] = Map<String, dynamic>.from(status);
    }
    TichScreenCache.write(_cacheKey, base);
    _lastClockMutationAt = DateTime.now();
    if (mounted) setState(() => _dataCache = base);
  }

  /// Prefer the more advanced local "today" when a background GET races clock-in.
  void _applyAttendanceSnapshot(Map<String, dynamic> data) {
    final prev = _dataCache is Map<String, dynamic>
        ? _dataCache as Map<String, dynamic>
        : null;
    if (prev != null && _shouldKeepLocalToday(prev, data)) {
      final merged = Map<String, dynamic>.from(data);
      merged['today'] = Map<String, dynamic>.from(prev['today'] as Map);
      final status = prev['clock_in_status'];
      if (status is Map) {
        merged['clock_in_status'] = Map<String, dynamic>.from(status);
      }
      data = merged;
    }
    _dataCache = data;
  }

  bool _shouldKeepLocalToday(
    Map<String, dynamic> prev,
    Map<String, dynamic> next,
  ) {
    final prevToday = prev['today'] as Map?;
    final nextToday = next['today'] as Map?;
    if (prevToday == null) return false;
    final prevIn = prevToday['clock_in_at'];
    final nextIn = nextToday?['clock_in_at'];
    if (prevIn != null && nextIn == null) return true;
    final prevOut = prevToday['clock_out_at'];
    final nextOut = nextToday?['clock_out_at'];
    if (prevOut != null && nextOut == null && prevIn != null) return true;
    if (_lastClockMutationAt != null &&
        DateTime.now().difference(_lastClockMutationAt!) <
            const Duration(seconds: 45)) {
      if (prevIn != null && nextIn == null) return true;
    }
    return false;
  }

  void _applyOptimisticClockIn() {
    final now = DateTime.now().toUtc().toIso8601String();
    _mergeTodayFromMutation({
      'today': {
        'clock_in_at': now,
        'clock_out_at': null,
        'attendance_date': DateTime.now().toIso8601String().split('T').first,
      },
      'clock_in_status': {'needs_clock_out': true, 'needs_clock_in': false},
    });
  }

  void _applyOptimisticClockOut() {
    final base = _dataCache is Map<String, dynamic>
        ? Map<String, dynamic>.from(_dataCache as Map<String, dynamic>)
        : <String, dynamic>{};
    final today = Map<String, dynamic>.from(base['today'] as Map? ?? {});
    today['clock_out_at'] = DateTime.now().toUtc().toIso8601String();
    _mergeTodayFromMutation({
      'today': today,
      'clock_in_status': {'needs_clock_out': false, 'needs_clock_in': false},
    });
  }

  Future<void> _reload({bool fresh = false}) => tichRefreshCached<Map<String, dynamic>>(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.attendance(fresh: fresh),
      onData: _applyAttendanceSnapshot,
      persistKey: _cacheKey,
    );

  void _liveRefresh() {
    tichSilentReload(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.attendance(fresh: true),
      onData: _applyAttendanceSnapshot,
      persistKey: _cacheKey,
    );
  }

  Future<Map<String, dynamic>> _locationPayload() async {
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      throw ApiException('Location permission is required to clock in.');
    }

    final pos = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(accuracy: LocationAccuracy.high),
    );
    return {
      'clock_in_latitude': pos.latitude,
      'clock_in_longitude': pos.longitude,
      'clock_in_accuracy_m': pos.accuracy,
      'location_lat_long': '${pos.latitude},${pos.longitude}',
    };
  }

  Future<void> _clockIn() async {
    final siteError = _validateSiteSelection();
    if (siteError != null) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(siteError)));
      return;
    }

    if (!await TichPermissionDisclosures.confirmLocationForClockIn(context)) {
      return;
    }

    setState(() => _busy = true);
    try {
      final payload = <String, dynamic>{
        'is_off_campus': _offCampus,
        ...await _locationPayload(),
      };
      if (_offCampus) {
        if (_locationMode == _WorkLocationMode.otherLocation) {
          payload['clock_in_campus_id'] = _otherSiteId;
          payload['clock_in_campus_other'] = _campusOther.text.trim();
        } else {
          payload['clock_in_campus_id'] = _selectedCampusId;
        }
      }
      _applyOptimisticClockIn();
      final response = await widget.api.clockIn(payload);
      _mergeTodayFromMutation(response);
      await TichNotifications.instance
          .scheduleClockInReminders(alreadyClockedIn: true);
      await TichNotifications.instance.scheduleClockOutReminders(
        needsClockOut: true,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Clocked in.')),
      );
      EmployeePortalNavSignals.onAttendanceChanged?.call();
    } on ApiException catch (e) {
      if (!mounted) return;
      unawaited(_reload(fresh: true));
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(
              content: Text(tichFormatClockInDistanceMessage(e.message))));
    } catch (e) {
      if (!mounted) return;
      unawaited(_reload(fresh: true));
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text('$e')));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _clockOut() async {
    setState(() => _busy = true);
    _applyOptimisticClockOut();
    try {
      final response = await widget.api.clockOut();
      _mergeTodayFromMutation(response);
      await TichNotifications.instance.scheduleClockOutReminders(
        needsClockOut: false,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Clocked out.')),
      );
      EmployeePortalNavSignals.onAttendanceChanged?.call();
    } on ApiException catch (e) {
      if (!mounted) return;
      unawaited(_reload(fresh: true));
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(
              content: Text(tichFormatClockInDistanceMessage(e.message))));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _openAttendanceReport() {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => AttendanceReportPage(api: widget.api),
      ),
    );
  }

  String _todayClockLabel(dynamic value) {
    if (parseAppDateTime(value) == null) return '--:--';
    return DateFormat('hh:mm a').format(parseAppDateTime(value)!);
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
        title: 'Attendance',
        hideAppBar: true,
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snap) {
            final merged = tichMergeSnapshot(snap, _dataCache as dynamic, persistKey: _cacheKey);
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
            final sites = data['clock_in_sites'] as List? ?? const [];
            if (!identical(sites, _clockInSites)) {
              _clockInSites = sites
                  .map((e) => Map<String, dynamic>.from(e as Map))
                  .toList();
            }
            final today = data['today'] as Map?;
            final recent = data['recent'] as List? ?? const [];
            final clockedIn = today != null && today['clock_in_at'] != null;
            final clockedOut = today != null && today['clock_out_at'] != null;
            final canPickLocation = !_busy && (!clockedIn || clockedOut);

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

            final statusLabel = clockedOut
                ? 'Clocked out'
                : clockedIn
                    ? 'Clocked in'
                    : 'Not clocked in';
            final now = DateTime.now();

            return ColoredBox(
              color: pageBg,
              child: RefreshIndicator(
                onRefresh: () async => _reload(),
                child: ListView(
                  controller: _scrollController,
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
                                'Attendance',
                                style: TichTheme.display(fontSize: 28, color: accentHeading),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Manage your working hours',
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
                            onTap: _openAttendanceReport,
                            child: SizedBox(
                              width: 44,
                              height: 44,
                              child: Icon(Icons.assessment_outlined, color: accentHeading),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    _AttendanceTodayHero(
                      background: heroBg,
                      dateLine: DateFormat('EEEE, d MMMM y').format(now),
                      timeLine: DateFormat('hh:mm a').format(now),
                      statusLabel: statusLabel,
                      clockedIn: clockedIn,
                      clockedOut: clockedOut,
                      clockInTime: _todayClockLabel(today?['clock_in_at']),
                      clockOutTime: _todayClockLabel(today?['clock_out_at']),
                    ),
                    const SizedBox(height: 20),
                    if (canPickLocation) ...[
                      Text(
                        'Working location',
                        style: TichTheme.display(fontSize: 16, color: heading),
                      ),
                      const SizedBox(height: 10),
                      _LocationOptionTile(
                        cardBg: cardBg,
                        borderColor: borderColor,
                        heading: heading,
                        muted: muted,
                        selected: _locationMode == _WorkLocationMode.main,
                        icon: Icons.apartment_outlined,
                        title: 'Main campus',
                        subtitle: 'Working from the main office',
                        onTap: () => setState(() {
                          _locationMode = _WorkLocationMode.main;
                          _selectedCampusId = null;
                          _campusOther.clear();
                        }),
                      ),
                      const SizedBox(height: 8),
                      _LocationOptionTile(
                        cardBg: cardBg,
                        borderColor: borderColor,
                        heading: heading,
                        muted: muted,
                        selected: _locationMode == _WorkLocationMode.otherCampus,
                        icon: Icons.place_outlined,
                        title: 'Other campus',
                        subtitle: 'Campus or community college',
                        onTap: () => setState(() {
                          _locationMode = _WorkLocationMode.otherCampus;
                          _campusOther.clear();
                        }),
                      ),
                      if (_locationMode == _WorkLocationMode.otherCampus) ...[
                        const SizedBox(height: 8),
                        if (_campusOnlySites.isEmpty)
                          Text(
                            'No alternate campuses are configured. Choose another location or contact HR.',
                            style: tichUi(fontSize: 13, color: muted),
                          )
                        else
                          TichDropdownFormField<Object?>(
                            value: _selectedCampusId,
                            hint: const Text('Campus / community college'),
                            decoration: const InputDecoration(
                              labelText: 'Where you are clocking in from',
                            ),
                            items: _campusOnlySites.map((site) {
                              final id = site['id'];
                              final value = id is int ? id : id?.toString();
                              return DropdownMenuItem<Object?>(
                                value: value,
                                child: Text(
                                  site['label']?.toString() ?? '',
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: tichUi(fontWeight: FontWeight.w600),
                                ),
                              );
                            }).toList(),
                            onChanged: _busy ? null : (v) => setState(() => _selectedCampusId = v),
                          ),
                      ],
                      const SizedBox(height: 8),
                      _LocationOptionTile(
                        cardBg: cardBg,
                        borderColor: borderColor,
                        heading: heading,
                        muted: muted,
                        selected: _locationMode == _WorkLocationMode.otherLocation,
                        icon: Icons.laptop_outlined,
                        title: 'Other location',
                        subtitle: 'Remote work or field assignment',
                        onTap: () => setState(() {
                          _locationMode = _WorkLocationMode.otherLocation;
                          _selectedCampusId = _otherSiteId;
                        }),
                      ),
                      if (_locationMode == _WorkLocationMode.otherLocation) ...[
                        const SizedBox(height: 8),
                        TextField(
                          controller: _campusOther,
                          enabled: !_busy,
                          decoration: const InputDecoration(
                            labelText: 'Describe where you are working',
                          ),
                        ),
                      ],
                      const SizedBox(height: 16),
                    ],
                    if (!clockedIn || clockedOut)
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: _busy ? null : _clockIn,
                          style: FilledButton.styleFrom(
                            backgroundColor: heroBg,
                            foregroundColor: TichColors.white,
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(999),
                            ),
                          ),
                          icon: const Icon(Icons.fingerprint),
                          label: Text(
                            _busy ? 'Please wait…' : 'Clock in now',
                            style: tichUiSans(fontSize: 16, fontWeight: FontWeight.w700),
                          ),
                        ),
                      )
                    else
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: _busy ? null : _clockOut,
                          style: FilledButton.styleFrom(
                            backgroundColor: TichColors.green,
                            foregroundColor: TichColors.white,
                            padding: const EdgeInsets.symmetric(vertical: 16),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(999),
                            ),
                          ),
                          icon: const Icon(Icons.logout_rounded),
                          label: Text(
                            _busy ? 'Please wait…' : 'Clock out now',
                            style: tichUiSans(fontSize: 16, fontWeight: FontWeight.w700),
                          ),
                        ),
                      ),
                    const SizedBox(height: 24),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'Recent attendance',
                            style: TichTheme.display(fontSize: 18, color: accentHeading),
                          ),
                        ),
                        TextButton(
                          onPressed: _openAttendanceReport,
                          style: TextButton.styleFrom(foregroundColor: linkColor),
                          child: Text(
                            'Reports',
                            style: tichUiSans(fontWeight: FontWeight.w600, color: linkColor),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    if (recent.isEmpty)
                      Material(
                        color: cardBg,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                          side: BorderSide(color: borderColor),
                        ),
                        child: const Padding(
                          padding: EdgeInsets.all(20),
                          child: TichEmpty('No attendance records.'),
                        ),
                      )
                    else
                      ...recent.map((raw) {
                        final r = Map<String, dynamic>.from(raw as Map);
                        return Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: _RecentAttendanceCard(
                            cardBg: cardBg,
                            borderColor: borderColor,
                            muted: muted,
                            heading: heading,
                            record: r,
                          ),
                        );
                      }),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _AttendanceTodayHero extends StatelessWidget {
  const _AttendanceTodayHero({
    required this.background,
    required this.dateLine,
    required this.timeLine,
    required this.statusLabel,
    required this.clockedIn,
    required this.clockedOut,
    required this.clockInTime,
    required this.clockOutTime,
  });

  final Color background;
  final String dateLine;
  final String timeLine;
  final String statusLabel;
  final bool clockedIn;
  final bool clockedOut;
  final String clockInTime;
  final String clockOutTime;

  @override
  Widget build(BuildContext context) {
    final pillColor = clockedOut
        ? (Theme.of(context).brightness == Brightness.dark
            ? TichColors.greenLight
            : TichColors.greenDark)
        : clockedIn
            ? (Theme.of(context).brightness == Brightness.dark
                ? TichColors.greenLight
                : TichColors.greenDark)
            : TichColors.warningText;

    return Material(
      color: background,
      borderRadius: BorderRadius.circular(16),
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(18, 18, 18, 16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              dateLine,
              style: tichUi(fontSize: 13, color: TichColors.white.withValues(alpha: 0.9)),
            ),
            const SizedBox(height: 8),
            Text(
              timeLine,
              style: TichTheme.display(
                fontSize: 40,
                color: TichColors.white,
                height: 1,
              ),
            ),
            const SizedBox(height: 12),
            Center(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                decoration: BoxDecoration(
                  color: TichColors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(999),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(color: pillColor, shape: BoxShape.circle),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      statusLabel,
                      style: tichUiSans(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: TichColors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            Divider(color: TichColors.white.withValues(alpha: 0.25), height: 1),
            const SizedBox(height: 14),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Clock in',
                        style: tichUi(
                          fontSize: 12,
                          color: TichColors.white.withValues(alpha: 0.8),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        clockInTime,
                        style: TichTheme.display(fontSize: 22, color: TichColors.white),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Clock out',
                        style: tichUi(
                          fontSize: 12,
                          color: TichColors.white.withValues(alpha: 0.8),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        clockOutTime,
                        style: TichTheme.display(fontSize: 22, color: TichColors.white),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _LocationOptionTile extends StatelessWidget {
  const _LocationOptionTile({
    required this.cardBg,
    required this.borderColor,
    required this.heading,
    required this.muted,
    required this.selected,
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final Color cardBg;
  final Color borderColor;
  final Color heading;
  final Color muted;
  final bool selected;
  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final accent = isDark ? TichColors.blueLight : TichColors.blueDark;

    return Material(
      color: cardBg,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(
          color: selected ? accent : borderColor,
          width: selected ? 1.5 : 1,
        ),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(
            children: [
              Icon(
                selected ? Icons.radio_button_checked : Icons.radio_button_off,
                color: selected ? accent : muted,
                size: 22,
              ),
              const SizedBox(width: 10),
              Icon(icon, color: accent, size: 22),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: tichUi(fontWeight: FontWeight.w700, color: heading)),
                    Text(subtitle, style: tichUi(fontSize: 12, color: muted)),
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

class _RecentAttendanceCard extends StatelessWidget {
  const _RecentAttendanceCard({
    required this.cardBg,
    required this.borderColor,
    required this.muted,
    required this.heading,
    required this.record,
  });

  final Color cardBg;
  final Color borderColor;
  final Color muted;
  final Color heading;
  final Map<String, dynamic> record;

  @override
  Widget build(BuildContext context) {
    final dt = parseAppDateTime(record['clock_in_at'] ?? record['attendance_date']);
    final badge = dt != null ? DateFormat('dd MMM').format(dt).toUpperCase() : '--';
    final dayName = dt != null ? DateFormat('EEEE, MMM d').format(dt) : formatDate(
      record['clock_in_at'] ?? record['attendance_date'],
    );
    final site = record['reporting_site_label']?.toString() ??
        (record['is_off_campus'] == true ? 'Off campus' : 'Main campus');
    final hasIn = record['clock_in_at'] != null;
    final hasOut = record['clock_out_at'] != null;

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
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: Theme.of(context).colorScheme.primary.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    badge,
                    style: tichUiSans(fontSize: 11, fontWeight: FontWeight.w800, color: heading),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(dayName, style: tichUi(fontWeight: FontWeight.w700, color: heading)),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(
                  record['is_off_campus'] == true ? Icons.home_work_outlined : Icons.apartment_outlined,
                  size: 16,
                  color: muted,
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(site, style: tichUi(fontSize: 12, color: muted), maxLines: 2),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: _RecentClockColumn(
                    label: 'Clock in',
                    value: hasIn ? formatTime(record['clock_in_at']) : 'Not recorded',
                    icon: Icons.login_rounded,
                    iconColor: TichColors.greenDark,
                    muted: muted,
                    heading: heading,
                    missing: !hasIn,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: _RecentClockColumn(
                    label: 'Clock out',
                    value: hasOut ? formatTime(record['clock_out_at']) : 'Not recorded',
                    icon: Icons.logout_rounded,
                    iconColor: const Color(0xFFB45309),
                    muted: muted,
                    heading: heading,
                    missing: !hasOut,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _RecentClockColumn extends StatelessWidget {
  const _RecentClockColumn({
    required this.label,
    required this.value,
    required this.icon,
    required this.iconColor,
    required this.muted,
    required this.heading,
    required this.missing,
  });

  final String label;
  final String value;
  final IconData icon;
  final Color iconColor;
  final Color muted;
  final Color heading;
  final bool missing;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(icon, size: 16, color: iconColor),
            const SizedBox(width: 4),
            Text(label, style: tichUi(fontSize: 12, color: muted)),
          ],
        ),
        const SizedBox(height: 4),
        Text(
          value,
          style: tichUi(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: missing ? muted : heading,
          ),
        ),
      ],
    );
  }
}
