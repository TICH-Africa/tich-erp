<?php

namespace App\Http\Controllers\Api\Employee\mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Employee\mobile\Concerns\ResolvesPortalStaff;
use App\Models\PayrollItem;
use App\Services\PrintDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PayslipController extends Controller
{
    use ResolvesPortalStaff;

    public function __construct(protected PrintDocumentService $printDocuments) {}

    public function index(Request $request): JsonResponse
    {
        $staff = $this->portalStaff($request);

        $payslips = PayrollItem::query()
            ->with('run')
            ->where('staff_id', $staff->id)
            ->whereHas('run', fn ($q) => $q->whereIn('status', ['approved', 'posted']))
            ->orderByDesc('pay_period_year')
            ->orderByDesc('pay_period_month')
            ->orderByDesc('id')
            ->limit(36)
            ->get();

        return response()->json([
            'payslips' => $payslips->map(fn (PayrollItem $item) => [
                'id' => $item->id,
                'payslip_number' => $item->payslip_number,
                'year' => $item->pay_period_year,
                'month' => $item->pay_period_month,
                'period_label' => $item->run?->periodLabel()
                    ?? sprintf('%04d-%02d', $item->pay_period_year, $item->pay_period_month),
                'net_pay' => (float) ($item->net_pay ?? 0),
                'gross_pay' => (float) ($item->gross_pay ?? 0),
                'status' => $item->run?->status,
            ])->values(),
        ]);
    }

    public function show(Request $request, PayrollItem $payrollItem): JsonResponse
    {
        $staff = $this->portalStaff($request);
        abort_unless($payrollItem->staff_id === $staff->id, 403);
        abort_unless(in_array($payrollItem->run?->status, ['approved', 'posted'], true), 404);

        $breakdown = $payrollItem->breakdown();
        abort_if($breakdown === [], 404);

        return response()->json([
            'id' => $payrollItem->id,
            'payslip_number' => $payrollItem->payslip_number,
            'period_label' => $payrollItem->run?->periodLabel(),
            'breakdown' => $breakdown,
            'web_url' => url('/employee/finances/payslips/'.$payrollItem->id),
        ]);
    }

    /**
     * Same single-page payslip PDF as HR / employee web (mPDF + compact template).
     */
    public function pdf(Request $request, PayrollItem $payrollItem): Response
    {
        $staff = $this->portalStaff($request);
        abort_unless((int) $payrollItem->staff_id === $staff->id, 403);
        abort_unless(in_array($payrollItem->run?->status, ['approved', 'posted'], true), 404);

        $breakdown = $payrollItem->breakdown();
        abort_if($breakdown === [], 404);

        $payrollItem->loadMissing('run');
        $period = $payrollItem->run?->periodLabel() ?? $this->periodLabel($payrollItem);
        $month = (int) ($payrollItem->run?->pay_period_month ?? $payrollItem->pay_period_month);
        $year = (int) ($payrollItem->run?->pay_period_year ?? $payrollItem->pay_period_year);

        return $this->printDocuments->inlinePdf(
            'hr.payroll.print',
            array_merge([
                'documentTitle' => ($breakdown['payroll_scheme'] ?? 'employee') === 'withholding'
                    ? \App\Support\EmploymentCategory::WITHHOLDING_PAYMENT_STATEMENT_TITLE
                    : 'Monthly Payslip',
                'documentSubtitle' => ($breakdown['employee_name'] ?? $staff->fullName()).' · '.$period,
                'documentRef' => $this->printDocuments->documentRef('PAY', $payrollItem->payslip_number),
                'metaRows' => [],
                'breakdown' => $breakdown,
                'payPeriod' => $period,
                'payeeStaff' => $staff,
                'hideActions' => true,
            ], $this->printDocuments->payslipViewData()),
            $this->printDocuments->payslipFilename($breakdown['employee_name'] ?? $staff->fullName(), $month, $year),
            'portrait',
            $this->printDocuments->payslipPdfOptions(),
        );
    }

    private function periodLabel(PayrollItem $payrollItem): string
    {
        $month = (int) $payrollItem->pay_period_month;
        $year = (int) $payrollItem->pay_period_year;

        if ($month < 1 || $month > 12 || $year < 1) {
            return 'Pay period';
        }

        return \Carbon\Carbon::createFromDate($year, $month, 1)->format('F Y');
    }
}