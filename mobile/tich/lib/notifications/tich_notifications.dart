import 'dart:async';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:timezone/data/latest.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;
import 'package:package_info_plus/package_info_plus.dart';
import 'package:uuid/uuid.dart';
import 'package:workmanager/workmanager.dart';

import '../data/api_client.dart';
import '../data/mobile_app_auto_update.dart';
import '../data/tich_cold_start.dart';
import '../data/tich_power_policy.dart';
import '../sync/tich_background_sync.dart';
import '../ui/widgets/tich_brand_logo.dart';
import 'tich_notification_router.dart';

const _channelId = 'tich_alerts';
const _channelName = 'TICH Alerts';
const _syncTask = 'tich.notification.sync';
const _clockInRefreshTask = 'tich.clockin.refresh';
const _fieldSyncTask = tichFieldSyncTask;
const _appUpdatePrefetchTask = 'tich.app.update.prefetch';
const _deviceIdKey = 'tich_push_device_id';
const _shownIdsKey = 'tich_shown_notification_ids';
const _lastClockInNudgeKey = 'tich_last_clockin_nudge_ms';
const _clockInIdsKey = 'tich_clockin_notification_ids';
const _clockOutIdsKey = 'tich_clockout_notification_ids';
const _clockInScheduleDays = 14;
const _clockOutScheduleDays = 14;
const _clockOutHour = 17;
const _clockOutMinutes = [0, 15, 30];

@pragma('vm:entry-point')
void tichNotificationDispatcherCallback() {
  Workmanager().executeTask((task, inputData) async {
    if (task == _syncTask || task == _clockInRefreshTask) {
      await TichNotifications.instance.runBackgroundMaintenance();
    }
    if (task == _fieldSyncTask) {
      final client = ApiClient();
      await TichBackgroundSync.instance.tryFlush(client, force: true);
    }
    if (task == _appUpdatePrefetchTask) {
      await MobileAppAutoUpdate.backgroundPrefetchAndNotify(
        showNotification: ({required title, required body}) async {
          await TichNotifications.instance.showPopup(
            id: MobileAppAutoUpdate.notificationId,
            title: title,
            body: body,
            payload: appUpdateNotificationPayload,
          );
        },
      );
    }
    return true;
  });
}

class TichNotifications {
  TichNotifications._();
  static final TichNotifications instance = TichNotifications._();

  final FlutterLocalNotificationsPlugin _plugin =
      FlutterLocalNotificationsPlugin();
  ApiClient _api = ApiClient();
  bool _ready = false;
  bool _initStarted = false;

  bool get isReady => _ready;
  String? _deviceId;
  Future<void>? _clockInInflight;
  Future<void>? _clockOutInflight;
  Future<void>? _lessonInflight;
  final List<int> _clockInIds = [];
  final List<int> _clockOutIds = [];
  final List<int> _lessonIds = [];
  DateTime? _lastClockInScheduleAt;
  DateTime? _lastNotificationSyncAt;

  void attachApiClient(ApiClient client) {
    _api = client;
  }

  Future<void> init() async {
    if (_ready || _initStarted) return _ready ? Future.value() : _waitReady();
    _initStarted = true;

    try {
      // Smaller timezone DB load path than default when available.
      tzdata.initializeTimeZones();
      tz.setLocalLocation(tz.getLocation('Africa/Nairobi'));

      final android = AndroidInitializationSettings(
        TichBrandAssets.androidNotificationIcon,
      );
      const ios = DarwinInitializationSettings(
        requestAlertPermission: false,
        requestBadgePermission: false,
        requestSoundPermission: false,
      );
      await _plugin.initialize(
        settings: InitializationSettings(android: android, iOS: ios),
        onDidReceiveNotificationResponse: _onNotificationTapped,
        onDidReceiveBackgroundNotificationResponse: _onBackgroundNotificationTapped,
      );

      final launchDetails = await _plugin.getNotificationAppLaunchDetails();
      if (launchDetails?.didNotificationLaunchApp ?? false) {
        TichNotificationRouter.instance.enqueuePayload(
          launchDetails?.notificationResponse?.payload,
        );
      }

      final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();
      await androidPlugin?.createNotificationChannel(
        const AndroidNotificationChannel(
          _channelId,
          _channelName,
          description: 'Clock-in, class, and portal alerts',
          importance: Importance.max,
          playSound: true,
          enableVibration: true,
          showBadge: true,
        ),
      );

      final prefs = await SharedPreferences.getInstance();
      _deviceId = prefs.getString(_deviceIdKey);
      if (_deviceId == null || _deviceId!.isEmpty) {
        _deviceId = const Uuid().v4();
        await prefs.setString(_deviceIdKey, _deviceId!);
      }

      _ready = true;

      unawaited(_initWorkmanager());
    } catch (_) {
      _ready = true; // allow app to proceed even if notifications fail
    }
  }

  @pragma('vm:entry-point')
  static void _onBackgroundNotificationTapped(NotificationResponse response) {
    TichNotificationRouter.instance.enqueuePayload(response.payload);
  }

  void _onNotificationTapped(NotificationResponse response) {
    TichNotificationRouter.instance.enqueuePayload(response.payload);
  }

  Future<void> _waitReady() async {
    while (!_ready) {
      await Future<void>.delayed(const Duration(milliseconds: 40));
    }
  }

  Future<bool> notificationPermissionGranted() async {
    if (kIsWeb || !(Platform.isAndroid || Platform.isIOS)) return true;
    if (Platform.isIOS) {
      final iosPlugin = _plugin.resolvePlatformSpecificImplementation<
          IOSFlutterLocalNotificationsPlugin>();
      final options = await iosPlugin?.checkPermissions();
      if (options != null) {
        return options.isEnabled;
      }
    }
    return Permission.notification.isGranted;
  }

  /// Call after in-app rationale (see [TichPermissionDisclosures]).
  Future<void> requestNotificationPermissions() async {
    try {
      if (kIsWeb || !(Platform.isAndroid || Platform.isIOS)) return;
      if (Platform.isIOS) {
        final iosPlugin = _plugin.resolvePlatformSpecificImplementation<
            IOSFlutterLocalNotificationsPlugin>();
        await iosPlugin?.requestPermissions(
          alert: true,
          badge: true,
          sound: true,
        );
        return;
      }
      final androidPlugin = _plugin.resolvePlatformSpecificImplementation<
          AndroidFlutterLocalNotificationsPlugin>();
      await Permission.notification.request();
      await androidPlugin?.requestNotificationsPermission();
    } catch (_) {}
  }

  Future<bool> _ensureNotificationPermissions({bool request = false}) async {
    if (await notificationPermissionGranted()) return true;
    if (!request) return false;
    await requestNotificationPermissions();
    return notificationPermissionGranted();
  }

  Future<void> _initWorkmanager() async {
    try {
      await Workmanager().initialize(tichNotificationDispatcherCallback);
      await Workmanager().registerPeriodicTask(
        'tich-notification-sync',
        _syncTask,
        frequency: TichPowerPolicy.workmanagerSyncInterval,
        existingWorkPolicy: ExistingPeriodicWorkPolicy.keep,
        constraints: Constraints(
          networkType: NetworkType.connected,
          requiresBatteryNotLow: true,
        ),
      );
      await Workmanager().registerPeriodicTask(
        'tich-clockin-refresh',
        _clockInRefreshTask,
        frequency: TichPowerPolicy.workmanagerClockInterval,
        existingWorkPolicy: ExistingPeriodicWorkPolicy.keep,
        constraints: Constraints(
          networkType: NetworkType.connected,
          requiresBatteryNotLow: true,
        ),
      );
      await Workmanager().registerPeriodicTask(
        'tich-field-sync',
        _fieldSyncTask,
        frequency: TichPowerPolicy.workmanagerSyncInterval,
        existingWorkPolicy: ExistingPeriodicWorkPolicy.keep,
        constraints: Constraints(
          networkType: NetworkType.connected,
          requiresBatteryNotLow: true,
        ),
      );
      await Workmanager().registerPeriodicTask(
        'tich-app-update-prefetch',
        _appUpdatePrefetchTask,
        frequency: const Duration(hours: 6),
        existingWorkPolicy: ExistingPeriodicWorkPolicy.update,
        constraints: Constraints(
          networkType: NetworkType.connected,
          requiresBatteryNotLow: true,
        ),
      );
    } catch (_) {}
  }

  Future<void> registerDeviceToken() async {
    if (!_ready) await init();
    try {
      final packageInfo = await PackageInfo.fromPlatform();
      await _api.post('/auth/device-token', body: {
        'device_token': _deviceId,
        'platform': !kIsWeb && Platform.isIOS ? 'ios' : 'android',
        'device_name': Platform.operatingSystem,
        'app_version': packageInfo.version,
      });
    } catch (_) {}
  }

  Future<void> onAuthenticated({required bool isStudent}) async {
    if (!_ready) {
      unawaited(
        init().then((_) => onAuthenticated(isStudent: isStudent)),
      );
      return;
    }
    unawaited(registerDeviceToken());
    if (!isStudent && !TichColdStart.isEmptyDiskSession) {
      unawaited(refreshClockInRemindersFromServer());
    }
    Future<void>.delayed(
      TichColdStart.isEmptyDiskSession
          ? const Duration(seconds: 25)
          : Duration.zero,
      () => unawaited(syncFromServerInBackground(isStudent: isStudent)),
    );
  }

  /// Align local clock-in/out alarms with server attendance (web or mobile clock).
  Future<void> applyAttendanceReminderSchedule(
    Map<String, dynamic> data,
  ) async {
    if (!_ready) await init();
    if (!await _ensureNotificationPermissions()) return;
    final today = data['today'];
    final clockedIn = today is Map && today['clock_in_at'] != null;
    final status = data['clock_in_status'];
    final needsClockIn = status is Map && status['needs_clock_in'] == true;
    final needsClockOut = status is Map && status['needs_clock_out'] == true;
    final clockedOut = today is Map && today['clock_out_at'] != null;
    final skipIn = clockedIn || !needsClockIn;
    await scheduleClockInReminders(alreadyClockedIn: skipIn);
    await scheduleClockOutReminders(
      needsClockOut: needsClockOut && !clockedOut,
    );
  }

  /// Keeps clock-in alarms current (any signed-in staff, any portal tab).
  Future<void> refreshClockInRemindersFromServer({bool force = false}) async {
    if (!force &&
        _lastClockInScheduleAt != null &&
        DateTime.now().difference(_lastClockInScheduleAt!) <
            TichPowerPolicy.clockInScheduleMinGap) {
      return;
    }
    if (!_ready) await init();
    try {
      final data = await _api.get(
        '/employee/attendance',
        bypassDedupe: true,
      );
      await applyAttendanceReminderSchedule(data);
    } catch (_) {
      await scheduleClockInReminders(alreadyClockedIn: false);
      await scheduleClockOutReminders(needsClockOut: false);
    } finally {
      _lastClockInScheduleAt = DateTime.now();
    }
  }

  static bool shouldSuppressAttendanceServerNotification(
    String? entityType,
    Map<String, dynamic>? attendance,
  ) {
    if (entityType != 'attendance_clock_in' &&
        entityType != 'attendance_clock_out') {
      return false;
    }
    if (attendance == null) return false;
    final status = attendance['clock_in_status'];
    final today = attendance['today'];
    final needsClockIn = status is Map && status['needs_clock_in'] == true;
    final needsClockOut = status is Map && status['needs_clock_out'] == true;
    final clockedIn = today is Map && today['clock_in_at'] != null;
    final clockedOut = today is Map && today['clock_out_at'] != null;
    if (entityType == 'attendance_clock_in') {
      return clockedIn || !needsClockIn;
    }
    return clockedOut || !needsClockOut;
  }

  /// Workmanager entry: server sync + clock-in schedule refresh while app is closed.
  Future<void> runBackgroundMaintenance() async {
    try {
      if (!_ready) await init();
      await refreshClockInRemindersFromServer(force: true);
      await syncFromServerInBackground(isStudent: false, force: true);
    } catch (_) {}
  }

  NotificationDetails get _details => NotificationDetails(
        android: AndroidNotificationDetails(
          _channelId,
          _channelName,
          channelDescription: 'Clock-in, class, and portal alerts',
          importance: Importance.max,
          priority: Priority.max,
          category: AndroidNotificationCategory.reminder,
          visibility: NotificationVisibility.public,
          icon: TichBrandAssets.androidNotificationIcon,
          playSound: true,
          enableVibration: true,
          ticker: 'TICH',
        ),
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
          interruptionLevel: InterruptionLevel.timeSensitive,
        ),
      );

  Future<void> showPopup({
    required String title,
    required String body,
    int id = 0,
    String? payload,
  }) async {
    if (!_ready) await init();
    try {
      await _plugin.show(
        id: id == 0
            ? DateTime.now().millisecondsSinceEpoch.remainder(100000)
            : id,
        title: title,
        body: body,
        notificationDetails: NotificationDetails(
          android: AndroidNotificationDetails(
            _channelId,
            _channelName,
            channelDescription: 'Clock-in, class, and portal alerts',
            importance: Importance.max,
            priority: Priority.max,
            category: AndroidNotificationCategory.reminder,
            visibility: NotificationVisibility.public,
            icon: TichBrandAssets.androidNotificationIcon,
            styleInformation: BigTextStyleInformation(body),
            playSound: true,
            enableVibration: true,
            ticker: title,
          ),
          iOS: const DarwinNotificationDetails(
            presentAlert: true,
            presentBadge: true,
            presentSound: true,
            interruptionLevel: InterruptionLevel.timeSensitive,
          ),
        ),
        payload: payload,
      );
    } catch (_) {
      // The browser refuses until it has granted notification permission, and a
      // missed popup must never surface as an error on the page that raised it.
    }
  }

  Future<void> scheduleClockInReminders({required bool alreadyClockedIn}) {
    _clockInInflight ??=
        _scheduleClockInReminders(alreadyClockedIn).whenComplete(() {
      _clockInInflight = null;
    });
    return _clockInInflight!;
  }

  Future<void> _scheduleClockInReminders(bool alreadyClockedIn) async {
    if (!_ready) await init();
    if (!await _ensureNotificationPermissions()) return;
    await _loadPersistedClockInIds();
    await _cancelTracked(_clockInIds);
    if (alreadyClockedIn) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_lastClockInNudgeKey);
      await _persistClockInIds();
      return;
    }

    final now = tz.TZDateTime.now(tz.local);
    if (now.weekday == DateTime.saturday || now.weekday == DateTime.sunday) {
      return;
    }

    const title = 'Clock-in reminder';
    const body =
        'You have not clocked in yet today. Open TICH in Africa to clock in.';

    // Immediate heads-up if already past 08:00 EAT and still not clocked in
    // (throttled so opening Home/Clock does not spam every few seconds).
    final eightAm = tz.TZDateTime(tz.local, now.year, now.month, now.day, 8);
    if (!now.isBefore(eightAm) && now.hour < 18) {
      final prefs = await SharedPreferences.getInstance();
      final lastMs = prefs.getInt(_lastClockInNudgeKey) ?? 0;
      final last = DateTime.fromMillisecondsSinceEpoch(lastMs);
      if (now.difference(last) >= const Duration(minutes: 30)) {
        await showPopup(
          title: title,
          body: body,
          id: 7999,
            payload: TichNotificationRouter.instance.payloadForLocal(
              target: 'attendance',
              actionUrl: '/employee/attendance',
              entityType: 'attendance_clock_in',
            ),
          );
        await prefs.setInt(
          _lastClockInNudgeKey,
          now.millisecondsSinceEpoch,
        );
      }
    }

    // Weekday nudges at 08:00 and 13:00 EAT for the next two weeks (same intent as
    // half-hour reminders, without scheduling hundreds of OS alarms).
    const reminderHours = [8, 13];
    var id = 8000;
    for (var dayOffset = 0; dayOffset < _clockInScheduleDays; dayOffset++) {
      final day = now.add(Duration(days: dayOffset));
      if (day.weekday == DateTime.saturday || day.weekday == DateTime.sunday) {
        continue;
      }
      for (final hour in reminderHours) {
        if (id > 8990) break;
        final slot = tz.TZDateTime(
          tz.local,
          day.year,
          day.month,
          day.day,
          hour,
          0,
        );
        if (!slot.isAfter(now)) continue;
        await _plugin.zonedSchedule(
          id: id,
          scheduledDate: slot,
          notificationDetails: _details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          title: title,
          body: body,
          payload: TichNotificationRouter.instance.payloadForLocal(
            target: 'attendance',
            actionUrl: '/employee/attendance',
            entityType: 'attendance_clock_in',
          ),
        );
        _clockInIds.add(id);
        id++;
      }
    }
    await _persistClockInIds();
  }

  Future<void> cancelClockInReminders() async {
    await _loadPersistedClockInIds();
    await _cancelTracked(_clockInIds);
    await _persistClockInIds();
  }

  Future<void> scheduleClockOutReminders({required bool needsClockOut}) {
    _clockOutInflight ??=
        _scheduleClockOutReminders(needsClockOut).whenComplete(() {
      _clockOutInflight = null;
    });
    return _clockOutInflight!;
  }

  Future<void> _scheduleClockOutReminders(bool needsClockOut) async {
    if (!_ready) await init();
    if (!await _ensureNotificationPermissions()) return;
    await _loadPersistedClockOutIds();
    await _cancelTracked(_clockOutIds);
    if (!needsClockOut) {
      await _persistClockOutIds();
      return;
    }

    final now = tz.TZDateTime.now(tz.local);
    const title = 'Clock-out reminder';
    const body =
        'Please clock out for today. Open TICH in Africa → Attendance.';

    var id = 7000;
    for (var dayOffset = 0; dayOffset < _clockOutScheduleDays; dayOffset++) {
      final day = now.add(Duration(days: dayOffset));
      if (day.weekday == DateTime.saturday || day.weekday == DateTime.sunday) {
        continue;
      }
      for (final minute in _clockOutMinutes) {
        if (id > 7090) break;
        final slot = tz.TZDateTime(
          tz.local,
          day.year,
          day.month,
          day.day,
          _clockOutHour,
          minute,
        );
        if (!slot.isAfter(now)) continue;
        await _plugin.zonedSchedule(
          id: id,
          scheduledDate: slot,
          notificationDetails: _details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          title: title,
          body: body,
          payload: TichNotificationRouter.instance.payloadForLocal(
            target: 'attendance',
            actionUrl: '/employee/attendance',
            entityType: 'attendance_clock_out',
          ),
        );
        _clockOutIds.add(id);
        id++;
      }
    }
    await _persistClockOutIds();
  }

  Future<void> cancelClockOutReminders() async {
    await _loadPersistedClockOutIds();
    await _cancelTracked(_clockOutIds);
    await _persistClockOutIds();
  }

  Future<void> _loadPersistedClockOutIds() async {
    final prefs = await SharedPreferences.getInstance();
    if (_clockOutIds.isNotEmpty) return;
    final raw = prefs.getStringList(_clockOutIdsKey) ?? const [];
    _clockOutIds
      ..clear()
      ..addAll(raw.map((e) => int.tryParse(e)).whereType<int>());
  }

  Future<void> _persistClockOutIds() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(
      _clockOutIdsKey,
      _clockOutIds.map((e) => e.toString()).toList(),
    );
  }

  Future<void> _loadPersistedClockInIds() async {
    final prefs = await SharedPreferences.getInstance();
    if (_clockInIds.isNotEmpty) return;
    final raw = prefs.getStringList(_clockInIdsKey) ?? const [];
    _clockInIds
      ..clear()
      ..addAll(raw.map((e) => int.tryParse(e)).whereType<int>());
  }

  Future<void> _persistClockInIds() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(
      _clockInIdsKey,
      _clockInIds.map((e) => e.toString()).toList(),
    );
  }

  Future<void> scheduleLessonReminders(
    List<Map<String, dynamic>> sessions,
  ) {
    _lessonInflight ??=
        _scheduleLessonReminders(sessions).whenComplete(() {
      _lessonInflight = null;
    });
    return _lessonInflight!;
  }

  Future<void> _scheduleLessonReminders(
    List<Map<String, dynamic>> sessions,
  ) async {
    if (!_ready) await init();
    if (!await _ensureNotificationPermissions()) return;
    await _cancelTracked(_lessonIds);

    final now = tz.TZDateTime.now(tz.local);
    var id = 9000;
    var scheduled = 0;

    for (final s in sessions) {
      if (scheduled >= 8) break;
      final day = (s['day_of_week'] as num?)?.toInt();
      if (day == null) continue;
      final startRaw = s['start_time']?.toString() ?? '';
      final parts = startRaw.split(':');
      if (parts.length < 2) continue;
      final hour = int.tryParse(parts[0]) ?? 0;
      final minute = int.tryParse(parts[1]) ?? 0;

      var start = tz.TZDateTime(
        tz.local,
        now.year,
        now.month,
        now.day,
        hour,
        minute,
      );
      var delta = (day - now.weekday) % 7;
      if (delta < 0) delta += 7;
      if (delta == 0 && !start.isAfter(now)) delta = 7;
      if (delta > 0) start = start.add(Duration(days: delta));

      final remindAt = start.subtract(const Duration(minutes: 30));
      if (!remindAt.isAfter(now)) continue;

      final unit = [
        s['unit_code'],
        s['unit_name'],
      ].where((e) => e != null && '$e'.isNotEmpty).join(' · ');
      final room = s['room']?.toString();
      final body =
          '${unit.isEmpty ? 'Your next class' : unit} starts at ${parts[0].padLeft(2, '0')}:${parts[1].padLeft(2, '0')}'
          '${room != null && room.isNotEmpty ? ' in $room' : ''}.';

      await _plugin.zonedSchedule(
        id: id,
        scheduledDate: remindAt,
        notificationDetails: NotificationDetails(
          android: AndroidNotificationDetails(
            _channelId,
            _channelName,
            importance: Importance.max,
            priority: Priority.max,
            category: AndroidNotificationCategory.reminder,
            icon: TichBrandAssets.androidNotificationIcon,
            styleInformation: BigTextStyleInformation(body),
            playSound: true,
            enableVibration: true,
            ticker: 'Class starting soon',
          ),
          iOS: const DarwinNotificationDetails(
            presentAlert: true,
            presentBadge: true,
            presentSound: true,
            interruptionLevel: InterruptionLevel.timeSensitive,
          ),
        ),
        androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
        title: 'Class starting soon',
        body: body,
        payload: 'timetable',
      );
      _lessonIds.add(id);
      id++;
      scheduled++;
    }
  }

  Future<void> _cancelTracked(List<int> ids) async {
    if (ids.isEmpty) return;
    final copy = List<int>.from(ids);
    ids.clear();
    await Future.wait(copy.map((id) => _plugin.cancel(id: id)));
    if (identical(ids, _clockInIds)) {
      await _persistClockInIds();
    }
  }

  Future<Set<String>> _shownIds() async {
    final prefs = await SharedPreferences.getInstance();
    return (prefs.getStringList(_shownIdsKey) ?? const []).toSet();
  }

  Future<void> _markShown(String key) async {
    final prefs = await SharedPreferences.getInstance();
    final list = prefs.getStringList(_shownIdsKey) ?? <String>[];
    if (list.contains(key)) return;
    list.add(key);
    while (list.length > 120) {
      list.removeAt(0);
    }
    await prefs.setStringList(_shownIdsKey, list);
  }

  Future<void> syncFromServerInBackground({bool? isStudent, bool force = false}) async {
    if (!force &&
        _lastNotificationSyncAt != null &&
        DateTime.now().difference(_lastNotificationSyncAt!) <
            TichPowerPolicy.notificationSyncMinGap) {
      return;
    }
    try {
      if (!_ready) await init();
      final shown = await _shownIds();

      Map<String, dynamic>? employeeAttendance;
      if (isStudent != true) {
        try {
          employeeAttendance = await _api.get(
            '/employee/attendance',
            bypassDedupe: true,
          );
        } catch (_) {}
      }

      Future<void> drain(String path, String readField) async {
        final data = await _api.get(path, bypassDedupe: force);
        final items = data['items'] as List? ?? const [];
        for (final raw in items.take(5)) {
          final n = Map<String, dynamic>.from(raw as Map);
          final id = n['id']?.toString() ?? '';
          if (id.isEmpty) continue;
          final key = '$path:$id';
          if (shown.contains(key)) continue;
          final isRead = readField == 'is_read'
              ? n['is_read'] == true
              : n['read_at'] != null;
          if (isRead) continue;
          final entityType = n['related_entity_type']?.toString();
          if (path == '/employee/notifications' &&
              shouldSuppressAttendanceServerNotification(
                entityType,
                employeeAttendance,
              )) {
            await _markShown(key);
            continue;
          }
          await showPopup(
            title: n['title']?.toString() ?? 'TICH',
            body: n['body']?.toString() ?? '',
            id: 7000 + (int.tryParse(id) ?? 0) % 500,
            payload: TichNotificationRouter.instance.payloadForLocal(
              actionUrl: n['action_url']?.toString(),
              entityType: n['related_entity_type']?.toString(),
            ),
          );
          await _markShown(key);
        }
      }

      if (isStudent == true) {
        await drain('/student/notifications', 'read_at');
        return;
      }
      if (isStudent == false) {
        await drain('/employee/notifications', 'is_read');
        return;
      }
      try {
        await drain('/employee/notifications', 'is_read');
      } catch (_) {
        await drain('/student/notifications', 'read_at');
      }
    } catch (_) {
    } finally {
      _lastNotificationSyncAt = DateTime.now();
    }
  }
}
