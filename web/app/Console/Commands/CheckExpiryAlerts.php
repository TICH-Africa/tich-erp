<?php

namespace App\Console\Commands;

use App\Models\Administration\StatutoryCertification;
use App\Models\Staff;
use App\Models\StaffContract;
use App\Models\StaffProfessionalLicense;
use App\Services\PlatformNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CheckExpiryAlerts extends Command
{
    protected $signature = 'app:check-expiry-alerts';

    protected $description = 'Check for expiring contracts, probation, and licenses and send alerts';

    public function handle(PlatformNotificationService $notifications): void
    {
        $this->info('Checking expiry alerts...');

        $this->checkContractExpiry($notifications);
        $this->checkProbationExpiry($notifications);
        $this->checkLicenseExpiry($notifications);
        $this->checkStatutoryCertificationExpiry($notifications);

        $this->info('Expiry alerts check completed.');
    }

    private function checkContractExpiry(PlatformNotificationService $notifications): void
    {
        // One month and two weeks before end date — notify the employee and HR once per threshold.
        $thresholds = [30, 14];
        $hrUserIds = $this->hrNotifierUserIds();

        foreach ($thresholds as $days) {
            $targetDate = now()->startOfDay()->addDays($days)->toDateString();

            $expiringContracts = StaffContract::query()
                ->with(['staff', 'staff.user'])
                ->whereNotNull('end_date')
                ->whereDate('end_date', $targetDate)
                ->where(function ($query) {
                    $query->whereNull('renewal_status')
                        ->orWhereNotIn('renewal_status', ['renewed', 'terminated', 'expired']);
                })
                ->get();

            foreach ($expiringContracts as $contract) {
                $staff = $contract->staff;
                if (! $staff) {
                    continue;
                }

                $label = $days === 30 ? '1 month' : "{$days} days";
                $titleEmployee = "Contract expires in {$label}";
                $titleHr = "Staff contract expires in {$label}";
                $endDate = $contract->end_date->format('d M Y');
                $contractRef = $contract->contract_number ?: '#'.$contract->id;

                $employeeBody = sprintf(
                    'Your employment contract %s ends on %s (%s remaining). Please contact HR if you have questions about renewal or next steps.',
                    $contractRef,
                    $endDate,
                    $label
                );

                $hrBody = sprintf(
                    'Contract %s for %s (%s) ends on %s (%s remaining). Review renewal or offboarding in the HR contracts module.',
                    $contractRef,
                    $staff->fullName(),
                    $staff->employee_number ?: 'no employee number',
                    $endDate,
                    $label
                );

                $hrUrl = route('hr.contracts.show', $contract);
                $employeeUrl = route('employee.dashboard');

                if ($staff->user_id && ! $this->alreadyNotified((int) $staff->user_id, 'staff_contract', (string) $contract->id, $titleEmployee)) {
                    $notifications->notifyUser(
                        (int) $staff->user_id,
                        $titleEmployee,
                        $employeeBody,
                        'staff_contract',
                        (string) $contract->id,
                        'high',
                        $employeeUrl
                    );
                    $this->line("Employee contract alert ({$label}) → {$staff->fullName()}");
                }

                $hrRecipients = array_values(array_filter(
                    $hrUserIds,
                    fn (int $userId) => $userId !== (int) $staff->user_id
                ));

                foreach ($hrRecipients as $hrUserId) {
                    if ($this->alreadyNotified($hrUserId, 'staff_contract', (string) $contract->id, $titleHr)) {
                        continue;
                    }

                    $notifications->notifyUser(
                        $hrUserId,
                        $titleHr,
                        $hrBody,
                        'staff_contract',
                        (string) $contract->id,
                        'high',
                        $hrUrl
                    );
                }

                if ($hrRecipients !== []) {
                    $this->line('HR contract alert ('.$label.') → '.$staff->fullName().' ('.count($hrRecipients).' recipient(s))');
                }
            }
        }
    }

    private function checkProbationExpiry(PlatformNotificationService $notifications): void
    {
        $thresholds = [30, 15, 7];

        foreach ($thresholds as $days) {
            $staffOnProbation = Staff::query()
                ->with('user')
                ->where('is_on_probation', 1)
                ->whereNotNull('probation_end_date')
                ->where('probation_end_date', '<=', now()->addDays($days))
                ->where('probation_end_date', '>=', now())
                ->get();

            foreach ($staffOnProbation as $staff) {
                if (! $staff->user_id) {
                    continue;
                }

                $userId = $staff->user_id;
                $lineManagerId = $staff->line_manager_id ? Staff::where('id', $staff->line_manager_id)->value('user_id') : null;

                $message = "Probation period for {$staff->fullName()} ends on {$staff->probation_end_date->format('Y-m-d')} ({$days} days remaining). Please schedule a review.";

                $notifications->notifyUser($userId, 'Probation Expiry Alert', $message, 'staff', $staff->id, 'high');

                if ($lineManagerId) {
                    $notifications->notifyUser($lineManagerId, 'Probation Expiry Alert - Team Member', $message, 'staff', $staff->id, 'high');
                }

                $this->line("Probation expiry alert sent for {$staff->fullName()} ({$days} days)");
            }
        }
    }

    private function checkStatutoryCertificationExpiry(PlatformNotificationService $notifications): void
    {
        if (! Schema::hasTable('admin_statutory_certifications')) {
            return;
        }

        $adminUserIds = app(\App\Services\RBACService::class)->administrationNotifierUserIds();
        if ($adminUserIds === []) {
            return;
        }

        $url = route('administration.statutory.index');

        foreach ([14, 7] as $days) {
            $targetDate = now()->startOfDay()->addDays($days)->toDateString();

            $certifications = StatutoryCertification::query()
                ->whereNotNull('expires_on')
                ->whereDate('expires_on', $targetDate)
                ->get();

            foreach ($certifications as $certification) {
                $certification->refreshStatus();
                $certification->save();

                $expiresOn = $certification->expires_on?->format('d M Y') ?? $targetDate;
                $title = "Compliance certificate expires in {$days} days";
                $body = sprintf(
                    '%s (%s) issued by %s expires on %s. Review and renew it in the Administration compliance calendar.',
                    $certification->title,
                    $certification->certificate_code,
                    $certification->authority,
                    $expiresOn,
                );

                foreach ($adminUserIds as $userId) {
                    if ($this->alreadyNotified($userId, 'admin_statutory_certification', (string) $certification->id, $title)) {
                        continue;
                    }

                    $notifications->notifyUser(
                        $userId,
                        $title,
                        $body,
                        'admin_statutory_certification',
                        (string) $certification->id,
                        'high',
                        $url,
                    );
                }

                $this->line("Compliance calendar alert ({$days} days) → {$certification->certificate_code}");
            }
        }
    }

    private function checkLicenseExpiry(PlatformNotificationService $notifications): void
    {
        $thresholds = [30, 15, 7];

        foreach ($thresholds as $days) {
            $expiringLicenses = StaffProfessionalLicense::query()
                ->with(['staff', 'staff.user'])
                ->whereNotNull('expiry_date')
                ->where('expiry_date', '<=', now()->addDays($days))
                ->where('expiry_date', '>=', now())
                ->get();

            foreach ($expiringLicenses as $license) {
                $staff = $license->staff;
                if (! $staff || ! $staff->user_id) {
                    continue;
                }

                $message = "Professional license '{$license->license_name}' for {$staff->fullName()} expires on {$license->expiry_date->format('Y-m-d')} ({$days} days remaining).";

                $notifications->notifyUser($staff->user_id, 'License Expiry Alert', $message, 'staff_professional_license', $license->id, 'high');

                $this->line("License expiry alert sent for {$staff->fullName()} - {$license->license_name} ({$days} days)");
            }
        }
    }

    /**
     * HR contract alerts go to HR Manager / Assistant HR Manager only —
     * not every staff member in the HR department (many have no HR roles).
     *
     * @return list<int>
     */
    private function hrNotifierUserIds(): array
    {
        return app(\App\Services\RBACService::class)->hrNotifierUserIds(includeExecutives: false);
    }

    private function alreadyNotified(int $userId, string $entityType, string $entityId, string $title): bool
    {
        if (! Schema::hasTable('notifications')) {
            return false;
        }

        return DB::table('notifications')
            ->where('user_id', $userId)
            ->where('related_entity_type', $entityType)
            ->where('related_entity_id', $entityId)
            ->where('title', $title)
            ->exists();
    }
}
