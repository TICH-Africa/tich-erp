<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffContract;
use App\Models\StaffWeeklyTimeLog;
use App\Models\StaffWeeklyTimeLogDay;
use App\Models\User;
use App\Support\SchemaProbe;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WeeklyTimeLogService
{
    /** Every logged day loses one hour of the clock span to lunch. */
    public const LUNCH_BREAK_HOURS = 1.0;

    /** One worked hour counts as two unit hours. */
    public const UNIT_TIME_MULTIPLIER = 2.0;

    /** Portal lock and reminders use the 20th of each month as the cycle boundary. */
    public const PORTAL_COMPLIANCE_CUTOFF_DAY = 20;

    /** @var array<int, Collection<int, Department>> */
    private array $departmentsForStaffCache = [];

    public function __construct(
        protected PlatformNotificationService $notifications,
        protected StaffPortalService $staffPortal,
    ) {}

    /**
     * Week buckets for a calendar month (Mon–Sun).
     * Week 1 = first weekday of the month through that week's Sunday.
     * Later weeks = Mon–Sun until the month ends (last week may end mid-week).
     *
     * The week a sheet covers has not moved: the same week numbers still open
     * on the same days, they now simply run through to Sunday.
     *
     * @return list<array{week_number: int, week_ref: string, period_start: string, period_end: string, label: string, days: list<array{date: string, day_label: string, in_month: bool}>}>
     */
    public function weeksForMonth(int $year, int $month): array
    {
        $first = Carbon::create($year, $month, 1)->startOfDay();
        $last = $first->copy()->endOfMonth()->startOfDay();
        $weeks = [];
        $weekNumber = 1;

        $cursor = $first->copy();
        if ($cursor->isWeekend()) {
            $cursor = $cursor->next(Carbon::MONDAY);
        }

        while ($cursor->lte($last)) {
            $weekStart = $cursor->copy();

            // Every week closes on its Sunday.
            $weekEnd = $weekStart->copy()->next(Carbon::SUNDAY);
            $periodEnd = $weekEnd->lte($last) ? $weekEnd->copy() : $last->copy();

            if ($periodEnd->lt($weekStart)) {
                break;
            }

            $weeks[] = $this->buildWeekBucket($year, $month, $weekNumber, $weekStart, $periodEnd);
            $weekNumber++;

            $cursor = $weekEnd->copy()->addDay();
        }

        return $weeks;
    }

    /**
     * @return array{week_number: int, week_ref: string, period_start: string, period_end: string, label: string, days: list<array{date: string, day_label: string, in_month: bool}>}
     */
    private function buildWeekBucket(int $year, int $month, int $weekNumber, Carbon $periodStart, Carbon $periodEnd): array
    {
        // The display grid runs the whole Monday–Sunday block, so a sheet always
        // shows seven days; the ones outside the month stay greyed out.
        $gridStart = $periodStart->copy();
        if ($gridStart->dayOfWeek !== Carbon::MONDAY) {
            $gridStart = $gridStart->copy()->previous(Carbon::MONDAY);
        }

        $gridEnd = $gridStart->copy()->addDays(6);

        $days = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $inMonth = ((int) $cursor->month === $month && (int) $cursor->year === $year)
                && $cursor->gte($periodStart) && $cursor->lte($periodEnd);
            $days[] = [
                'date' => $cursor->toDateString(),
                'day_label' => self::dayLabelFor($cursor),
                'in_month' => $inMonth,
            ];
            $cursor->addDay();
        }

        $ref = sprintf('%04d-%02d-W%d', $year, $month, $weekNumber);

        return [
            'week_number' => $weekNumber,
            'week_ref' => $ref,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'label' => 'Week '.$weekNumber.' ('.$periodStart->format('D d M').' – '.$periodEnd->format('D d M').')',
            'days' => $days,
        ];
    }

    /** The three letter day label a row carries: MON, TUE, … SAT, SUN. */
    public static function dayLabelFor(Carbon $date): string
    {
        return match ((int) $date->dayOfWeek) {
            Carbon::MONDAY => 'MON',
            Carbon::TUESDAY => 'TUE',
            Carbon::WEDNESDAY => 'WED',
            Carbon::THURSDAY => 'THUR',
            Carbon::FRIDAY => 'FRI',
            Carbon::SATURDAY => 'SAT',
            Carbon::SUNDAY => 'SUN',
            default => 'DAY',
        };
    }

    public function currentWeekMeta(?Carbon $today = null): array
    {
        $today ??= now();
        $weeks = $this->weeksForMonth((int) $today->year, (int) $today->month);
        foreach ($weeks as $week) {
            if ($today->toDateString() >= $week['period_start'] && $today->toDateString() <= $week['period_end']) {
                return [
                    'year' => (int) $today->year,
                    'month' => (int) $today->month,
                    'week' => $week,
                ];
            }
        }

        return [
            'year' => (int) $today->year,
            'month' => (int) $today->month,
            'week' => $weeks[0] ?? null,
        ];
    }

    /**
     * Departments this staff may log against (home dept + role depts + contract depts).
     *
     * @return Collection<int, Department>
     */
    public function departmentsForStaff(Staff $staff): Collection
    {
        $staffId = (int) $staff->id;
        if (isset($this->departmentsForStaffCache[$staffId])) {
            return $this->departmentsForStaffCache[$staffId];
        }

        $ids = collect([(int) $staff->department_id])->filter();

        if ($staff->user_id && SchemaProbe::hasTable('user_roles') && SchemaProbe::hasColumn('user_roles', 'department_id')) {
            $ids = $ids->merge(
                DB::table('user_roles')
                    ->where('user_id', $staff->user_id)
                    ->whereNotNull('department_id')
                    ->pluck('department_id')
            );
        }

        if (SchemaProbe::hasTable('staff_contracts')) {
            $ids = $ids->merge(
                StaffContract::query()
                    ->where('staff_id', $staff->id)
                    ->whereNotNull('department_id')
                    ->pluck('department_id')
            );
        }

        $ids = $ids->map(fn ($id) => (int) $id)->unique()->filter()->values();

        if ($ids->isEmpty()) {
            return $this->departmentsForStaffCache[$staffId] = collect();
        }

        return $this->departmentsForStaffCache[$staffId] = Department::query()
            ->whereIn('id', $ids->all())
            ->where('is_active', true)
            ->orderBy('dept_name')
            ->get(['id', 'dept_code', 'dept_name']);
    }

    public function canSelfEndorse(Staff $staff): bool
    {
        if (! $staff->line_manager_id) {
            return true;
        }

        $deptId = $staff->department_id;
        if (! $deptId) {
            return true;
        }

        $others = Staff::query()
            ->where('department_id', $deptId)
            ->where('id', '!=', $staff->id)
            ->where(function ($q) {
                $q->whereNull('employment_status')
                    ->orWhereNotIn('employment_status', ['terminated', 'resigned', 'deceased']);
            })
            ->count();

        // Alone in department, or no one else reports under a different manager chain — allow self.
        if ($others === 0) {
            return true;
        }

        // Highest ranking heuristic: nobody in the dept lists this person as subordinate? 
        // If this staff has subordinates in the dept and no line manager in same dept, treat as HOD.
        $hasSubordinates = Staff::query()
            ->where('line_manager_id', $staff->id)
            ->where('department_id', $deptId)
            ->exists();

        $managerInSameDept = $staff->line_manager_id
            ? Staff::query()->where('id', $staff->line_manager_id)->where('department_id', $deptId)->exists()
            : false;

        return $hasSubordinates && ! $managerInSameDept;
    }

    public function findOrCreateDraft(Staff $staff, int $year, int $month, int $weekNumber): StaffWeeklyTimeLog
    {
        $weeks = $this->weeksForMonth($year, $month);
        $meta = collect($weeks)->firstWhere('week_number', $weekNumber);
        if (! $meta) {
            throw new \RuntimeException('That week does not exist for the selected month.');
        }

        $existing = StaffWeeklyTimeLog::query()
            ->where('staff_id', $staff->id)
            ->where('log_year', $year)
            ->where('log_month', $month)
            ->where('week_number', $weekNumber)
            ->first();

        if ($existing) {
            return $this->syncWeekDays($existing->load('days'));
        }

        return DB::transaction(function () use ($staff, $year, $month, $weekNumber, $meta) {
            $log = StaffWeeklyTimeLog::query()->create([
                'log_code' => $this->nextCode(),
                'staff_id' => $staff->id,
                'log_year' => $year,
                'log_month' => $month,
                'week_number' => $weekNumber,
                'week_ref' => $meta['week_ref'],
                'period_start' => $meta['period_start'],
                'period_end' => $meta['period_end'],
                'status' => StaffWeeklyTimeLog::STATUS_DRAFT,
            ]);

            $this->seedDaysFromAttendance($log, $staff, $meta['days']);

            return $log->fresh('days');
        });
    }

    /**
     * @param  list<array{date: string, day_label: string, in_month: bool}>  $dayMeta
     */
    public function seedDaysFromAttendance(StaffWeeklyTimeLog $log, Staff $staff, array $dayMeta): void
    {
        $dates = collect($dayMeta)->pluck('date');
        $attendance = StaffAttendance::query()
            ->where('staff_id', $staff->id)
            ->whereIn('attendance_date', $dates->all())
            ->get()
            ->keyBy(fn (StaffAttendance $row) => $row->attendance_date->toDateString());

        $initials = $this->initialsFor($staff);
        $defaultDept = $staff->department_id ? [(int) $staff->department_id] : [];

        foreach (array_values($dayMeta) as $i => $day) {
            $att = $attendance->get($day['date']);
            $timeIn = null;
            $timeOut = null;
            $hours = null;

            if ($day['in_month'] && $att) {
                $timeIn = $this->clockTime($att->clock_in_time);
                $timeOut = $this->clockTime($att->clock_out_time);
                $hours = $this->hoursBetween($timeIn, $timeOut);
            }

            StaffWeeklyTimeLogDay::query()->create([
                'weekly_time_log_id' => $log->id,
                'work_date' => $day['date'],
                'day_label' => $day['day_label'],
                'in_month' => $day['in_month'],
                'time_in' => $day['in_month'] ? $timeIn : null,
                'time_out' => $day['in_month'] ? $timeOut : null,
                'tasks_accomplished' => null,
                'initials' => $day['in_month'] ? $initials : null,
                'department_ids' => $day['in_month'] ? $defaultDept : [],
                'approval_sign' => null,
                'total_hours' => $day['in_month'] ? $hours : null,
                'total_units' => $day['in_month'] ? $this->unitsFor($hours) : null,
                'display_order' => $i,
            ]);
        }

        $this->recomputeTotals($log);
    }

    /**
     * The clocked times behind a log's days, keyed by work date.
     *
     * A day the staff member actually clocked in for is the clock's record, not
     * a form to fill in, so every screen and every save reads this to decide
     * which times are theirs to type and which are already settled.
     *
     * @return Collection<string, StaffAttendance>
     */
    public function clockTimesFor(StaffWeeklyTimeLog $log): Collection
    {
        $dates = $log->days
            ->filter(fn (StaffWeeklyTimeLogDay $day) => $day->in_month && $day->work_date)
            ->map(fn (StaffWeeklyTimeLogDay $day) => $day->work_date->toDateString())
            ->unique()
            ->values()
            ->all();

        if ($dates === []) {
            return collect();
        }

        return StaffAttendance::query()
            ->where('staff_id', $log->staff_id)
            ->whereIn('attendance_date', $dates)
            ->whereNotNull('clock_in_time')
            ->get()
            ->keyBy(fn (StaffAttendance $row) => $row->attendance_date->toDateString());
    }

    /** The clock's time for a logged day in H:i, or null when that half was never clocked. */
    public function clockTime(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Clocked times per date, for a screen that must show a clocked day as
     * settled rather than as a pair of inputs.
     *
     * @return array<string, array{in: string|null, out: string|null}>
     */
    public function clockCellsFor(StaffWeeklyTimeLog $log): array
    {
        $cells = [];
        foreach ($this->clockTimesFor($log) as $date => $record) {
            $cells[(string) $date] = [
                'in' => $this->clockTime($record->clock_in_time),
                'out' => $this->clockTime($record->clock_out_time),
            ];
        }

        return $cells;
    }

    /**
     * A finished clock in/out writes its times into the week's open log straight
     * away. The log is seeded once, when it is first opened, so a staff member
     * who fills the log before clocking out would otherwise keep the times they
     * typed (or the blanks) for a day the clock already knows about.
     */
    public function syncClockedDay(Staff $staff, StaffAttendance $record): void
    {
        $date = $record->attendance_date?->toDateString();
        $clockIn = $this->clockTime($record->clock_in_time);

        if (! $date || ! $clockIn) {
            return;
        }

        $day = StaffWeeklyTimeLogDay::query()
            ->where('in_month', true)
            ->where('work_date', $date)
            ->whereHas(
                'weeklyTimeLog',
                fn ($query) => $query
                    ->where('staff_id', $staff->id)
                    ->whereIn('status', [
                        StaffWeeklyTimeLog::STATUS_DRAFT,
                        StaffWeeklyTimeLog::STATUS_RETURNED,
                    ])
                    ->whereNull('manager_signed_at')
            )
            ->first();

        if (! $day) {
            return;
        }

        $timeOut = $this->clockTime($record->clock_out_time);
        $hours = $this->hoursBetween($clockIn, $timeOut);

        $day->update([
            'time_in' => $clockIn,
            'time_out' => $timeOut,
            'total_hours' => $hours,
            'total_units' => $this->unitsFor($hours),
        ]);

        $this->recomputeTotals($day->weeklyTimeLog);
    }

    /**
     * A day's worked hours: time in to time out, less the one-hour lunch break.
     */
    public function hoursBetween(?string $timeIn, ?string $timeOut): ?float
    {
        if (! $timeIn || ! $timeOut) {
            return null;
        }
        try {
            $in = Carbon::createFromFormat('H:i', substr($timeIn, 0, 5));
            $out = Carbon::createFromFormat('H:i', substr($timeOut, 0, 5));
            if ($out->lt($in)) {
                $out->addDay();
            }

            $hours = round($in->diffInMinutes($out) / 60 - self::LUNCH_BREAK_HOURS, 2);

            return $hours > 0 ? $hours : 0.0;
        } catch (\Throwable) {
            return null;
        }
    }

    public function unitsFor(?float $hours): ?float
    {
        return $hours === null ? null : round($hours * self::UNIT_TIME_MULTIPLIER, 2);
    }

    public function initialsFor(Staff $staff): string
    {
        $parts = array_filter([$staff->first_name, $staff->middle_name, $staff->surname]);
        $initials = '';
        foreach ($parts as $part) {
            $initials .= Str::upper(Str::substr(trim((string) $part), 0, 1));
        }

        return $initials !== '' ? $initials : 'XX';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(StaffWeeklyTimeLog $log, Staff $staff, array $payload): StaffWeeklyTimeLog
    {
        if (! $log->isEditableByEmployee()) {
            throw new \RuntimeException('This time sheet is closed - the whole week has been submitted.');
        }

        return DB::transaction(function () use ($log, $staff, $payload) {
            $daysInput = is_array($payload['days'] ?? null) ? $payload['days'] : [];
            $allowedDeptIds = $this->departmentsForStaff($staff)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $clocks = $this->clockTimesFor($log);

            foreach ($log->days as $day) {
                $key = $day->work_date->toDateString();
                $row = $daysInput[$key] ?? $daysInput[(string) $day->id] ?? null;
                if (! is_array($row) || ! $day->in_month) {
                    continue;
                }

                $clock = $clocks->get($key);
                $clockIn = $clock ? $this->clockTime($clock->clock_in_time) : null;
                $clockOut = $clock ? $this->clockTime($clock->clock_out_time) : null;

                // The clock answers for any day it covers. A missed clock-out is
                // the one gap the employee may still fill in by hand.
                $timeIn = $clockIn ?? $this->normalizeTime($row['time_in'] ?? null);
                $timeOut = $clockOut ?? $this->normalizeTime($row['time_out'] ?? null);
                $hours = $this->hoursBetween($timeIn, $timeOut);

                $deptIds = collect(is_array($row['department_ids'] ?? null) ? $row['department_ids'] : [])
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => in_array($id, $allowedDeptIds, true))
                    ->unique()
                    ->values()
                    ->all();

                // A day left without a pick belongs to the department it was opened
                // for, so the sheet never prints an empty DEPT cell.
                if ($deptIds === [] && $staff->department_id) {
                    $deptIds = [(int) $staff->department_id];
                }

                $day->update([
                    'time_in' => $timeIn,
                    'time_out' => $timeOut,
                    'tasks_accomplished' => trim((string) ($row['tasks_accomplished'] ?? '')) ?: null,
                    'initials' => trim((string) ($row['initials'] ?? '')) ?: $this->initialsFor($staff),
                    'department_ids' => $deptIds,
                    'total_hours' => $hours,
                    'total_units' => $this->unitsFor($hours),
                ]);
            }

            if ($log->status === StaffWeeklyTimeLog::STATUS_RETURNED) {
                $log->update([
                    'status' => StaffWeeklyTimeLog::STATUS_DRAFT,
                    'hr_notes' => null,
                    'hr_reviewed_at' => null,
                    'hr_reviewed_by_staff_id' => null,
                ]);
            }

            $this->recomputeTotals($log);

            return $log->fresh(['days', 'staff']);
        });
    }

    public function submit(StaffWeeklyTimeLog $log, Staff $staff, bool $selfEndorse = false): StaffWeeklyTimeLog
    {
        if (! $log->isEditableByEmployee()) {
            throw new \RuntimeException('This time sheet is closed - the whole week has been submitted.');
        }
        if (! in_array($log->status, [
            StaffWeeklyTimeLog::STATUS_DRAFT,
            StaffWeeklyTimeLog::STATUS_RETURNED,
            StaffWeeklyTimeLog::STATUS_PENDING_HR,
        ], true)) {
            throw new \RuntimeException('This time sheet cannot be submitted.');
        }

        $signedName = trim($staff->fullName());

        return DB::transaction(function () use ($log, $staff, $signedName) {
            $attrs = [
                'status' => StaffWeeklyTimeLog::STATUS_PENDING_HR,
                'employee_signed_name' => $signedName,
                'employee_signed_at' => now(),
                'hr_notes' => null,
                'hr_reviewed_at' => null,
                'hr_reviewed_by_staff_id' => null,
            ];

            // Alone / highest-ranking in dept may digi-sign as HOD on submit.
            if ($this->canSelfEndorse($staff)) {
                $attrs = array_merge($attrs, [
                    'manager_staff_id' => $staff->id,
                    'manager_signed_name' => $signedName,
                    'manager_signature' => $signedName,
                    'manager_signed_at' => now(),
                    'manager_self_endorsed' => true,
                ]);
                $this->stampDayApprovals($log, $this->initialsFor($staff));
            }

            $log->update($attrs);
            $fresh = $log->fresh(['days', 'staff.department', 'manager']);
            $this->notifyHr($fresh);
            $this->notifyManagerIfNeeded($fresh);

            try {
                app(HrSidebarNotificationService::class)->broadcastCounts();
            } catch (\Throwable) {
            }

            return $fresh;
        });
    }

    public function managerEndorse(StaffWeeklyTimeLog $log, Staff $manager, string $signature): StaffWeeklyTimeLog
    {
        if ($log->status !== StaffWeeklyTimeLog::STATUS_PENDING_HR) {
            throw new \RuntimeException('Only logs submitted to HR can be endorsed by the line manager.');
        }
        if ($log->manager_signed_at) {
            throw new \RuntimeException('This log is already endorsed.');
        }

        $owner = $log->staff;
        $allowed = (int) $owner->line_manager_id === (int) $manager->id
            || $this->canSelfEndorse($owner) && (int) $owner->id === (int) $manager->id;

        if (! $allowed) {
            throw new \RuntimeException('You are not the line manager for this staff member.');
        }

        return DB::transaction(function () use ($log, $manager, $signature) {
            $name = trim($signature) !== '' ? trim($signature) : $manager->fullName();
            $log->update([
                'status' => StaffWeeklyTimeLog::STATUS_PENDING_HR,
                'manager_staff_id' => $manager->id,
                'manager_signed_name' => $manager->fullName(),
                'manager_signature' => $name,
                'manager_signed_at' => now(),
                'manager_self_endorsed' => (int) $manager->id === (int) $log->staff_id,
            ]);
            $this->stampDayApprovals($log, $this->initialsFor($manager));

            return $log->fresh(['days', 'staff', 'manager']);
        });
    }

    public function hrApprove(StaffWeeklyTimeLog $log, Staff $hr, ?string $notes = null): StaffWeeklyTimeLog
    {
        if ($log->status !== StaffWeeklyTimeLog::STATUS_PENDING_HR) {
            throw new \RuntimeException('Only logs pending HR review can be approved.');
        }

        $log->update([
            'status' => StaffWeeklyTimeLog::STATUS_APPROVED,
            'hr_reviewed_by_staff_id' => $hr->id,
            'hr_reviewed_at' => now(),
            'hr_notes' => $notes,
        ]);

        $this->broadcastHr();

        return $log->fresh(['days', 'staff', 'manager', 'hrReviewer']);
    }

    public function hrReject(StaffWeeklyTimeLog $log, Staff $hr, string $notes): StaffWeeklyTimeLog
    {
        if ($log->status !== StaffWeeklyTimeLog::STATUS_PENDING_HR) {
            throw new \RuntimeException('Only logs pending HR review can be rejected.');
        }

        $log->update([
            'status' => StaffWeeklyTimeLog::STATUS_REJECTED,
            'hr_reviewed_by_staff_id' => $hr->id,
            'hr_reviewed_at' => now(),
            'hr_notes' => $notes,
        ]);

        $this->broadcastHr();

        return $log->fresh(['days', 'staff', 'manager', 'hrReviewer']);
    }

    public function hrReturn(StaffWeeklyTimeLog $log, Staff $hr, string $notes): StaffWeeklyTimeLog
    {
        if ($log->status !== StaffWeeklyTimeLog::STATUS_PENDING_HR) {
            throw new \RuntimeException('Only logs pending HR review can be returned.');
        }

        $log->update([
            'status' => StaffWeeklyTimeLog::STATUS_RETURNED,
            'hr_reviewed_by_staff_id' => $hr->id,
            'hr_reviewed_at' => now(),
            'hr_notes' => $notes,
            'manager_staff_id' => null,
            'manager_signed_name' => null,
            'manager_signature' => null,
            'manager_signed_at' => null,
            'manager_self_endorsed' => false,
            'employee_signed_name' => null,
            'employee_signed_at' => null,
        ]);

        foreach ($log->days as $day) {
            $day->update(['approval_sign' => null]);
        }

        $this->broadcastHr();

        return $log->fresh(['days', 'staff']);
    }

    public function recordHrPreviewedTimeLog(Staff $hr, StaffWeeklyTimeLog $log): void
    {
        $key = $this->hrPreviewedTimeLogsSessionKey($hr->id);
        $viewed = session($key, []);

        if (! is_array($viewed)) {
            $viewed = [];
        }

        $viewed[(string) $log->id] = now()->toIso8601String();

        if (count($viewed) > 250) {
            arsort($viewed);
            $viewed = array_slice($viewed, 0, 250, true);
        }

        session([$key => $viewed]);
    }

    /**
     * @return list<int>
     */
    public function hrPreviewedTimeLogIds(Staff $hr): array
    {
        $viewed = session($this->hrPreviewedTimeLogsSessionKey($hr->id), []);

        if (! is_array($viewed) || $viewed === []) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_keys($viewed))));
    }

    /**
     * How many opened (previewed) sheets are still pending HR approval.
     */
    public function hrPreviewedPendingCount(Staff $hr): int
    {
        $ids = $this->hrPreviewedTimeLogIds($hr);

        if ($ids === []) {
            return 0;
        }

        return StaffWeeklyTimeLog::query()
            ->whereIn('id', $ids)
            ->where('status', StaffWeeklyTimeLog::STATUS_PENDING_HR)
            ->count();
    }

    /**
     * Approve every pending HR sheet this reviewer has opened since sign-in.
     *
     * @return array{approved: int, skipped: int, pending_previewed: int}
     */
    public function hrApprovePreviewedBulk(Staff $hr, ?string $notes = null): array
    {
        $ids = $this->hrPreviewedTimeLogIds($hr);

        if ($ids === []) {
            return ['approved' => 0, 'skipped' => 0, 'pending_previewed' => 0];
        }

        $logs = StaffWeeklyTimeLog::query()
            ->whereIn('id', $ids)
            ->where('status', StaffWeeklyTimeLog::STATUS_PENDING_HR)
            ->orderBy('id')
            ->get();

        $pendingPreviewed = $logs->count();
        $approved = 0;

        foreach ($logs as $log) {
            $this->hrApprove($log, $hr, $notes);
            $approved++;
        }

        return [
            'approved' => $approved,
            'skipped' => count($ids) - $pendingPreviewed,
            'pending_previewed' => $pendingPreviewed,
        ];
    }

    private function hrPreviewedTimeLogsSessionKey(int $hrStaffId): string
    {
        return 'hr.time_logs.previewed.'.$hrStaffId;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function hrIndex(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $q = StaffWeeklyTimeLog::query()
            ->with(['staff.department', 'manager'])
            ->whereIn('status', [
                StaffWeeklyTimeLog::STATUS_PENDING_HR,
                StaffWeeklyTimeLog::STATUS_APPROVED,
                StaffWeeklyTimeLog::STATUS_REJECTED,
                StaffWeeklyTimeLog::STATUS_RETURNED,
            ])
            ->latest('employee_signed_at');

        $status = (string) ($filters['status'] ?? 'pending_hr');
        if ($status !== 'all' && $status !== '') {
            $q->where('status', $status);
        }

        if (! empty($filters['month'])) {
            $q->where('log_month', (int) $filters['month']);
        }
        if (! empty($filters['year'])) {
            $q->where('log_year', (int) $filters['year']);
        }
        if (! empty($filters['week_number'])) {
            $q->where('week_number', (int) $filters['week_number']);
        }
        if (! empty($filters['submitted_from'])) {
            $q->whereDate('employee_signed_at', '>=', $filters['submitted_from']);
        }
        if (! empty($filters['submitted_to'])) {
            $q->whereDate('employee_signed_at', '<=', $filters['submitted_to']);
        }
        if (! empty($filters['search'])) {
            $search = '%'.trim((string) $filters['search']).'%';
            $q->where(function ($inner) use ($search) {
                $inner->where('log_code', 'like', $search)
                    ->orWhere('week_ref', 'like', $search)
                    ->orWhereHas('staff', function ($s) use ($search) {
                        $s->where('first_name', 'like', $search)
                            ->orWhere('surname', 'like', $search)
                            ->orWhere('employee_number', 'like', $search)
                            ->orWhere('organisation_email', 'like', $search);
                    });
            });
        }

        return $q->paginate($perPage)->withQueryString();
    }

    public function pendingHrCount(): int
    {
        if (! SchemaProbe::hasTable('staff_weekly_time_logs')) {
            return 0;
        }

        return StaffWeeklyTimeLog::query()
            ->where('status', StaffWeeklyTimeLog::STATUS_PENDING_HR)
            ->count();
    }

    /**
     * Per-employee week submission matrix for a calendar month.
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     weeks: list<array{week_number: int, week_ref: string, period_start: string, period_end: string, label: string}>,
     *     rows: list<array{staff: Staff, weeks: array<int, array{submitted: bool, status: ?string, log: ?StaffWeeklyTimeLog}>, submitted_count: int}>
     * }
     */
    public function hrMonthlySubmissions(int $year, int $month, ?string $search = null): array
    {
        $weeks = array_map(static function (array $week) {
            return [
                'week_number' => $week['week_number'],
                'week_ref' => $week['week_ref'],
                'period_start' => $week['period_start'],
                'period_end' => $week['period_end'],
                'label' => $week['label'],
            ];
        }, $this->weeksForMonth($year, $month));

        $staffQuery = Staff::query()
            ->excludePlatformOperators()
            ->whereIn('employment_status', ['active', 'on_leave', 'onboarding'])
            ->orderBy('surname')
            ->orderBy('first_name');

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $staffQuery->where(function ($q) use ($term) {
                $q->where('first_name', 'like', $term)
                    ->orWhere('surname', 'like', $term)
                    ->orWhere('employee_number', 'like', $term)
                    ->orWhere('organisation_email', 'like', $term);
            });
        }

        $staff = $staffQuery->get([
            'id',
            'employee_number',
            'first_name',
            'surname',
            'job_title',
            'department_id',
            'employment_status',
        ]);

        $logsByStaff = StaffWeeklyTimeLog::query()
            ->where('log_year', $year)
            ->where('log_month', $month)
            ->whereIn('staff_id', $staff->pluck('id'))
            ->get()
            ->groupBy('staff_id');

        $rows = [];
        foreach ($staff as $member) {
            $memberLogs = $logsByStaff->get($member->id, collect());
            $weekCells = [];
            $submittedCount = 0;

            foreach ($weeks as $week) {
                $weekNumber = (int) $week['week_number'];
                $log = $memberLogs->firstWhere('week_number', $weekNumber);
                $submitted = $log !== null
                    && (
                        $log->employee_signed_at !== null
                        || in_array($log->status, [
                            StaffWeeklyTimeLog::STATUS_PENDING_HR,
                            StaffWeeklyTimeLog::STATUS_APPROVED,
                            StaffWeeklyTimeLog::STATUS_REJECTED,
                            StaffWeeklyTimeLog::STATUS_RETURNED,
                        ], true)
                    );

                if ($submitted) {
                    $submittedCount++;
                }

                $weekCells[$weekNumber] = [
                    'submitted' => $submitted,
                    'status' => $log?->status,
                    'log' => $log,
                ];
            }

            $rows[] = [
                'staff' => $member,
                'weeks' => $weekCells,
                'submitted_count' => $submittedCount,
            ];
        }

        return [
            'year' => $year,
            'month' => $month,
            'weeks' => $weeks,
            'rows' => $rows,
        ];
    }

    public function logsForStaff(Staff $staff, int $perPage = 20): LengthAwarePaginator
    {
        return StaffWeeklyTimeLog::query()
            ->with('days')
            ->where('staff_id', $staff->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Active enforcement window: 20th of the previous calendar month through the 20th of the current
     * month while today is on or before this month's 20th; otherwise 20th of this month through 20th of next month.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function portalComplianceWindow(?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $thisMonthCutoff = $today->copy()->startOfMonth()->day(self::PORTAL_COMPLIANCE_CUTOFF_DAY)->startOfDay();

        if ($today->gt($thisMonthCutoff)) {
            $windowStart = $thisMonthCutoff->copy();
            $windowEnd = $thisMonthCutoff->copy()->addMonth()->startOfDay();
        } else {
            $windowStart = $thisMonthCutoff->copy()->subMonth()->startOfDay();
            $windowEnd = $thisMonthCutoff->copy();
        }

        return [$windowStart, $windowEnd];
    }

    public function isPortalComplianceEnforcementWindow(?Carbon $today = null): bool
    {
        $today = ($today ?? now())->copy()->startOfDay();
        [$windowStart, $windowEnd] = $this->portalComplianceWindow($today);

        return $today->gte($windowStart) && $today->lte($windowEnd);
    }

    /** @deprecated Use {@see isPortalComplianceEnforcementWindow()} */
    public function isMonthEndReminderWindow(?Carbon $today = null): bool
    {
        return $this->isPortalComplianceEnforcementWindow($today);
    }

    public function monthlyComplianceCutoffDate(int $year, int $month): Carbon
    {
        return Carbon::create($year, $month, self::PORTAL_COMPLIANCE_CUTOFF_DAY)->startOfDay();
    }

    /** Week bucket in a calendar month that contains the compliance cutoff (day 20). */
    public function cutoffWeekNumberForMonth(int $year, int $month): ?int
    {
        $cutoff = $this->monthlyComplianceCutoffDate($year, $month);
        foreach ($this->weeksForMonth($year, $month) as $week) {
            $start = Carbon::parse($week['period_start'])->startOfDay();
            $end = Carbon::parse($week['period_end'])->startOfDay();
            if ($cutoff->gte($start) && $cutoff->lte($end)) {
                return (int) $week['week_number'];
            }
        }

        $lastOnOrBefore = null;
        foreach ($this->weeksForMonth($year, $month) as $week) {
            if (Carbon::parse($week['period_start'])->startOfDay()->lte($cutoff)) {
                $lastOnOrBefore = (int) $week['week_number'];
            }
        }

        return $lastOnOrBefore;
    }

    /**
     * When set, the employee may only use weekly time sheet screens until open weeks are submitted.
     *
     * @return array{month_label: string, year: int, month: int, window_start: string, window_end: string, incomplete_weeks: list<array{week_number: int, week_ref: string, label: string}>}|null
     */
    public function portalComplianceHold(Staff $staff, ?Carbon $today = null): ?array
    {
        if (! SchemaProbe::hasTable('staff_weekly_time_logs') || ! $this->staffIsEligibleForTimeLogReminders($staff)) {
            return null;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $incomplete = $this->incompleteWeeksForPortalCompliance($staff, $today);
        if ($incomplete === []) {
            return null;
        }

        $windowEnd = $this->latestElapsedComplianceCutoff($today);
        $windowStart = $windowEnd->copy()->subMonth()->startOfDay();
        $accountYear = (int) $windowEnd->year;
        $accountMonth = (int) $windowEnd->month;
        $monthLabel = Carbon::create($accountYear, $accountMonth, 1)->format('F Y');

        return [
            'month_label' => $monthLabel,
            'year' => $accountYear,
            'month' => $accountMonth,
            'window_start' => $windowStart->toDateString(),
            'window_end' => $windowEnd->toDateString(),
            'incomplete_weeks' => array_map(
                static fn (array $week): array => [
                    'week_number' => $week['week_number'],
                    'week_ref' => $week['week_ref'],
                    'label' => $week['label'],
                ],
                $incomplete
            ),
        ];
    }

    /**
     * Open weeks that block portal access (through each month's day-20 week only; grace after that until next cycle).
     *
     * @return list<array{week_number: int, week_ref: string, label: string, year: int, month: int}>
     */
    public function incompleteWeeksForPortalCompliance(Staff $staff, ?Carbon $today = null): array
    {
        if (! SchemaProbe::hasTable('staff_weekly_time_logs')) {
            return [];
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $windowEnd = $this->latestElapsedComplianceCutoff($today);

        $monthsToCheck = [
            [(int) $windowEnd->year, (int) $windowEnd->month],
        ];

        $priorCutoff = $windowEnd->copy()->subMonth()->startOfDay();
        $priorYear = (int) $priorCutoff->year;
        $priorMonth = (int) $priorCutoff->month;
        $monthsToCheck[] = [$priorYear, $priorMonth];

        $merged = [];
        $seen = [];
        foreach ($monthsToCheck as [$year, $month]) {
            foreach ($this->incompleteWeeksForStaff($staff, $year, $month, $today, true) as $week) {
                $key = $week['week_ref'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $week['year'] = $year;
                $week['month'] = $month;
                $merged[] = $week;
            }
        }

        return $merged;
    }

    private function latestElapsedComplianceCutoff(Carbon $today): Carbon
    {
        $thisMonthCutoff = $this->monthlyComplianceCutoffDate((int) $today->year, (int) $today->month);

        return $today->lt($thisMonthCutoff)
            ? $thisMonthCutoff->subMonth()->startOfDay()
            : $thisMonthCutoff;
    }

    /**
     * Month week buckets with {@see incompleteWeeksForStaff()} flagged as {@code needs_attention}.
     *
     * @return list<array{week_number: int, week_ref: string, period_start: string, period_end: string, label: string, days: list<array{date: string, day_label: string, in_month: bool}>, needs_attention: bool}>
     */
    public function weeksForMonthForStaff(Staff $staff, int $year, int $month, ?Carbon $today = null): array
    {
        $portalIncomplete = array_values(array_filter(
            $this->incompleteWeeksForPortalCompliance($staff, $today),
            static fn (array $week): bool => (int) $week['year'] === $year && (int) $week['month'] === $month,
        ));
        $incompleteNumbers = array_flip(array_map(
            fn (array $week) => $week['week_number'],
            $portalIncomplete,
        ));

        return array_map(function (array $week) use ($incompleteNumbers) {
            $week['needs_attention'] = isset($incompleteNumbers[$week['week_number']]);

            return $week;
        }, $this->weeksForMonth($year, $month));
    }

    public function reminderSentForMonth(int $userId, string $entityId, string $title): bool
    {
        if (! SchemaProbe::hasTable('notifications')) {
            return false;
        }

        return DB::table('notifications')
            ->where('user_id', $userId)
            ->where('related_entity_type', 'weekly_time_log_reminder')
            ->where('related_entity_id', $entityId)
            ->where('title', $title)
            ->exists();
    }

    public function staffIsEligibleForTimeLogReminders(Staff $staff): bool
    {
        if (! $staff->user_id) {
            return false;
        }

        if (! in_array((string) $staff->employment_status, ['active', 'on_leave', 'onboarding'], true)) {
            return false;
        }

        return Staff::query()
            ->whereKey($staff->id)
            ->excludePlatformOperators()
            ->exists();
    }

    public function weekNeedsEmployeeAttention(?StaffWeeklyTimeLog $log): bool
    {
        if ($log === null) {
            return true;
        }

        if ($log->status === StaffWeeklyTimeLog::STATUS_RETURNED) {
            return true;
        }

        if ($log->employee_signed_at !== null) {
            return false;
        }

        if (in_array($log->status, [
            StaffWeeklyTimeLog::STATUS_PENDING_HR,
            StaffWeeklyTimeLog::STATUS_APPROVED,
        ], true)) {
            return false;
        }

        return $log->status === StaffWeeklyTimeLog::STATUS_DRAFT;
    }

    /**
     * @return list<array{week_number: int, week_ref: string, label: string}>
     */
    public function incompleteWeeksForStaff(
        Staff $staff,
        int $year,
        int $month,
        ?Carbon $today = null,
        bool $throughMonthlyCutoffOnly = false,
    ): array {
        if (! SchemaProbe::hasTable('staff_weekly_time_logs')) {
            return [];
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $weeks = $this->weeksForMonth($year, $month);
        $maxWeekNumber = $throughMonthlyCutoffOnly
            ? $this->cutoffWeekNumberForMonth($year, $month)
            : null;

        $logs = StaffWeeklyTimeLog::query()
            ->where('staff_id', $staff->id)
            ->where('log_year', $year)
            ->where('log_month', $month)
            ->get()
            ->keyBy('week_number');

        $incomplete = [];
        foreach ($weeks as $week) {
            $weekNumber = (int) $week['week_number'];
            if ($maxWeekNumber !== null && $weekNumber > $maxWeekNumber) {
                continue;
            }

            $periodStart = Carbon::parse($week['period_start'])->startOfDay();
            if ($periodStart->gt($today)) {
                continue;
            }

            $log = $logs->get($weekNumber);
            if ($this->weekNeedsEmployeeAttention($log)) {
                $incomplete[] = [
                    'week_number' => $weekNumber,
                    'week_ref' => $week['week_ref'],
                    'label' => $week['label'],
                ];
            }
        }

        return $incomplete;
    }

    /**
     * @return \Illuminate\Support\Collection<int, Staff>
     */
    public function staffEligibleForTimeLogReminders(): Collection
    {
        return Staff::query()
            ->excludePlatformOperators()
            ->whereIn('employment_status', ['active', 'on_leave', 'onboarding'])
            ->whereNotNull('user_id')
            ->with('user')
            ->orderBy('surname')
            ->orderBy('first_name')
            ->get();
    }

    public function viewerMayAccess(StaffWeeklyTimeLog $log, Staff $viewer, User $user): bool
    {
        if ((int) $log->staff_id === (int) $viewer->id) {
            return true;
        }
        if ((int) $log->staff?->line_manager_id === (int) $viewer->id) {
            return true;
        }
        if ((int) ($log->manager_staff_id ?? 0) === (int) $viewer->id) {
            return true;
        }
        if ($user->hasPermission('hr.read') || $user->hasAnyRole(['Super Admin', 'HR Manager', 'Assistant HR Manager'])) {
            return true;
        }

        return false;
    }

    private function stampDayApprovals(StaffWeeklyTimeLog $log, string $initials): void
    {
        $log->loadMissing('days');
        foreach ($log->days as $day) {
            if ($day->in_month && ($day->time_in || $day->tasks_accomplished)) {
                $day->update(['approval_sign' => $day->approval_sign ?: $initials]);
            }
        }
    }

    private function recomputeTotals(StaffWeeklyTimeLog $log): void
    {
        $log->load('days');
        $hours = 0.0;
        $units = 0.0;
        foreach ($log->days as $day) {
            if (! $day->in_month) {
                continue;
            }
            $hours += (float) ($day->total_hours ?? 0);
            $units += (float) ($day->total_units ?? 0);
        }
        $log->update([
            'total_hours' => round($hours, 2),
            'total_units' => round($units, 2),
        ]);
    }

    /**
     * Make sure a sheet carries every day of its Monday–Sunday week.
     *
     * Sheets opened before weekends were added only hold their Monday to Friday
     * rows, so the Saturday and Sunday rows are created here the first time the
     * sheet is opened again, and the week is stretched to close on its Sunday.
     */
    public function syncWeekDays(StaffWeeklyTimeLog $log): StaffWeeklyTimeLog
    {
        $log->loadMissing('days');

        $periodStart = $log->period_start?->copy()->startOfDay();
        $periodEnd = $log->period_end?->copy()->startOfDay();

        if (! $periodStart || ! $periodEnd) {
            return $log;
        }

        // The Monday–Sunday block the period sits in.
        $gridStart = $periodStart->copy();
        if ($gridStart->dayOfWeek !== Carbon::MONDAY) {
            $gridStart = $gridStart->copy()->previous(Carbon::MONDAY);
        }
        $gridEnd = $gridStart->copy()->addDays(6);

        $lastDay = Carbon::create((int) $log->log_year, (int) $log->log_month, 1)
            ->endOfMonth()
            ->startOfDay();
        $newPeriodEnd = $gridEnd->lte($lastDay) ? $gridEnd->copy() : $lastDay->copy();
        if ($newPeriodEnd->lt($periodEnd)) {
            $newPeriodEnd = $periodEnd->copy();
        }

        $existing = $log->days->keyBy(
            fn (StaffWeeklyTimeLogDay $day): string => $day->work_date?->toDateString() ?? ''
        );

        $added = false;
        $cursor = $gridStart->copy();
        $displayOrder = 0;

        while ($cursor->lte($gridEnd)) {
            $date = $cursor->toDateString();
            $inMonth = ((int) $cursor->month === (int) $log->log_month && (int) $cursor->year === (int) $log->log_year)
                && $cursor->gte($periodStart) && $cursor->lte($newPeriodEnd);

            $day = $existing->get($date);

            if (! $day) {
                StaffWeeklyTimeLogDay::query()->create([
                    'weekly_time_log_id' => $log->id,
                    'work_date' => $date,
                    'day_label' => self::dayLabelFor($cursor),
                    'in_month' => $inMonth,
                    'time_in' => null,
                    'time_out' => null,
                    'tasks_accomplished' => null,
                    'initials' => null,
                    'department_ids' => [],
                    'approval_sign' => null,
                    'total_hours' => null,
                    'total_units' => null,
                    'display_order' => $displayOrder,
                ]);
                $added = true;
            } elseif ((bool) $day->in_month !== $inMonth) {
                $day->update(['in_month' => $inMonth]);
            }

            $displayOrder++;
            $cursor->addDay();
        }

        if (! $added) {
            return $log;
        }

        if ($newPeriodEnd->ne($log->period_end)) {
            $log->update(['period_end' => $newPeriodEnd]);
        }

        $log->load('days');
        $this->recomputeTotals($log);

        return $log->fresh(['days', 'staff.department', 'manager', 'hrReviewer']) ?? $log;
    }

    private function normalizeTime(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d{1,2}:\d{2}/', $value, $m)) {
            return Carbon::createFromFormat('H:i', strlen($m[0]) === 4 ? '0'.$m[0] : substr($m[0], 0, 5))->format('H:i');
        }

        return null;
    }

    private function nextCode(): string
    {
        return 'WTL-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
    }

    private function notifyHr(StaffWeeklyTimeLog $log): void
    {
        try {
            $userIds = app(RBACService::class)->hrNotifierUserIds(includeExecutives: true);

            if ($userIds === []) {
                return;
            }

            $this->notifications->notifyUsers(
                $userIds,
                'Weekly time sheet submitted',
                ($log->staff?->fullName() ?? 'A staff member').' submitted '.$log->week_ref.' for HR review.',
                'staff_weekly_time_log',
                (string) $log->id,
                'normal',
                route('hr.time-logs.show', $log),
            );
        } catch (\Throwable) {
        }
    }

    private function notifyManagerIfNeeded(StaffWeeklyTimeLog $log): void
    {
        if ($log->manager_signed_at || ! $log->staff?->line_manager_id) {
            return;
        }
        try {
            $manager = Staff::query()->with('user')->find($log->staff->line_manager_id);
            $userId = $manager?->user_id;
            if (! $userId) {
                return;
            }
            $this->notifications->notifyUsers(
                [(int) $userId],
                'Time sheet awaiting your endorsement',
                ($log->staff->fullName()).' submitted '.$log->week_ref.'. Please open and digitally endorse it.',
                'staff_weekly_time_log',
                (string) $log->id,
                'high',
                route('employee.time-logs.show', $log),
            );
        } catch (\Throwable) {
        }
    }

    private function broadcastHr(): void
    {
        try {
            app(HrSidebarNotificationService::class)->broadcastCounts();
        } catch (\Throwable) {
        }
    }
}
