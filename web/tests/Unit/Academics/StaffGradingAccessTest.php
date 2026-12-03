<?php

namespace Tests\Unit\Academics;

use App\Models\Staff;
use App\Models\UnitAllocation;
use App\Models\User;
use App\Services\ProgramTimetableDocumentService;
use App\Services\StaffPortalDashboardService;
use App\Services\TimetableTemplateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class StaffGradingAccessTest extends TestCase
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
        DB::setDefaultConnection('sqlite');

        Schema::create('unit_allocations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->boolean('is_active')->default(true);
        });
    }

    public function test_lecturers_can_mark_only_their_own_allocations(): void
    {
        DB::table('unit_allocations')->insert([
            ['id' => 1, 'staff_id' => 20, 'is_active' => true],
            ['id' => 2, 'staff_id' => 10, 'is_active' => false],
        ]);

        $staff = $this->staffWithRole(10, false);
        $dashboard = $this->dashboard();

        $this->assertFalse($dashboard->canMarkUnit($staff, UnitAllocation::findOrFail(1)));
        $this->assertTrue($dashboard->canMarkUnit($staff, UnitAllocation::findOrFail(2)));
    }

    public function test_academic_registrar_can_mark_all_active_allocations(): void
    {
        DB::table('unit_allocations')->insert([
            ['id' => 1, 'staff_id' => 20, 'is_active' => true],
            ['id' => 2, 'staff_id' => 30, 'is_active' => true],
            ['id' => 3, 'staff_id' => 40, 'is_active' => false],
        ]);

        $staff = $this->staffWithRole(10, true);
        $dashboard = $this->dashboard();

        $this->assertTrue($dashboard->canMarkUnit($staff, UnitAllocation::findOrFail(1)));
        $this->assertTrue($dashboard->canMarkUnit($staff, UnitAllocation::findOrFail(2)));
        $this->assertFalse($dashboard->canMarkUnit($staff, UnitAllocation::findOrFail(3)));
    }

    private function dashboard(): StaffPortalDashboardService
    {
        return new StaffPortalDashboardService(
            Mockery::mock(TimetableTemplateService::class),
            Mockery::mock(ProgramTimetableDocumentService::class),
        );
    }

    private function staffWithRole(int $staffId, bool $isRegistrar): Staff
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('hasRole')
            ->with('Academic Registrar')
            ->andReturn($isRegistrar);

        $staff = new Staff();
        $staff->id = $staffId;
        $staff->setRelation('user', $user);

        return $staff;
    }
}
