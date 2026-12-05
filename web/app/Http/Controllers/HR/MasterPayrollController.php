<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Services\MasterPayrollExportService;
use App\Support\OfficeDocumentHtml;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterPayrollController extends Controller
{
    public function __construct(
        protected MasterPayrollExportService $exports,
        protected OfficeDocumentHtml $officeHtml,
    ) {}

    public function index(): View
    {
        $runs = PayrollRun::query()
            ->with(['creator', 'approver'])
            ->where('status', '!=', PayrollRun::STATUS_CANCELLED)
            ->where('staff_count', '>', 0)
            ->orderByDesc('pay_period_year')
            ->orderByDesc('pay_period_month')
            ->paginate(24);

        return view('hr.payroll.master-payroll.index', [
            'runs' => $runs,
        ]);
    }

    public function show(PayrollRun $payrollRun): View
    {
        $this->guardRunnable($payrollRun);

        $filePath = $this->exports->ensureExportFile($payrollRun);
        $previewHtml = $this->officeHtml->html($filePath, 'xlsx');

        return view('hr.payroll.master-payroll.show', [
            'run' => $payrollRun,
            'previewHtml' => $previewHtml,
            'downloadUrl' => route('hr.payroll.master-payroll.download', $payrollRun),
            'filename' => $this->exports->filename($payrollRun),
        ]);
    }

    public function download(PayrollRun $payrollRun): StreamedResponse
    {
        $this->guardRunnable($payrollRun);

        return $this->exports->download($payrollRun);
    }

    private function guardRunnable(PayrollRun $run): void
    {
        abort_if($run->status === PayrollRun::STATUS_CANCELLED, 404);
        abort_if($run->staff_count < 1, 404, 'This payroll run has no staff lines.');
    }
}