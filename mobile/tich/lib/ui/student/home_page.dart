import 'dart:async';

import 'package:flutter/cupertino.dart';
import 'package:flutter/material.dart';

import '../../adaptive/adaptive.dart';
import '../../data/student_api.dart';
import '../../data/tich_cold_start.dart';
import '../../notifications/tich_notifications.dart';
import '../../theme/tich_theme.dart';
import '../widgets/date_time_pickers.dart';
import '../widgets/portal_hero.dart';
import '../widgets/tich_portal_chrome.dart';
import '../widgets/quick_actions.dart';
import '../widgets/tich_live_refresh.dart';
import '../widgets/tich_widgets.dart';
import 'student_helpers.dart';
import 'student_module_nav.dart';
import 'student_prefetch.dart';

class StudentHomePage extends StatefulWidget {
  const StudentHomePage({super.key, required this.api});

  final StudentApi api;

  @override
  State<StudentHomePage> createState() => _StudentHomePageState();
}

class _StudentHomePageState extends State<StudentHomePage> {
  static const _cacheKey = 'student.home';

  late Future<Map<String, dynamic>> _future;
  Object? _dataCache;
  int _unread = 0;
  Map<String, dynamic>? _nextLesson;
  DateTime? _lastTimetablePrime;
  bool _recoverScheduled = false;

  Future<Map<String, dynamic>> _fetchDashboard() {
    return widget.api.dashboard().then((data) {
      final unread = (data['unread_notifications'] as num?)?.toInt() ?? 0;
      scheduleMicrotask(() {
        if (!mounted) return;
        setState(() => _unread = unread);
        unawaited(_primeLessonReminders());
      });
      return data;
    });
  }

  @override
  void initState() {
    super.initState();
    studentPrimeScreen(
      persistKey: _cacheKey,
      setCache: (c) {
        _dataCache = c;
        if (c is Map<String, dynamic>) {
          _unread = (c['unread_notifications'] as num?)?.toInt() ?? 0;
        }
      },
      setFuture: (f) => _future = f,
      fetch: _fetchDashboard,
      mounted: () => mounted,
      scheduleLiveRefresh: _liveRefresh,
    );
  }

  Future<void> _reload() => studentCachedReload(
        mounted: () => mounted,
        setState: setState,
        fetch: _fetchDashboard,
        onData: (data) => _dataCache = data,
        persistKey: _cacheKey,
      );

  void _liveRefresh() {
    tichSilentReload<Map<String, dynamic>>(
      mounted: () => mounted,
      setState: setState,
      fetch: () => widget.api.dashboard(),
      onData: (data) {
        _dataCache = data;
        _unread = (data['unread_notifications'] as num?)?.toInt() ?? 0;
      },
      persistKey: _cacheKey,
    );
  }

  Future<void> _primeLessonReminders({bool force = false}) async {
    if (!force && !TichColdStart.allowSecondaryEndpoints) {
      Future<void>.delayed(const Duration(seconds: 15), () {
        if (mounted) unawaited(_primeLessonReminders(force: true));
      });
      return;
    }
    final now = DateTime.now();
    if (!force &&
        _lastTimetablePrime != null &&
        now.difference(_lastTimetablePrime!) <
            const Duration(minutes: 20)) {
      return;
    }
    _lastTimetablePrime = now;
    StudentPrefetch.timetable(widget.api);
    try {
      var tt = studentReadCache('student.timetable');
      tt ??= await studentEnsure(
        'student.timetable',
        () => widget.api.timetable(),
      );
      final sessions = lessonSessionsFromTimetablePayload(tt);
      if (!mounted) return;
      setState(() => _nextLesson = nextLessonToday(sessions));
      unawaited(
        TichNotifications.instance.scheduleLessonReminders(sessions),
      );
    } catch (_) {}
  }

  Widget _notificationAction() {
    final icon =
        usesCupertino ? CupertinoIcons.bell : Icons.notifications_outlined;
    return Stack(
      clipBehavior: Clip.none,
      children: [
        IconButton(
          tooltip: 'Notifications',
          onPressed: () async {
            await openStudentNotifications(context, widget.api);
            _reload();
          },
          icon: Icon(icon),
        ),
        if (_unread > 0)
          Positioned(
            right: 6,
            top: 6,
            child: Container(
              constraints: const BoxConstraints(minWidth: 16),
              height: 16,
              padding: const EdgeInsets.symmetric(horizontal: 4),
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: Colors.red.shade600,
                borderRadius: BorderRadius.circular(999),
              ),
              child: Text(
                _unread > 99 ? '99+' : '$_unread',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 9,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return TichLiveRefreshBinder(
      onLiveRefresh: _liveRefresh,
      child: AdaptiveScaffold(
      title: 'Student Portal',
      hideAppBar: true,
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snap) {
          return studentCachedMapBody(
            snap: snap,
            memoryCache: _dataCache,
            persistKey: _cacheKey,
            onRetry: _reload,
            autoRecoverOnError: true,
            recoverScheduled: _recoverScheduled,
            setRecoverScheduled: (v) => _recoverScheduled = v,
            mounted: () => mounted,
            builder: (data) {
          final student =
              Map<String, dynamic>.from(data['student'] as Map? ?? {});
          final stats =
              Map<String, dynamic>.from(data['overview_stats'] as Map? ?? {});
          final finance =
              Map<String, dynamic>.from(data['finance_summary'] as Map? ?? {});
          final preview = data['notifications_preview'] as List? ?? const [];

          final identity = [
            student['registration_number'],
            student['program'],
          ].where((e) => e != null && '$e'.isNotEmpty).join(' · ');
          final nextUnit = _nextLesson == null
              ? null
              : [
                  _nextLesson!['unit_code'],
                  _nextLesson!['unit_name'],
                ].where((e) => e != null && '$e'.isNotEmpty).join(' · ');
          final nextStart = _nextLesson?['start_time']?.toString();
          final nextRoom = _nextLesson?['room']?.toString();

          final colors = TichPortalPageColors.of(context);
          return ColoredBox(
            color: colors.pageBg,
            child: RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: TichPortalPageColors.listPadding,
              children: [
                TichPortalInBodyHeader(
                  title: student['full_name']?.toString() ?? 'Student',
                  subtitle:
                      identity.isEmpty ? 'Student Portal' : identity,
                  trailing: _notificationAction(),
                ),
                const SizedBox(height: 12),
                Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      PortalHeroPill(
                        icon: Icons.school_outlined,
                        label: stats['enrollment_status']?.toString() ??
                            student['enrollment_status']?.toString() ??
                            'enrolled',
                      ),
                      PortalHeroPill(
                        icon: Icons.payments_outlined,
                        label:
                            'Fees: ${stats['fee_clearance'] ?? finance['fee_clearance_status'] ?? 'pending'}',
                      ),
                      if (_unread > 0)
                        PortalHeroPill(
                          icon: Icons.notifications_active_outlined,
                          label: '$_unread unread',
                        ),
                    ],
                  ),
                if (_nextLesson != null) ...[
                  const SizedBox(height: 14),
                  TichCard(
                    onTapDown: (_) => StudentPrefetch.timetable(widget.api),
                    onTap: () => openStudentTimetable(context, widget.api),
                    child: Row(
                      children: [
                        Container(
                          width: 44,
                          height: 44,
                          decoration: BoxDecoration(
                            color: TichColors.greenLight,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.schedule,
                            color: TichColors.greenDark,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Up next',
                                style: tichUi(
                                  fontSize: 11,
                                  color: TichColors.neutralMuted,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                nextUnit?.isNotEmpty == true
                                    ? nextUnit!
                                    : 'Upcoming class',
                                style: tichUi(fontWeight: FontWeight.w700),
                              ),
                              Text(
                                [
                                  if (nextStart != null && nextStart.isNotEmpty)
                                    nextStart.substring(
                                      0,
                                      nextStart.length >= 5 ? 5 : nextStart.length,
                                    ),
                                  if (nextRoom != null && nextRoom.isNotEmpty)
                                    'Room $nextRoom',
                                ].join(' · '),
                                style: tichUi(
                                  fontSize: 12,
                                  color: TichColors.neutralMuted,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Icon(
                          Icons.chevron_right,
                          color: TichColors.neutralMuted,
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                const TichSectionHeader('Overview'),
                Row(
                  children: [
                    StudentStatTile(
                      label: 'Outstanding',
                      value: money(
                        stats['outstanding_balance'] ??
                            finance['outstanding_balance'],
                      ),
                    ),
                    const SizedBox(width: 8),
                    StudentStatTile(
                      label: 'Units',
                      value: '${stats['registered_unit_count'] ?? 0}',
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    StudentStatTile(
                      label: 'Grades',
                      value: '${stats['grade_count'] ?? 0}',
                    ),
                    const SizedBox(width: 8),
                    StudentStatTile(
                      label: 'Documents',
                      value: '${stats['document_count'] ?? 0}',
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                QuickActionsGrid(
                  actions: [
                    QuickAction(
                      label: 'Pay fees',
                      icon: Icons.payments_outlined,
                      onTap: () => openStudentFinance(context, widget.api),
                    ),
                    QuickAction(
                      label: 'My profile',
                      icon: Icons.person_outline,
                      onTap: () => openStudentProfile(context, widget.api),
                    ),
                    QuickAction(
                      label: 'Documents',
                      icon: Icons.folder_outlined,
                      onTap: () => openStudentDocuments(context, widget.api),
                    ),
                    QuickAction(
                      label: 'Suggestion box',
                      icon: Icons.lightbulb_outline,
                      onTap: () =>
                          openStudentSuggestions(context, widget.api),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                const TichSectionHeader('Recent notifications'),
                if (preview.isEmpty)
                  const TichCard(child: TichEmpty('No notifications yet.'))
                else
                  ...preview.map((raw) {
                    final n = Map<String, dynamic>.from(raw as Map);
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: TichCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              n['title']?.toString() ?? 'Notification',
                              style: tichUi(fontWeight: FontWeight.w600),
                            ),
                            if ((n['body']?.toString() ?? '').isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(
                                n['body'].toString(),
                                style: tichUi(
                                  fontSize: 13,
                                  color: TichColors.neutralMuted,
                                ),
                              ),
                            ],
                            const SizedBox(height: 6),
                            Text(
                              formatDateTime(n['created_at']),
                              style: tichUi(fontSize: 11),
                            ),
                          ],
                        ),
                      ),
                    );
                  }),
              ],
            ),
          ),
          );
            },
          );
        },
      ),
      ),
    );
  }
}
