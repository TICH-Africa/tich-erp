<?php

namespace App\Support;

use App\Models\Staff;

class PayrollDeductionDisplay
{
    public const DASH = '—';

    /**
     * @return list<array{code: string, label: string}>
     */
    public static function standardStatutoryRows(): array
    {
        return [
            ['code' => 'paye', 'label' => 'PAYE'],
            ['code' => 'nssf', 'label' => 'NSSF'],
            ['code' => 'sha', 'label' => 'SHA / SHIF'],
            ['code' => 'ahl', 'label' => 'Affordable Housing Levy (AHL)'],
        ];
    }

    public static function scheme(array $breakdown): string
    {
        return (string) ($breakdown['payroll_scheme'] ?? 'employee');
    }

    public static function resolvedScheme(?Staff $staff, array $breakdown): string
    {
        return $staff?->resolvedPayrollScheme() ?? self::scheme($breakdown);
    }

    public static function deductionAmount(array $breakdown, string $code): ?float
    {
        foreach ($breakdown['deductions'] ?? [] as $row) {
            if (($row['code'] ?? '') === $code) {
                return (float) $row['amount'];
            }
        }

        return null;
    }

    public static function gridCell(?Staff $staff, array $breakdown, string $code): string
    {
        $scheme = self::resolvedScheme($staff, $breakdown);

        if (in_array($scheme, ['stipend', 'unpaid'], true)) {
            return self::DASH;
        }

        if ($scheme === 'withholding') {
            if ($code === 'withholding_tax') {
                $amount = self::deductionAmount($breakdown, 'withholding_tax');

                return number_format($amount ?? 0, 2);
            }

            return self::DASH;
        }

        if ($code === 'withholding_tax') {
            return self::DASH;
        }

        $amount = self::deductionAmount($breakdown, $code);

        return number_format($amount ?? 0, 2);
    }

    public static function gridTotalDeductions(?Staff $staff, array $breakdown): string
    {
        $scheme = self::resolvedScheme($staff, $breakdown);

        if (in_array($scheme, ['stipend', 'unpaid'], true)) {
            return self::DASH;
        }

        return number_format((float) ($breakdown['total_deductions'] ?? 0), 2);
    }

    /**
     * @return list<array{label: string, display: string}>
     */
    public static function payslipLines(array $breakdown): array
    {
        $scheme = self::scheme($breakdown);

        if (in_array($scheme, ['stipend', 'unpaid'], true)) {
            $lines = [];

            foreach (self::standardStatutoryRows() as $row) {
                $lines[] = ['label' => $row['label'], 'display' => self::DASH];
            }

            $lines[] = ['label' => 'Withholding tax (WHT)', 'display' => self::DASH];

            return $lines;
        }

        if ($scheme === 'withholding') {
            $lines = [];

            foreach (self::standardStatutoryRows() as $row) {
                $lines[] = ['label' => $row['label'], 'display' => self::DASH];
            }

            $wht = self::deductionAmount($breakdown, 'withholding_tax') ?? 0.0;
            $lines[] = [
                'label' => 'Withholding tax (WHT)',
                'display' => 'KES '.number_format($wht, 2),
            ];

            return $lines;
        }

        return collect($breakdown['deductions'] ?? [])
            ->map(fn (array $row) => [
                'label' => (string) ($row['label'] ?? $row['code'] ?? 'Deduction'),
                'display' => 'KES '.number_format((float) ($row['amount'] ?? 0), 2),
            ])
            ->values()
            ->all();
    }

    public static function payslipTotalDeductionsDisplay(array $breakdown): string
    {
        $scheme = self::scheme($breakdown);

        if (in_array($scheme, ['stipend', 'unpaid'], true)) {
            return self::DASH;
        }

        return 'KES '.number_format((float) ($breakdown['total_deductions'] ?? 0), 2);
    }

    public static function payslipTaxableIncomeDisplay(array $breakdown): string
    {
        $scheme = self::scheme($breakdown);

        if (in_array($scheme, ['stipend', 'unpaid'], true)) {
            return self::DASH;
        }

        return 'KES '.number_format((float) ($breakdown['taxable_income'] ?? 0), 2);
    }
}