<?php

namespace App\Services;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Staff;
use App\Support\EmploymentCategory;
use App\Support\PayrollDeductionDisplay;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterPayrollExportService
{
    private string $storageDir;

    public function __construct()
    {
        $this->storageDir = storage_path('app/master-payroll');
    }

    public function filename(PayrollRun $run): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $run->run_number) ?: 'run';

        return 'Master_Payroll_'.$safe.'_'.$run->pay_period_year.'-'.str_pad((string) $run->pay_period_month, 2, '0', STR_PAD_LEFT).'.xlsx';
    }

    public function ensureExportFile(PayrollRun $run): string
    {
        File::ensureDirectoryExists($this->storageDir);

        $path = $this->storageDir.'/run-'.$run->id.'.xlsx';
        $stamp = (string) ($run->updated_at?->timestamp ?? 0).'-'.$run->staff_count.'-export-v3';

        if (is_file($path)) {
            $meta = $path.'.stamp';
            if (is_file($meta) && trim((string) file_get_contents($meta)) === $stamp) {
                return $path;
            }
        }

        $spreadsheet = $this->buildSpreadsheet($run);
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
        file_put_contents($path.'.stamp', $stamp);

        return $path;
    }

    public function download(PayrollRun $run): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet($run);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $this->filename($run), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function buildSpreadsheet(PayrollRun $run): Spreadsheet
    {
        $run->load([
            'items' => fn ($q) => $q->orderBy('payslip_number'),
            'items.staff',
            'creator',
            'approver',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Master Payroll');

        $headers = $this->columnHeaders();
        $lastCol = $this->columnLetter(count($headers));

        $sheet->setCellValue('A1', 'TICH — Master Payroll Register');
        $sheet->mergeCells('A1:'.$lastCol.'1');
        $sheet->setCellValue('A2', 'Run: '.$run->run_number.' · Period: '.$run->periodLabel().' · Status: '.ucfirst($run->status));
        $sheet->mergeCells('A2:'.$lastCol.'2');
        $sheet->setCellValue('A3', 'Staff: '.$run->staff_count.' · Gross: '.number_format((float) $run->total_gross, 2).' · Net: '.number_format((float) $run->total_net, 2).' · Generated: '.now()->format('d M Y H:i'));
        $sheet->mergeCells('A3:'.$lastCol.'3');

        $headerRow = 5;
        $col = 'A';
        foreach ($headers as $label) {
            $sheet->setCellValue($col.$headerRow, $label);
            $col++;
        }

        $row = $headerRow + 1;
        $totals = array_fill_keys(array_keys($headers), 0.0);
        $numericKeys = $this->numericColumnKeys();

        foreach ($run->items as $item) {
            $line = $this->rowForItem($item);
            $col = 'A';
            foreach ($headers as $key => $label) {
                $value = $line[$key] ?? '';
                $sheet->setCellValue($col.$row, $value);
                if (in_array($key, $numericKeys, true) && is_numeric($value)) {
                    $totals[$key] += (float) $value;
                }
                $col++;
            }
            $row++;
        }

        $firstHeaderKey = array_key_first($headers);
        $col = 'A';
        foreach ($headers as $key => $label) {
            if ($key === $firstHeaderKey) {
                $sheet->setCellValue($col.$row, 'TOTALS');
            } elseif (in_array($key, $numericKeys, true)) {
                $sheet->setCellValue($col.$row, round($totals[$key], 2));
            }
            $col++;
        }
        $sheet->getStyle('A1:'.$lastCol.'3')->getFont()->setBold(true);
        $sheet->getStyle('A'.$headerRow.':'.$lastCol.$headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A5F'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A'.$headerRow.':'.$lastCol.$row)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
            ],
        ]);
        $sheet->getStyle('A'.($headerRow + 1).':'.$lastCol.$row)->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        $this->applyColumnLayout($sheet, $headers, $numericKeys, $headerRow, $row);

        return $spreadsheet;
    }

    /**
     * Fixed widths (matches pre-change autosize feel) and right-aligned amount columns.
     *
     * @param  array<string, string>  $headers
     * @param  list<string>  $numericKeys
     */
    private function applyColumnLayout(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        array $headers,
        array $numericKeys,
        int $headerRow,
        int $lastDataRow,
    ): void {
        $widths = $this->columnWidths();
        $excelNumericKeys = $this->excelNumericFormatKeys();
        $colIndex = 1;

        foreach ($headers as $key => $label) {
            $letter = $this->columnLetter($colIndex);
            $sheet->getColumnDimension($letter)->setAutoSize(false);
            $sheet->getColumnDimension($letter)->setWidth($widths[$key] ?? 12.0);

            if ($key === 'other_deductions_label') {
                $sheet->getStyle($letter.($headerRow + 1).':'.$letter.$lastDataRow)->getAlignment()->setWrapText(true);
            }

            if (in_array($key, $numericKeys, true)) {
                $sheet->getStyle($letter.($headerRow + 1).':'.$letter.$lastDataRow)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }

            if (in_array($key, $excelNumericKeys, true)) {
                $sheet->getStyle($letter.($headerRow + 1).':'.$letter.$lastDataRow)
                    ->getNumberFormat()
                    ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
            }

            $colIndex++;
        }
    }

    /**
     * Columns stored as numeric values (not pre-formatted strings / dashes).
     *
     * @return list<string>
     */
    private function excelNumericFormatKeys(): array
    {
        return [
            'basic_salary', 'allowances', 'gross_salary', 'taxable_income',
            'paye_before_relief', 'personal_relief', 'net_salary',
            'nssf_employer', 'ahl_employer', 'other_employer', 'total_employer_cost',
        ];
    }

    /**
     * Excel column width in characters (fixed; avoids autosize blow-out on long deduction notes).
     *
     * @return array<string, float>
     */
    private function columnWidths(): array
    {
        return [
            'employee_name' => 20,
            'job_title' => 16,
            'employment_category' => 15,
            'payroll_scheme' => 20,
            'basic_salary' => 12,
            'allowances' => 12,
            'gross_salary' => 12,
            'taxable_income' => 12,
            'paye_before_relief' => 12,
            'personal_relief' => 12,
            'paye' => 11,
            'withholding_tax' => 12,
            'nssf_employee' => 12,
            'sha_employee' => 12,
            'ahl_employee' => 12,
            'other_deductions' => 12,
            'other_deductions_label' => 22,
            'total_deductions' => 12,
            'net_salary' => 12,
            'nssf_employer' => 12,
            'ahl_employer' => 12,
            'other_employer' => 12,
            'total_employer_cost' => 13,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function columnHeaders(): array
    {
        return [
            'employee_name' => 'Employee Name',
            'job_title' => 'Job Title',
            'employment_category' => 'Employment Category',
            'payroll_scheme' => 'Payroll Scheme',
            'basic_salary' => 'Basic Salary (KES)',
            'allowances' => 'Allowances (KES)',
            'gross_salary' => 'Gross Salary (KES)',
            'taxable_income' => 'Taxable Income (KES)',
            'paye_before_relief' => 'PAYE Before Relief (KES)',
            'personal_relief' => 'Personal Relief (KES)',
            'paye' => 'PAYE (KES)',
            'withholding_tax' => 'Withholding Tax (KES)',
            'nssf_employee' => 'NSSF Employee (KES)',
            'sha_employee' => 'SHA/SHIF Employee (KES)',
            'ahl_employee' => 'AHL Employee (KES)',
            'other_deductions' => 'Other Deductions (KES)',
            'other_deductions_label' => 'Other Deductions Detail',
            'total_deductions' => 'Total Deductions (KES)',
            'net_salary' => 'Net Salary (KES)',
            'nssf_employer' => 'NSSF Employer (KES)',
            'ahl_employer' => 'AHL Employer (KES)',
            'other_employer' => 'Other Employer Cost (KES)',
            'total_employer_cost' => 'Total Employer Cost (KES)',
        ];
    }

    /**
     * @return list<string>
     */
    private function numericColumnKeys(): array
    {
        return [
            'basic_salary', 'allowances', 'gross_salary', 'taxable_income',
            'paye_before_relief', 'personal_relief', 'paye', 'withholding_tax',
            'nssf_employee', 'sha_employee', 'ahl_employee', 'other_deductions',
            'total_deductions', 'net_salary', 'nssf_employer', 'ahl_employer',
            'other_employer', 'total_employer_cost',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rowForItem(PayrollItem $item): array
    {
        $staff = $item->staff;
        $snapshot = $item->calculation_snapshot ?? [];
        $statutoryCodes = ['paye', 'nssf', 'sha', 'ahl', 'withholding_tax'];
        $otherDeductions = collect($snapshot['deductions'] ?? [])
            ->filter(fn (array $row) => ! in_array($row['code'] ?? '', $statutoryCodes, true));

        $employer = collect($snapshot['employer_contributions'] ?? []);
        $nssfEmployerRow = $employer->firstWhere('code', 'nssf');
        $ahlEmployerRow = $employer->firstWhere('code', 'ahl');
        $nssfEmployer = (float) ($nssfEmployerRow['amount'] ?? 0);
        $ahlEmployer = (float) ($ahlEmployerRow['amount'] ?? 0);
        $otherEmployer = round($employer->reject(fn ($row) => in_array($row['code'] ?? '', ['nssf', 'ahl'], true))->sum('amount'), 2);

        return [
            'employee_name' => $staff?->fullName(),
            'job_title' => $staff?->job_title,
            'employment_category' => EmploymentCategory::label($staff?->employment_category),
            'payroll_scheme' => $staff ? $this->payrollSchemeLabel($staff) : null,
            'basic_salary' => (float) $item->basic_salary,
            'allowances' => (float) ($snapshot['allowances'] ?? $item->total_allowances),
            'gross_salary' => (float) $item->gross_salary,
            'taxable_income' => (float) ($snapshot['taxable_income'] ?? 0),
            'paye_before_relief' => (float) ($snapshot['paye_before_relief'] ?? 0),
            'personal_relief' => (float) ($snapshot['personal_relief'] ?? 0),
            'paye' => PayrollDeductionDisplay::gridCell($staff, $snapshot, 'paye'),
            'withholding_tax' => PayrollDeductionDisplay::gridCell($staff, $snapshot, 'withholding_tax'),
            'nssf_employee' => PayrollDeductionDisplay::gridCell($staff, $snapshot, 'nssf'),
            'sha_employee' => PayrollDeductionDisplay::gridCell($staff, $snapshot, 'sha'),
            'ahl_employee' => PayrollDeductionDisplay::gridCell($staff, $snapshot, 'ahl'),
            'other_deductions' => $staff && in_array($staff->resolvedPayrollScheme(), ['stipend', 'unpaid', 'withholding'], true)
                ? PayrollDeductionDisplay::DASH
                : round($otherDeductions->sum(fn ($row) => (float) ($row['amount'] ?? 0)), 2),
            'other_deductions_label' => $staff && in_array($staff->resolvedPayrollScheme(), ['stipend', 'unpaid', 'withholding'], true)
                ? PayrollDeductionDisplay::DASH
                : $otherDeductions->map(fn ($row) => ($row['label'] ?? $row['code'] ?? 'Deduction').': '.number_format((float) ($row['amount'] ?? 0), 2))->implode('; '),
            'total_deductions' => PayrollDeductionDisplay::gridTotalDeductions($staff, $snapshot),
            'net_salary' => (float) $item->net_salary,
            'nssf_employer' => $nssfEmployer,
            'ahl_employer' => $ahlEmployer,
            'other_employer' => $otherEmployer,
            'total_employer_cost' => (float) ($snapshot['total_employer_cost'] ?? $item->gross_salary),
        ];
    }

    private function payrollSchemeLabel(Staff $staff): string
    {
        if ($staff->usesUnpaidPayroll()) {
            return 'Unpaid (volunteer)';
        }
        if ($staff->usesStipendPayroll()) {
            return 'Stipend (no deductions)';
        }
        if ($staff->usesWithholdingPayroll()) {
            return 'Withholding tax';
        }

        return 'Employee (PAYE + statutory)';
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function deductionAmount(array $snapshot, string $code): float
    {
        foreach ($snapshot['deductions'] ?? [] as $row) {
            if (($row['code'] ?? '') === $code) {
                return (float) ($row['amount'] ?? 0);
            }
        }

        return 0.0;
    }

    private function columnLetter(int $count): string
    {
        $letter = '';
        $n = $count;
        while ($n > 0) {
            $n--;
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26);
        }

        return $letter;
    }
}