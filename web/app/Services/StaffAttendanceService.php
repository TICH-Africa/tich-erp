<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use App\Services\Sidebar\PortalSidebarBroadcastService;
use App\Support\SchemaProbe;

class StaffAttendanceService
{
    public function __construct(
        protected AuditService $auditService,
        protected StaffClockInLocationService $clockInLocation,
        protected StaffClockInSiteService $clockInSite,
        protected WeeklyTimeLogService $timeLogs,
        protected PlatformNotificationService $platformNotifications,
        protected PortalSidebarBroadcastService $sidebarBroadcast,
    ) {}

    public function todayRecord(Staff $staff): ?StaffAttendance
    {
        return StaffAttendance::query()
            ->where('staff_id', $staff->id)
            ->whereDate('attendance_date', today())
            ->first();
    }

    /**
     * @return Collection<int, StaffAttendance>
     */
    public function recentRecords(Staff $staff, int $limit = 14): Collection
    {
        return StaffAttendance::query()
            ->with('clockInCampus')
            ->where('staff_id', $staff->id)
            ->orderByDesc('attendance_date')
            ->limit($limit)
            ->get();
    }

    public function clockIn(Staff $staff, array $data = []): StaffAttendance
    {
        $existing = $this->todayRecord($staff);

        $replacingUnverified = $existing
            && $existing->clock_in_time
            && ! $existing->clock_out_time
            && $existing->needsClockInLocationVerification();

        if ($existing && $existing->clock_in_time && ! $existing->clock_out_time) {
            if (! $existing->needsClockInLocationVerification()) {
                throw new \RuntimeException('You are already clocked in for today.');
            }
        }

        if ($existing && $existing->clock_out_time) {
            throw new \RuntimeException('You have already completed today\'s attendance.');
        }

        $data = $this->clockInSite->normalizeClockInSite($data);

        $location = $this->clockInLocation->resolveClockInLocation($staff, $data, $replacingUnverified);

        $record = StaffAttendance::query()->updateOrCreate(
            [
                'staff_id' => $staff->id,
                'attendance_date' => today()->toDateString(),
            ],
            [
                'clock_in_time' => now()->format('H:i:s'),
                'is_present' => true,
                'is_off_campus' => ! empty($data['is_off_campus']),
                'field_project_name' => $data['field_project_name'] ?? null,
                'clock_in_campus_id' => $data['clock_in_campus_id'] ?? null,
                'clock_in_campus_other' => $data['clock_in_campus_other'] ?? null,
                'location_lat_long' => $location['location_lat_long'],
                'clock_in_latitude' => $location['latitude'],
                'clock_in_longitude' => $location['longitude'],
                'clock_in_accuracy_m' => $location['accuracy_m'],
                'location_verification_status' => $location['location_verification_status'],
                'hr_review_status' => config('hr-attendance.require_hr_review', true)
                    ? StaffAttendance::HR_STATUS_PENDING
                    : StaffAttendance::HR_STATUS_APPROVED,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $staff->id,
            ]
        );

        $this->auditService->log(
            'hr.attendance.clock_in',
            'staff_attendance',
            $record->id,
            null,
            [
                'staff_id' => $staff->id,
                'attendance_date' => $record->attendance_date?->toDateString(),
                'clock_in_time' => (string) $record->clock_in_time,
                'is_off_campus' => (bool) $record->is_off_campus,
                'location_verification_status' => $record->location_verification_status,
                'clock_in_latitude' => $record->clock_in_latitude,
                'clock_in_longitude' => $record->clock_in_longitude,
                'distance_from_campus_m' => $location['distance_from_campus_m'],
            ],
        );

        // The log for this week carries the clocked times, whoever opened it first.
        // A log hiccup must never cost the staff member their clock-in.
        try {
            $this->timeLogs->syncClockedDay($staff, $record);
        } catch (\Throwable) {
        }

        $this->syncAttendanceReminderChannels($staff, ['attendance_clock_in']);

        return $record->fresh();
    }

    public function clockOut(Staff $staff, ?string $notes = null): StaffAttendance
    {
        $record = $this->todayRecord($staff);

        if (! $record || ! $record->clock_in_time) {
            throw new \RuntimeException('You must clock in before clocking out.');
        }

        if ($record->clock_out_time) {
            throw new \RuntimeException('You have already clocked out for today.');
        }

        $clockOut = now();
        $clockIn = Carbon::parse($record->attendance_date->format('Y-m-d').' '.$record->clock_in_time);
        $workHours = round($clockIn->floatDiffInHours($clockOut), 2);

        $record->update([
            'clock_out_time' => $clockOut->format('H:i:s'),
            'work_hours' => $workHours,
            'notes' => $notes ?? $record->notes,
        ]);

        $this->auditService->log(
            'hr.attendance.clock_out',
            'staff_attendance',
            $record->id,
            null,
            [
                'staff_id' => $staff->id,
                'clock_out_time' => (string) $record->clock_out_time,
                'work_hours' => (float) $record->work_hours,
            ],
        );

        try {
            $this->timeLogs->syncClockedDay($staff, $record);
        } catch (\Throwable) {
        }

        $this->syncAttendanceReminderChannels($staff, ['attendance_clock_in', 'attendance_clock_out']);

        return $record->fresh();
    }

    /**
     * @param  list<string>  $dismissEntityTypes
     */
    protected function syncAttendanceReminderChannels(Staff $staff, array $dismissEntityTypes): void
    {
        if (! $staff->user_id) {
            return;
        }

        $this->platformNotifications->markUnreadReadForEntityTypes(
            (int) $staff->user_id,
            $dismissEntityTypes,
        );
        $this->sidebarBroadcast->broadcastStaffPortals($staff);
    }

    /**
     * Whether the employee should be prompted to clock in today (working day, not on leave/holiday).
     *
     * @return array{
     *     needs_clock_in: bool,
     *     needs_clock_out: bool,
     *     is_holiday: bool,
     *     on_leave: bool,
     *     is_weekend: bool,
     *     clocked_in: bool,
     *     clocked_out: bool
     * }
     */
    public function clockInPromptStatus(Staff $staff, ?Carbon $now = null): array
    {
        $now = ($now ?? now('Africa/Nairobi'))->timezone('Africa/Nairobi');
        $today = $now->toDateString();
        $isWeekend = $now->isWeekend();
        $isHoliday = $this->isPublicHoliday($today);
        $onLeave = $this->isOnApprovedLeave($staff, $today);
        $record = $this->todayRecord($staff);
        $clockedIn = $record !== null && $record->clock_in_time !== null;
        $completed = $record !== null && $record->clock_out_time !== null;

        $needsClockIn = ! $isWeekend
            && ! $isHoliday
            && ! $onLeave
            && ! $clockedIn
            && ! $completed;

        $needsClockOut = ! $isWeekend
            && ! $isHoliday
            && ! $onLeave
            && $clockedIn
            && ! $completed;

        return [
            'needs_clock_in' => $needsClockIn,
            'needs_clock_out' => $needsClockOut,
            'is_holiday' => $isHoliday,
            'on_leave' => $onLeave,
            'is_weekend' => $isWeekend,
            'clocked_in' => $clockedIn,
            'clocked_out' => $completed,
        ];
    }

    protected function isPublicHoliday(string $date): bool
    {
        if (! SchemaProbe::hasTable('public_holidays')) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('public_holidays')
            ->where('holiday_date', $date)
            ->exists();
    }

    protected function isOnApprovedLeave(Staff $staff, string $date): bool
    {
        if (! SchemaProbe::hasTable('leave_requests')) {
            return false;
        }

        return LeaveRequest::query()
            ->where('staff_id', $staff->id)
            ->where('overall_status', 'approved')
            ->where('is_cancelled', false)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();
    }

  /**
   * Weekly or monthly attendance summary for the employee mobile report.
   *
   * @return array<string, mixed>
   */
  public function portalPeriodReport(Staff $staff, string $period, ?Carbon $anchor = null): array
  {
      $tz = 'Africa/Nairobi';
      $anchor = ($anchor ?? now($tz))->timezone($tz)->startOfDay();

      if ($period === 'month') {
          $start = $anchor->copy()->startOfMonth();
          $end = $anchor->copy()->endOfMonth();
          $prevStart = $start->copy()->subMonth()->startOfMonth();
          $prevEnd = $start->copy()->subMonth()->endOfMonth();
      } else {
          $period = 'week';
          $start = $anchor->copy()->startOfWeek(Carbon::MONDAY);
          $end = $anchor->copy()->endOfWeek(Carbon::SUNDAY);
          $prevStart = $start->copy()->subWeek();
          $prevEnd = $end->copy()->subWeek();
      }

      $today = now($tz)->startOfDay();
      $dailyEnd = $end->greaterThan($today) ? $today : $end;

      return [
          'period' => $period,
          'on_time_by' => substr((string) config('hr-attendance.on_time_by', '08:30:00'), 0, 5),
          'range' => [
              'start' => $start->toDateString(),
              'end' => $end->toDateString(),
          ],
          'previous_range' => [
              'start' => $prevStart->toDateString(),
              'end' => $prevEnd->toDateString(),
          ],
          'current' => $this->summarizeAttendancePeriod($staff, $start, $end, $tz),
          'previous' => $this->summarizeAttendancePeriod($staff, $prevStart, $prevEnd, $tz),
          'daily' => $this->attendanceDailySeries($staff, $start, $dailyEnd, $tz),
      ];
  }

  /**
   * @return array<string, int|float>
   */
  protected function summarizeAttendancePeriod(
      Staff $staff,
      Carbon $start,
      Carbon $end,
      string $tz,
  ): array {
      $today = now($tz)->startOfDay();
      $effectiveEnd = $end->greaterThan($today) ? $today : $end;

      if ($effectiveEnd->lessThan($start)) {
          return $this->emptyAttendanceSummary();
      }

      $records = StaffAttendance::query()
          ->where('staff_id', $staff->id)
          ->whereDate('attendance_date', '>=', $start->toDateString())
          ->whereDate('attendance_date', '<=', $effectiveEnd->toDateString())
          ->get()
          ->keyBy(fn (StaffAttendance $row) => $row->attendance_date->toDateString());

      $onTimeBy = (string) config('hr-attendance.on_time_by', '08:30:00');

      $summary = $this->emptyAttendanceSummary();

      for ($day = $start->copy(); $day->lte($effectiveEnd); $day->addDay()) {
          $date = $day->toDateString();

          if ($day->isWeekend() || $this->isPublicHoliday($date)) {
              continue;
          }

          $summary['working_days']++;

          if ($this->isOnApprovedLeave($staff, $date)) {
              $summary['leave']++;

              continue;
          }

          /** @var StaffAttendance|null $record */
          $record = $records->get($date);

          if ($record && $record->is_leave_day) {
              $summary['leave']++;

              continue;
          }

          if (! $record || ! $record->clock_in_time) {
              $summary['absent']++;

              continue;
          }

          $summary['present']++;

          $clockIn = Carbon::parse($date.' '.$record->clock_in_time, $tz);
          $deadline = Carbon::parse($date.' '.$onTimeBy, $tz);
          if ($clockIn->greaterThan($deadline)) {
              $summary['late']++;
          } else {
              $summary['on_time']++;
          }

          if (! $record->clock_out_time) {
              $summary['missing_clock_out']++;
          }

          if ($record->hr_review_status === StaffAttendance::HR_STATUS_PENDING) {
              $summary['pending_review']++;
          } elseif ($record->hr_review_status === StaffAttendance::HR_STATUS_REJECTED) {
              $summary['rejected']++;
          }
      }

      return $summary;
  }

  /**
   * @return array<string, int>
   */
  protected function emptyAttendanceSummary(): array
  {
      return [
          'working_days' => 0,
          'present' => 0,
          'on_time' => 0,
          'late' => 0,
          'absent' => 0,
          'leave' => 0,
          'missing_clock_out' => 0,
          'pending_review' => 0,
          'rejected' => 0,
      ];
  }

  /**
   * @return list<array<string, mixed>>
   */
  protected function attendanceDailySeries(
      Staff $staff,
      Carbon $start,
      Carbon $end,
      string $tz,
  ): array {
      if ($end->lessThan($start)) {
          return [];
      }

      $records = StaffAttendance::query()
          ->where('staff_id', $staff->id)
          ->whereDate('attendance_date', '>=', $start->toDateString())
          ->whereDate('attendance_date', '<=', $end->toDateString())
          ->get()
          ->keyBy(fn (StaffAttendance $row) => $row->attendance_date->toDateString());

      $onTimeBy = (string) config('hr-attendance.on_time_by', '08:30:00');
      $series = [];

      for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
          $date = $day->toDateString();
          $label = substr($day->format('D'), 0, 1);

          if ($day->isWeekend()) {
              $series[] = [
                  'date' => $date,
                  'label' => $label,
                  'hours' => 0.0,
                  'status' => 'weekend',
              ];

              continue;
          }

          if ($this->isPublicHoliday($date)) {
              $series[] = [
                  'date' => $date,
                  'label' => $label,
                  'hours' => 0.0,
                  'status' => 'holiday',
              ];

              continue;
          }

          if ($this->isOnApprovedLeave($staff, $date)) {
              $series[] = [
                  'date' => $date,
                  'label' => $label,
                  'hours' => 0.0,
                  'status' => 'leave',
              ];

              continue;
          }

          /** @var StaffAttendance|null $record */
          $record = $records->get($date);

          if (! $record || ! $record->clock_in_time) {
              $series[] = [
                  'date' => $date,
                  'label' => $label,
                  'hours' => 0.0,
                  'status' => 'absent',
              ];

              continue;
          }

          $hours = $record->work_hours !== null
              ? (float) $record->work_hours
              : null;

          if ($hours === null && $record->clock_out_time) {
              $clockIn = Carbon::parse($date.' '.$record->clock_in_time, $tz);
              $clockOut = Carbon::parse($date.' '.$record->clock_out_time, $tz);
              $hours = round($clockIn->floatDiffInHours($clockOut), 2);
          }

          $clockIn = Carbon::parse($date.' '.$record->clock_in_time, $tz);
          $deadline = Carbon::parse($date.' '.$onTimeBy, $tz);
          $status = $record->clock_out_time
              ? ($clockIn->greaterThan($deadline) ? 'late' : 'on_time')
              : 'open';

          $series[] = [
              'date' => $date,
              'label' => $label,
              'hours' => $hours ?? 0.0,
              'status' => $status,
          ];
      }

      return $series;
  }
}
