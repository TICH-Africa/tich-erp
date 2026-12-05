<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class PayrollPayslipNotificationService
{
    public function __construct(
        protected PlatformNotificationService $notifications,
    ) {}

    public function notifyRunApproved(PayrollRun $run): void
    {
        $run->load([
            'items.staff' => fn ($query) => $query->with('user'),
        ]);

        $period = $run->periodLabel();

        foreach ($run->items as $item) {
            $staff = $item->staff;
            if ($staff === null) {
                continue;
            }

            $userId = $staff->user_id
                ?? User::query()->where('staff_id', $staff->id)->value('id');

            if (! $userId) {
                continue;
            }

            $user = User::query()->find($userId);
            if (! $user || ! $user->canAccessErp()) {
                continue;
            }

            $actionUrl = route('employee.finances.payslips.show', $item);

            try {
                $this->notifications->notifyUser(
                    (int) $userId,
                    "Payslip ready — {$period}",
                    "Your payslip for {$period} has been released ({$item->payslip_number}). Open it in Finances to view or download the PDF.",
                    'payroll_payslip',
                    (string) $item->id,
                    'normal',
                    $actionUrl,
                    sendEmail: true,
                );
            } catch (\Throwable $e) {
                Log::warning('Payroll payslip notification failed', [
                    'payroll_item_id' => $item->id,
                    'staff_id' => $staff->id,
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}