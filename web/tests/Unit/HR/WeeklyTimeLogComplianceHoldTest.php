<?php

namespace Tests\Unit\HR;

use App\Models\Staff;
use App\Services\PlatformNotificationService;
use App\Services\StaffPortalService;
use App\Services\WeeklyTimeLogService;
use App\Support\SchemaProbe;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class WeeklyTimeLogComplianceHoldTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('sqlite');
        SchemaProbe::reset();

        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('employment_status');
            $table->softDeletes();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_id')->nullable();
            $table->string('user_type');
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('role_name');
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('department_id')->nullable();
            $table->dateTime('expires_at')->nullable();
        });
        Schema::create('staff_weekly_time_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedSmallInteger('log_year');
            $table->unsignedTinyInteger('log_month');
            $table->unsignedTinyInteger('week_number');
            $table->string('status');
            $table->timestamp('employee_signed_at')->nullable();
        });

        DB::table('users')->insert([
            'id' => 1,
            'staff_id' => 1,
            'user_type' => 'employee',
        ]);
        DB::table('staff')->insert([
            'id' => 1,
            'user_id' => 1,
            'employment_status' => 'active',
        ]);
    }

    public function test_future_month_weeks_do_not_lock_portal_before_its_twentieth(): void
    {
        $service = $this->service();
        $staff = Staff::query()->findOrFail(1);
        $this->submitWeeksThroughCutoff($service, $staff->id, 2026, 10);
        $this->submitWeeksThroughCutoff($service, $staff->id, 2026, 11);

        $hold = $service->portalComplianceHold($staff, Carbon::parse('2026-12-19'));

        $this->assertNull($hold);
    }

    public function test_portal_hold_starts_on_the_twentieth_when_cutoff_weeks_are_incomplete(): void
    {
        $service = $this->service();
        $staff = Staff::query()->findOrFail(1);
        $this->submitWeeksThroughCutoff($service, $staff->id, 2026, 10);
        $this->submitWeeksThroughCutoff($service, $staff->id, 2026, 11);

        $hold = $service->portalComplianceHold($staff, Carbon::parse('2026-12-20'));

        $this->assertNotNull($hold);
        $this->assertSame('December 2026', $hold['month_label']);
        $this->assertSame('2026-12-20', $hold['window_end']);
    }

    private function service(): WeeklyTimeLogService
    {
        return new WeeklyTimeLogService(
            Mockery::mock(PlatformNotificationService::class),
            Mockery::mock(StaffPortalService::class),
        );
    }

    private function submitWeeksThroughCutoff(WeeklyTimeLogService $service, int $staffId, int $year, int $month): void
    {
        $cutoffWeek = $service->cutoffWeekNumberForMonth($year, $month);
        foreach ($service->weeksForMonth($year, $month) as $week) {
            if ($week['week_number'] > $cutoffWeek) {
                continue;
            }

            DB::table('staff_weekly_time_logs')->insert([
                'staff_id' => $staffId,
                'log_year' => $year,
                'log_month' => $month,
                'week_number' => $week['week_number'],
                'status' => 'pending_hr',
                'employee_signed_at' => now(),
            ]);
        }
    }
}
