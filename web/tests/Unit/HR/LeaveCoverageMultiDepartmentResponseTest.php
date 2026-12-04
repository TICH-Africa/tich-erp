<?php

namespace Tests\Unit\HR;

use App\Models\LeaveRequestCoverage;
use App\Models\Staff;
use App\Services\Leave\LeaveCoverageService;
use App\Services\PlatformNotificationService;
use App\Services\RBACService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class LeaveCoverageMultiDepartmentResponseTest extends TestCase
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

        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('surname');
            $table->string('employee_number')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('dept_name');
        });
        Schema::create('leave_types', function (Blueprint $table): void {
            $table->id();
            $table->string('leave_name');
        });
        Schema::create('leave_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->string('overall_status');
            $table->string('hod_approval_status')->default('pending');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });
        Schema::create('leave_request_coverages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('leave_request_id');
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('cover_staff_id');
            $table->string('status');
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->text('response_notes')->nullable();
            $table->timestamp('access_granted_at')->nullable();
            $table->timestamp('access_revoked_at')->nullable();
            $table->timestamps();
        });

        DB::table('staff')->insert([
            ['id' => 1, 'first_name' => 'Applicant', 'surname' => 'Person', 'user_id' => 11],
            ['id' => 2, 'first_name' => 'Cover', 'surname' => 'Person', 'user_id' => 22],
        ]);
        DB::table('departments')->insert([
            ['id' => 1, 'dept_name' => 'Finance'],
            ['id' => 2, 'dept_name' => 'Operations'],
        ]);
        DB::table('leave_types')->insert(['id' => 1, 'leave_name' => 'Annual leave']);
        DB::table('leave_requests')->insert([
            'id' => 1,
            'staff_id' => 1,
            'leave_type_id' => 1,
            'overall_status' => 'pending_hr',
            'hod_approval_status' => 'approved',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('leave_request_coverages')->insert([
            [
                'id' => 1,
                'leave_request_id' => 1,
                'department_id' => 1,
                'cover_staff_id' => 2,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'leave_request_id' => 1,
                'department_id' => 2,
                'cover_staff_id' => 2,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_one_acceptance_covers_all_departments_assigned_to_the_same_stand_in(): void
    {
        $notifications = Mockery::mock(PlatformNotificationService::class);
        $notifications->shouldReceive('notifyUser')->twice();
        $service = new LeaveCoverageService($notifications, Mockery::mock(RBACService::class));
        $coverage = LeaveRequestCoverage::query()->findOrFail(1);
        $coverStaff = Staff::query()->findOrFail(2);

        $service->acceptCoverage($coverage, $coverStaff, 'I will cover the duties.');

        $this->assertSame(
            ['accepted', 'accepted'],
            DB::table('leave_request_coverages')->orderBy('id')->pluck('status')->all(),
        );
        $this->assertSame(
            ['I will cover the duties.', 'I will cover the duties.'],
            DB::table('leave_request_coverages')->orderBy('id')->pluck('response_notes')->all(),
        );
    }

    public function test_cover_inbox_groups_department_assignments_into_one_response_item(): void
    {
        $service = new LeaveCoverageService(
            Mockery::mock(PlatformNotificationService::class),
            Mockery::mock(RBACService::class),
        );

        $pending = $service->pendingForCoverStaff(Staff::query()->findOrFail(2));

        $this->assertCount(1, $pending);
        $this->assertCount(2, $pending->first()->siblingCoverages);
        $this->assertEqualsCanonicalizing(
            ['Finance', 'Operations'],
            $pending->first()->siblingCoverages->pluck('department.dept_name')->all(),
        );
    }

    public function test_pending_stand_in_responses_do_not_block_hr_after_line_manager_approval(): void
    {
        $service = new LeaveCoverageService(
            Mockery::mock(PlatformNotificationService::class),
            Mockery::mock(RBACService::class),
        );

        $service->assertAllCoveragesAccepted(\App\Models\LeaveRequest::query()->findOrFail(1));

        $this->assertSame(
            ['pending', 'pending'],
            DB::table('leave_request_coverages')->orderBy('id')->pluck('status')->all(),
        );
    }
}
