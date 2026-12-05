<?php

namespace Tests\Unit\HR;

use App\Models\Staff;
use Tests\TestCase;

class StaffPayrollSchemeTest extends TestCase
{
    public function test_probation_uses_employee_statutory_payroll(): void
    {
        $staff = new Staff([
            'employment_category' => 'probation',
            'payroll_scheme' => null,
        ]);

        $this->assertTrue($staff->requiresEmployeeStatutoryPayroll());
        $this->assertSame('employee', $staff->resolvedPayrollScheme());
        $this->assertFalse($staff->usesWithholdingPayroll());
    }

    public function test_permanent_and_contract_remain_employee_statutory(): void
    {
        foreach (['permanent', 'contract'] as $category) {
            $staff = new Staff([
                'employment_category' => $category,
                'payroll_scheme' => null,
            ]);

            $this->assertTrue($staff->requiresEmployeeStatutoryPayroll(), $category);
            $this->assertSame('employee', $staff->resolvedPayrollScheme(), $category);
        }
    }
}