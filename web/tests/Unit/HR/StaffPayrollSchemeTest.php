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

    public function test_intern_uses_stipend_even_when_payroll_scheme_employee_is_set(): void
    {
        $staff = new Staff([
            'employment_category' => 'intern',
            'payroll_scheme' => 'employee',
        ]);

        $this->assertSame('stipend', $staff->resolvedPayrollScheme());
    }

    public function test_consultancy_uses_withholding_even_when_payroll_scheme_employee_is_set(): void
    {
        $staff = new Staff([
            'employment_category' => 'consultancy',
            'payroll_scheme' => 'employee',
        ]);

        $this->assertSame('withholding', $staff->resolvedPayrollScheme());
        $this->assertTrue($staff->usesWithholdingPayroll());
    }
}