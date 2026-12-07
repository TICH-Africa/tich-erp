<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LeaveRequestService
{
    public function __construct(
        protected PlatformNotificationService $notifications,
        protected AuditService $auditService,
        protected StoredFileService $files,
        protected \App\Services\Leave\LeaveCatalogService $catalog,
        protected \App\Services\Leave\LeaveCoverageService $coverages,
        protected \App\Services\Leave\LeaveSickPayService $sickPay,
    ) {}

    /**
     * @return Collection<int, LeaveType>
     */
    public function activeLeaveTypes(): Collection
    {
        return $this->catalog->availableTypes();
    }

    /**
     * @return Collection<int, LeaveRequest>
     */
    public function requestsForStaff(Staff $staff): Collection
    {
        return LeaveRequest::query()
            ->with(['leaveType', 'coverages.coverStaff', 'coverages.department'])
            ->where('staff_id', $staff->id)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return Collection<int, LeaveRequest>
     */
    public function requestsPendingLineManagerFor(Staff $manager): Collection
    {
        $manager->loadMissing('user');
        if ($manager->user?->hasRole('CEO')) {
            return collect();
        }

        return LeaveRequest::query()
            ->with(['leaveType', 'staff.department'])
            ->where('overall_status', 'pending_hod')
            ->where('hod_approval_status', 'pending')
            ->whereHas('staff', fn ($q) => $q->where('line_manager_id', $manager->id))
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return Collection<int, LeaveRequest>
     */
    public function requestsDecidedByLineManagerFor(Staff $manager, int $limit = 20): Collection
    {
        return LeaveRequest::query()
            ->with(['leaveType', 'staff.department'])
            ->whereHas('staff', fn ($q) => $q->where('line_manager_id', $manager->id))
            ->whereIn('hod_approval_status', ['approved', 'rejected'])
            ->orderByDesc('hod_approved_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, LeaveRequest>
     */
    public function hrInbox(?string $status = null, ?string $search = null, int $perPage = 20)
    {
        return LeaveRequest::query()
            ->with(['staff.department', 'leaveType'])
            ->whereHas('staff', fn ($q) => $q->excludePlatformOperators())
            ->when($status, fn ($query, $value) => $query->where('overall_status', $value))
            ->when($search, function ($query, $term) {
                $query->where(function ($inner) use ($term) {
                    $inner->where('leave_number', 'like', "%{$term}%")
                        ->orWhereHas('staff', function ($staffQuery) use ($term) {
                            $staffQuery->excludePlatformOperators()
                                ->where(function ($nameQuery) use ($term) {
                                    $nameQuery->where('first_name', 'like', "%{$term}%")
                                        ->orWhere('surname', 'like', "%{$term}%")
                                        ->orWhere('employee_number', 'like', "%{$term}%");
                                });
                        });
                });
            })
            ->orderByRaw("FIELD(overall_status, 'pending_hod', 'pending_hr', 'returned', 'approved', 'rejected', 'cancelled')")
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function pendingHrCount(): int
    {
        return LeaveRequest::query()
            ->whereHas('staff', fn ($q) => $q->excludePlatformOperators())
            ->where('overall_status', 'pending_hr')
            ->count();
    }

    public function pendingCeoProxyCount(): int
    {
        return LeaveRequest::query()
            ->awaitingCeoProxyHrApproval()
            ->count();
    }

    public function awaitingCeoProxyHrApproval(LeaveRequest $leaveRequest): bool
    {
        return $leaveRequest->isAwaitingCeoProxyHrApproval();
    }

    /**
     * @param  bool  $skipLineManagerStep  When true (e.g. HR recording leave), request goes straight to HR review.
     */
    public function submit(Staff $staff, array $data, ?UploadedFile $certificate = null, bool $skipLineManagerStep = false): LeaveRequest
    {
        $leaveType = LeaveType::query()->findOrFail($data['leave_type_id']);
        $def = $this->catalog->definitionForType($leaveType);
        if (($def['available'] ?? true) !== true) {
            throw new \InvalidArgumentException('This leave type is not available.');
        }

        // A staff member whose profile carries no line manager still has to be
        // able to apply, so the request goes straight to HR instead of stalling
        // at a stage nobody can act on.
        $goStraightToHr = $skipLineManagerStep || ! (int) ($staff->line_manager_id ?? 0);

        $this->assertGenderAllowed($staff, $def);
        $startDate = Carbon::parse($data['start_date'])->startOfDay();
        $endDate = Carbon::parse($data['end_date'])->startOfDay();

        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date must be on or after the start date.');
        }

        $days = $this->calculateDays($startDate, $endDate, $leaveType);
        $this->validateMaxDays($leaveType, $days, $staff);
        $this->assertDocumentRequirements($leaveType, $def, $certificate, $data);
        $this->assertFamilyRelation($leaveType, $def, $data);

        $returnDate = ! empty($data['return_date'])
            ? Carbon::parse($data['return_date'])->startOfDay()
            : $endDate->copy()->addDay();

        $certificatePath = $this->storeCertificate($certificate);
        $sickSplit = $this->sickPaySplit($leaveType, $staff, $days);

        $coverMap = is_array($data['cover_staff_id'] ?? null) ? $data['cover_staff_id'] : [];

        return DB::transaction(function () use ($staff, $data, $leaveType, $startDate, $endDate, $returnDate, $days, $certificatePath, $sickSplit, $coverMap, $certificate, $goStraightToHr) {
            if ($goStraightToHr) {
                $hodStatus = 'not_required';
                $hrStatus = 'pending';
                $overallStatus = 'pending_hr';
            } else {
                $hodStatus = 'pending';
                $hrStatus = 'not_required';
                $overallStatus = 'pending_hod';
            }

            $leaveRequest = LeaveRequest::create([
                'leave_number' => $this->generateLeaveNumber(),
                'staff_id' => $staff->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'return_date' => $returnDate,
                'days_requested' => $days,
                'sick_full_pay_days' => $sickSplit['full'],
                'sick_half_pay_days' => $sickSplit['half'],
                'reason' => $data['reason'],
                'family_relation' => $data['family_relation'] ?? null,
                'is_emergency' => ! empty($data['is_emergency']),
                'medical_certificate_path' => $leaveType->leave_code === 'SICK' ? $certificatePath : $certificatePath,
                'supporting_document_path' => $leaveType->leave_code !== 'SICK' ? $certificatePath : null,
                'supporting_document_name' => $certificate?->getClientOriginalName(),
                'hod_approval_status' => $hodStatus,
                'hr_approval_status' => $hrStatus,
                'overall_status' => $overallStatus,
                'handover_notes' => $data['handover_notes'] ?? null,
                'contact_mobile' => $data['contact_mobile'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,
                'contact_postal_address' => $data['contact_postal_address'] ?? null,
            ]);

            $this->coverages->assignCoverages($leaveRequest, $staff, $coverMap);
            $this->adjustBalance($staff->id, (int) $leaveType->id, $days, 'add_pending');

            $this->auditService->log(
                'hr.leave.submitted',
                'leave_request',
                $leaveRequest->id,
                null,
                $this->auditSnapshot($leaveRequest),
            );

            $fresh = $leaveRequest->fresh(['leaveType']);
            if ($goStraightToHr) {
                $this->notifyHrOfSubmission($fresh, $staff);
            } elseif ($staff->lineManagerIsCeo()) {
                $this->notifyHrOfCeoProxyReview($fresh, $staff);
            } else {
                $this->notifyLineManagerOfSubmission($fresh, $staff);
            }

            return $leaveRequest->fresh(['leaveType', 'coverages.coverStaff', 'coverages.department']);
        });
    }

    public function updateByEmployee(LeaveRequest $leaveRequest, Staff $staff, array $data, ?UploadedFile $certificate = null): LeaveRequest
    {
        abort_unless($leaveRequest->staff_id === $staff->id, 403);
        abort_unless($leaveRequest->isEditableByEmployee(), 422, 'This leave request cannot be edited.');

        $previousDays = (int) $leaveRequest->days_requested;
        $previousTypeId = (int) $leaveRequest->leave_type_id;

        $leaveType = LeaveType::query()->findOrFail($data['leave_type_id']);
        $def = $this->catalog->definitionForType($leaveType);
        if (($def['available'] ?? true) !== true) {
            throw new \InvalidArgumentException('This leave type is not available.');
        }

        $this->assertGenderAllowed($staff, $def);
        $startDate = Carbon::parse($data['start_date'])->startOfDay();
        $endDate = Carbon::parse($data['end_date'])->startOfDay();

        if ($endDate->lt($startDate)) {
            throw new \InvalidArgumentException('End date must be on or after the start date.');
        }

        $days = $this->calculateDays($startDate, $endDate, $leaveType);
        $this->validateMaxDays($leaveType, $days, $staff);
        $this->assertDocumentRequirements($leaveType, $def, $certificate, $data, $leaveRequest);
        $this->assertFamilyRelation($leaveType, $def, $data);

        $returnDate = ! empty($data['return_date'])
            ? Carbon::parse($data['return_date'])->startOfDay()
            : $endDate->copy()->addDay();

        $newCertPath = $this->storeCertificate($certificate);
        $certificatePath = $newCertPath
            ?? $leaveRequest->supporting_document_path
            ?? $leaveRequest->medical_certificate_path;
        $sickSplit = $this->sickPaySplit($leaveType, $staff, $days);
        $coverMap = is_array($data['cover_staff_id'] ?? null) ? $data['cover_staff_id'] : [];

        return DB::transaction(function () use ($leaveRequest, $staff, $data, $leaveType, $startDate, $endDate, $returnDate, $days, $certificatePath, $previousDays, $previousTypeId, $sickSplit, $coverMap, $certificate) {
            $this->adjustBalance($staff->id, $previousTypeId, $previousDays, 'remove_pending');

            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $returnedToHr = $leaveRequest->overall_status === 'returned' && $leaveRequest->hod_approval_status === 'approved';

            // Same rule as a fresh application: with no line manager on file,
            // the resubmitted request goes back to HR instead of dead-ending.
            $goToHr = $returnedToHr || ! (int) ($staff->line_manager_id ?? 0);

            if ($goToHr) {
                $statusUpdate = [
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'return_date' => $returnDate,
                    'days_requested' => $days,
                    'sick_full_pay_days' => $sickSplit['full'],
                    'sick_half_pay_days' => $sickSplit['half'],
                    'reason' => $data['reason'],
                    'family_relation' => $data['family_relation'] ?? null,
                    'is_emergency' => ! empty($data['is_emergency']),
                    'medical_certificate_path' => $leaveType->leave_code === 'SICK' ? $certificatePath : $leaveRequest->medical_certificate_path,
                    'supporting_document_path' => $leaveType->leave_code !== 'SICK' ? $certificatePath : $leaveRequest->supporting_document_path,
                    'supporting_document_name' => $certificate?->getClientOriginalName() ?? $leaveRequest->supporting_document_name,
                    'hod_approval_status' => $leaveRequest->hod_approval_status === 'approved' ? 'approved' : 'not_required',
                    'hr_approval_status' => 'pending',
                    'overall_status' => 'pending_hr',
                    'hr_review_notes' => null,
                    'handover_notes' => $data['handover_notes'] ?? null,
                    'contact_mobile' => $data['contact_mobile'] ?? null,
                    'contact_email' => $data['contact_email'] ?? null,
                    'contact_postal_address' => $data['contact_postal_address'] ?? null,
                ];
            } else {
                $statusUpdate = [
                    'leave_type_id' => $leaveType->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'return_date' => $returnDate,
                    'days_requested' => $days,
                    'sick_full_pay_days' => $sickSplit['full'],
                    'sick_half_pay_days' => $sickSplit['half'],
                    'reason' => $data['reason'],
                    'family_relation' => $data['family_relation'] ?? null,
                    'is_emergency' => ! empty($data['is_emergency']),
                    'medical_certificate_path' => $leaveType->leave_code === 'SICK' ? $certificatePath : $leaveRequest->medical_certificate_path,
                    'supporting_document_path' => $leaveType->leave_code !== 'SICK' ? $certificatePath : $leaveRequest->supporting_document_path,
                    'supporting_document_name' => $certificate?->getClientOriginalName() ?? $leaveRequest->supporting_document_name,
                    'hod_approval_status' => 'pending',
                    'hod_approved_by' => null,
                    'hod_approved_at' => null,
                    'hr_approval_status' => 'not_required',
                    'overall_status' => 'pending_hod',
                    'hr_review_notes' => null,
                    'handover_notes' => $data['handover_notes'] ?? null,
                    'contact_mobile' => $data['contact_mobile'] ?? null,
                    'contact_email' => $data['contact_email'] ?? null,
                    'contact_postal_address' => $data['contact_postal_address'] ?? null,
                ];
            }

            $leaveRequest->update($statusUpdate);

            $leaveRequest->coverages()->delete();
            $this->coverages->assignCoverages($leaveRequest->fresh(), $staff, $coverMap);
            $this->adjustBalance($staff->id, (int) $leaveType->id, $days, 'add_pending');

            $this->auditService->log(
                'hr.leave.resubmitted',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
            );

            $fresh = $leaveRequest->fresh(['leaveType']);
            if ($goToHr) {
                $this->notifyHrOfSubmission($fresh, $staff, resubmitted: true);
            } elseif ($staff->lineManagerIsCeo()) {
                $this->notifyHrOfCeoProxyReview($fresh, $staff, resubmitted: true);
            } else {
                $this->notifyLineManagerOfSubmission($fresh, $staff, resubmitted: true);
            }

            return $leaveRequest->fresh(['leaveType', 'coverages']);
        });
    }

    /**
     * @param  array<int, int>  $coverMap  department_id => cover_staff_id
     */
    public function updateCoveragesByEmployee(LeaveRequest $leaveRequest, Staff $staff, array $coverMap): LeaveRequest
    {
        abort_unless($leaveRequest->staff_id === $staff->id, 403);
        abort_unless($leaveRequest->isCoverageEditableByEmployee(), 422, 'Stand-in appointees can only be changed before your leave starts.');

        return DB::transaction(function () use ($leaveRequest, $staff, $coverMap) {
            $this->coverages->assignCoverages($leaveRequest->fresh(), $staff, $coverMap);

            if ($leaveRequest->overall_status === 'approved') {
                $fresh = $leaveRequest->fresh(['coverages.coverStaff', 'staff']);
                $this->coverages->grantAccessForApprovedLeave($fresh);
            }

            return $leaveRequest->fresh(['leaveType', 'coverages.coverStaff', 'coverages.department']);
        });
    }

    public function cancelByEmployee(LeaveRequest $leaveRequest, Staff $staff, ?string $reason = null): LeaveRequest
    {
        abort_unless($leaveRequest->staff_id === $staff->id, 403);
        abort_unless($leaveRequest->isCancellableByEmployee(), 422, 'This leave request cannot be cancelled.');

        return DB::transaction(function () use ($leaveRequest, $staff, $reason) {
            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $this->adjustBalance(
                $staff->id,
                (int) $leaveRequest->leave_type_id,
                (int) $leaveRequest->days_requested,
                'remove_pending'
            );

            $hodStatus = $leaveRequest->hod_approval_status === 'pending' ? 'cancelled' : $leaveRequest->hod_approval_status;
            $hrStatus = in_array($leaveRequest->hr_approval_status, ['pending', 'not_required'], true)
                ? 'cancelled'
                : $leaveRequest->hr_approval_status;

            $leaveRequest->update([
                'overall_status' => 'cancelled',
                'is_cancelled' => true,
                'cancellation_reason' => $reason,
                'hod_approval_status' => $hodStatus,
                'hr_approval_status' => $hrStatus,
            ]);

            $this->coverages->revokeAccessForLeave($leaveRequest);

            $this->auditService->log(
                'hr.leave.cancelled',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
                $reason,
            );

            return $leaveRequest->fresh(['leaveType']);
        });
    }

    /**
     * HR records leave for an employee (optionally approving immediately).
     */
    public function submitOnBehalfByHr(
        Staff $employee,
        Staff $hrStaff,
        array $data,
        ?UploadedFile $certificate = null,
        bool $approveImmediately = true,
    ): LeaveRequest {
        $leaveRequest = $this->submit($employee, $data, $certificate, skipLineManagerStep: true);

        if (! $approveImmediately) {
            return $leaveRequest;
        }

        return $this->approve($leaveRequest, $hrStaff, [], skipCoverageCheck: true);
    }

    public function approveByLineManager(LeaveRequest $leaveRequest, Staff $manager): LeaveRequest
    {
        $leaveRequest->loadMissing('staff.lineManager', 'leaveType');
        $employee = $leaveRequest->staff;
        abort_unless($employee, 404);

        if ($this->awaitingCeoProxyHrApproval($leaveRequest)) {
            throw new \InvalidArgumentException('This leave request is reviewed by HR on behalf of the CEO.');
        }

        if ((int) ($employee->line_manager_id ?? 0) !== (int) $manager->id) {
            abort(403, 'You are not the line manager for this employee.');
        }

        if ($leaveRequest->overall_status !== 'pending_hod' || $leaveRequest->hod_approval_status !== 'pending') {
            throw new \InvalidArgumentException('This leave request is not awaiting line manager review.');
        }

        return DB::transaction(function () use ($leaveRequest, $manager, $employee) {
            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $leaveRequest->update([
                'hod_approval_status' => 'approved',
                'hod_approved_by' => $manager->id,
                'hod_approved_at' => now(),
                'overall_status' => 'pending_hr',
                'hr_approval_status' => 'pending',
            ]);

            $fresh = $leaveRequest->fresh(['leaveType', 'staff']);
            $this->auditService->log(
                'leave.line_manager.approved',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($fresh),
            );

            $this->notifyHrOfSubmission($fresh, $employee);
            $this->notifyEmployeeLineManagerDecision($fresh, 'approved');

            return $fresh;
        });
    }

    public function approveCeoProxyByHr(LeaveRequest $leaveRequest, Staff $hrStaff): LeaveRequest
    {
        $leaveRequest->loadMissing('staff.lineManager', 'leaveType');
        $employee = $leaveRequest->staff;
        abort_unless($employee, 404);

        if (! $this->awaitingCeoProxyHrApproval($leaveRequest)) {
            throw new \InvalidArgumentException('This leave request is not awaiting HR approval on behalf of the CEO.');
        }

        $ceoStaffId = (int) ($employee->line_manager_id ?? 0);
        abort_unless($ceoStaffId > 0, 422, 'Applicant has no CEO line manager on file.');

        return DB::transaction(function () use ($leaveRequest, $hrStaff, $employee, $ceoStaffId) {
            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $leaveRequest->update([
                'hod_approval_status' => 'approved',
                'hod_approved_by' => $ceoStaffId,
                'hod_approved_at' => now(),
                'overall_status' => 'pending_hr',
                'hr_approval_status' => 'pending',
            ]);

            $fresh = $leaveRequest->fresh(['leaveType', 'staff']);
            $this->auditService->log(
                'leave.line_manager.ceo_proxy_approved',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($fresh),
                sprintf('HR staff #%d acted for CEO line manager.', $hrStaff->id),
            );

            $this->notifyHrOfSubmission($fresh, $employee);
            $this->notifyEmployeeCeoProxyDecision($fresh, 'approved');

            return $fresh;
        });
    }

    public function rejectCeoProxyByHr(LeaveRequest $leaveRequest, Staff $hrStaff, ?string $reason = null): LeaveRequest
    {
        $leaveRequest->loadMissing('staff.lineManager', 'leaveType');
        $employee = $leaveRequest->staff;
        abort_unless($employee, 404);

        if (! $this->awaitingCeoProxyHrApproval($leaveRequest)) {
            throw new \InvalidArgumentException('This leave request is not awaiting HR approval on behalf of the CEO.');
        }

        $ceoStaffId = (int) ($employee->line_manager_id ?? 0);
        abort_unless($ceoStaffId > 0, 422, 'Applicant has no CEO line manager on file.');

        return DB::transaction(function () use ($leaveRequest, $hrStaff, $employee, $ceoStaffId, $reason) {
            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $this->adjustBalance(
                (int) $employee->id,
                (int) $leaveRequest->leave_type_id,
                (int) $leaveRequest->days_requested,
                'remove_pending'
            );

            $leaveRequest->update([
                'hod_approval_status' => 'rejected',
                'hod_approved_by' => $ceoStaffId,
                'hod_approved_at' => now(),
                'overall_status' => 'rejected',
                'hr_approval_status' => 'not_required',
                'cancellation_reason' => $reason,
            ]);

            $this->coverages->revokeAccessForLeave($leaveRequest);

            $this->auditService->log(
                'leave.line_manager.ceo_proxy_rejected',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
                sprintf(
                    'HR staff #%d acted for CEO line manager.%s',
                    $hrStaff->id,
                    $reason ? " Reason: {$reason}" : ''
                ),
            );

            $this->notifyEmployeeCeoProxyDecision($leaveRequest->fresh(['leaveType', 'staff']), 'rejected', $reason);

            return $leaveRequest->fresh(['leaveType', 'staff']);
        });
    }

    public function rejectByLineManager(LeaveRequest $leaveRequest, Staff $manager, ?string $reason = null): LeaveRequest
    {
        $leaveRequest->loadMissing('staff.lineManager', 'leaveType');
        $employee = $leaveRequest->staff;
        abort_unless($employee, 404);

        if ($this->awaitingCeoProxyHrApproval($leaveRequest)) {
            throw new \InvalidArgumentException('This leave request is reviewed by HR on behalf of the CEO.');
        }

        if ((int) ($employee->line_manager_id ?? 0) !== (int) $manager->id) {
            abort(403, 'You are not the line manager for this employee.');
        }

        if ($leaveRequest->overall_status !== 'pending_hod' || $leaveRequest->hod_approval_status !== 'pending') {
            throw new \InvalidArgumentException('This leave request is not awaiting line manager review.');
        }

        return DB::transaction(function () use ($leaveRequest, $manager, $employee, $reason) {
            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $this->adjustBalance(
                (int) $employee->id,
                (int) $leaveRequest->leave_type_id,
                (int) $leaveRequest->days_requested,
                'remove_pending'
            );

            $leaveRequest->update([
                'hod_approval_status' => 'rejected',
                'hod_approved_by' => $manager->id,
                'hod_approved_at' => now(),
                'overall_status' => 'rejected',
                'hr_approval_status' => 'not_required',
                'cancellation_reason' => $reason,
            ]);

            $this->coverages->revokeAccessForLeave($leaveRequest);

            $this->auditService->log(
                'leave.line_manager.rejected',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
                $reason,
            );

            $this->notifyEmployeeLineManagerDecision($leaveRequest->fresh(['leaveType', 'staff']), 'rejected', $reason);

            return $leaveRequest->fresh(['leaveType', 'staff']);
        });
    }

    public function approve(
        LeaveRequest $leaveRequest,
        Staff $hrStaff,
        array $data = [],
        bool $skipCoverageCheck = false,
    ): LeaveRequest {
        return DB::transaction(function () use ($leaveRequest, $hrStaff, $data, $skipCoverageCheck) {
            if ($leaveRequest->overall_status !== 'pending_hr' && ! ($leaveRequest->overall_status === 'returned' && $leaveRequest->hr_approval_status === 'pending')) {
                throw new \InvalidArgumentException('This request is not pending HR approval.');
            }

            if (! $skipCoverageCheck) {
                $this->coverages->assertAllCoveragesAccepted($leaveRequest);
            }

            $oldSnapshot = $this->auditSnapshot($leaveRequest);
            $previousDays = (int) $leaveRequest->days_requested;
            $previousTypeId = (int) $leaveRequest->leave_type_id;
            $leaveType = $leaveRequest->leaveType()->first() ?? LeaveType::find($previousTypeId);

            $startDate = isset($data['start_date']) ? Carbon::parse($data['start_date'])->startOfDay() : $leaveRequest->start_date;
            $endDate = isset($data['end_date']) ? Carbon::parse($data['end_date'])->startOfDay() : $leaveRequest->end_date;
            $days = isset($data['start_date']) || isset($data['end_date'])
                ? $this->calculateDays($startDate, $endDate, $leaveType)
                : (int) $leaveRequest->days_requested;

            $this->adjustBalance($leaveRequest->staff_id, $previousTypeId, $previousDays, 'remove_pending');

            $leaveRequest->update([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'days_requested' => $days,
                'reason' => $data['reason'] ?? $leaveRequest->reason,
                'handover_notes' => $data['handover_notes'] ?? $leaveRequest->handover_notes,
                'hr_approval_status' => 'approved',
                'hr_approved_by' => $hrStaff->id,
                'hr_approved_at' => now(),
                'overall_status' => 'approved',
                'hr_review_notes' => null,
            ]);

            $this->adjustBalance(
                $leaveRequest->staff_id,
                (int) $leaveRequest->leave_type_id,
                $days,
                'add_taken'
            );

            $fresh = $leaveRequest->fresh(['leaveType', 'staff', 'coverages']);
            $this->coverages->grantAccessForApprovedLeave($fresh);
            if ($fresh->staff && strtoupper((string) $fresh->leaveType?->leave_code) === 'SICK') {
                $this->sickPay->recordOnApproval($fresh, $fresh->staff);
            }

            $this->auditService->log(
                'hr.leave.approved',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($fresh),
            );

            $this->notifyEmployeeDecision($fresh, 'approved');

            return $fresh;
        });
    }

    public function reject(LeaveRequest $leaveRequest, Staff $hrStaff, string $reason): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $hrStaff, $reason) {
            if (! in_array($leaveRequest->overall_status, ['pending_hr', 'returned'], true) || $leaveRequest->hr_approval_status !== 'pending') {
                throw new \InvalidArgumentException('This request is not pending HR review.');
            }

            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $this->adjustBalance(
                $leaveRequest->staff_id,
                (int) $leaveRequest->leave_type_id,
                (int) $leaveRequest->days_requested,
                'remove_pending'
            );

            $leaveRequest->update([
                'hr_approval_status' => 'rejected',
                'hr_approved_by' => $hrStaff->id,
                'hr_approved_at' => now(),
                'overall_status' => 'rejected',
                'cancellation_reason' => $reason,
            ]);

            $this->coverages->revokeAccessForLeave($leaveRequest);

            $this->auditService->log(
                'hr.leave.rejected',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
                $reason,
            );

            $this->notifyEmployeeDecision($leaveRequest->fresh(['leaveType', 'staff']), 'rejected', $reason);

            return $leaveRequest->fresh(['leaveType', 'staff']);
        });
    }

    public function returnForChanges(LeaveRequest $leaveRequest, Staff $hrStaff, string $notes): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $hrStaff, $notes) {
            if ($leaveRequest->overall_status !== 'pending_hr' || $leaveRequest->hr_approval_status !== 'pending') {
                throw new \InvalidArgumentException('Only requests awaiting HR review can be returned for changes.');
            }

            $oldSnapshot = $this->auditSnapshot($leaveRequest);

            $this->adjustBalance(
                $leaveRequest->staff_id,
                (int) $leaveRequest->leave_type_id,
                (int) $leaveRequest->days_requested,
                'remove_pending'
            );

            $leaveRequest->update([
                'hr_approval_status' => 'returned',
                'hr_approved_by' => $hrStaff->id,
                'hr_approved_at' => now(),
                'overall_status' => 'returned',
                'hr_review_notes' => $notes,
            ]);

            $this->auditService->log(
                'hr.leave.returned',
                'leave_request',
                $leaveRequest->id,
                $oldSnapshot,
                $this->auditSnapshot($leaveRequest->fresh()),
                $notes,
            );

            $this->notifyEmployeeDecision($leaveRequest->fresh(['leaveType', 'staff']), 'returned', $notes);

            return $leaveRequest->fresh(['leaveType', 'staff']);
        });
    }

    public function calculateDays(Carbon $startDate, Carbon $endDate, ?LeaveType $leaveType = null): int
    {
        $code = $leaveType?->leave_code;
        $usesWorking = $code
            ? $this->catalog->usesWorkingDays((string) $code)
            : ($leaveType?->calculation_type === 'working_days');

        if ($usesWorking) {
            return $this->calculateWorkingDays($startDate, $endDate);
        }

        return $startDate->diffInDays($endDate) + 1;
    }

    private function calculateWorkingDays(Carbon $startDate, Carbon $endDate): int
    {
        $days = 0;
        $holidays = DB::table('public_holidays')
            ->where('is_active', 1)
            ->whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('holiday_date')
            ->all();

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if (! in_array($date->format('Y-m-d'), $holidays, true) && ! $date->isWeekend()) {
                $days++;
            }
        }

        return $days;
    }

    private function generateLeaveNumber(): string
    {
        do {
            $number = 'LV-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (LeaveRequest::query()->where('leave_number', $number)->exists());

        return $number;
    }

    private function storeCertificate(?UploadedFile $certificate): ?string
    {
        if (! $certificate) {
            return null;
        }

        return $this->files->store($certificate, 'leave-certificates', 'local');
    }

    private function adjustBalance(int $staffId, int $leaveTypeId, int $days, string $action): void
    {
        if (! Schema::hasTable('leave_balances') || $days <= 0) {
            return;
        }

        $year = now()->year;
        $balance = DB::table('leave_balances')
            ->where('staff_id', $staffId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('year', $year)
            ->first();

        if (! $balance) {
            $entitled = (int) (LeaveType::query()->find($leaveTypeId)?->days_allowed_per_year ?? 0);

            DB::table('leave_balances')->insert([
                'staff_id' => $staffId,
                'leave_type_id' => $leaveTypeId,
                'year' => $year,
                'entitled_days' => $entitled,
                'days_taken' => 0,
                'days_pending' => 0,
                'balance_days' => $entitled,
                'last_updated' => now()->toDateString(),
                'created_at' => now(),
            ]);

            $balance = DB::table('leave_balances')
                ->where('staff_id', $staffId)
                ->where('leave_type_id', $leaveTypeId)
                ->where('year', $year)
                ->first();
        }

        $pending = (int) $balance->days_pending;
        $taken = (int) $balance->days_taken;
        $entitled = (int) $balance->entitled_days;

        match ($action) {
            'add_pending' => [$pending += $days],
            'remove_pending' => [$pending = max(0, $pending - $days)],
            'add_taken' => [$taken += $days],
            'confirm_taken' => [
                $pending = max(0, $pending - $days),
                $taken += $days,
            ],
            default => null,
        };

        DB::table('leave_balances')
            ->where('id', $balance->id)
            ->update([
                'days_pending' => $pending,
                'days_taken' => $taken,
                'balance_days' => max(0, $entitled + (float) ($balance->carried_forward_days ?? 0) - $taken - $pending),
                'last_updated' => now()->toDateString(),
            ]);
    }

    private function notifyHrOfCeoProxyReview(LeaveRequest $leaveRequest, Staff $staff, bool $resubmitted = false): void
    {
        $userIds = $this->hrNotifierUserIds();
        if ($userIds === []) {
            return;
        }

        $title = $resubmitted
            ? 'Leave resubmitted — CEO line manager step'
            : 'Leave request — approve on behalf of CEO';
        $body = sprintf(
            '%s (%s) %s leave request %s. Your line manager is the CEO; approve or decline this first step in the HR leave inbox, then complete HR final approval.',
            $staff->fullName(),
            $staff->employee_number,
            $resubmitted ? 'resubmitted' : 'submitted',
            $leaveRequest->leave_number,
        );

        $this->notifications->notifyUsers(
            $userIds,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            'normal',
            route('hr.leave.show', $leaveRequest),
        );
    }

    private function notifyEmployeeCeoProxyDecision(LeaveRequest $leaveRequest, string $decision, ?string $notes = null): void
    {
        $employeeUserId = $leaveRequest->staff?->user_id;
        if (! $employeeUserId) {
            return;
        }

        $title = match ($decision) {
            'approved' => 'Line manager step completed (CEO)',
            'rejected' => 'Leave request declined',
            default => 'Leave request updated',
        };

        $body = match ($decision) {
            'approved' => "HR completed the line manager approval on behalf of the CEO for request {$leaveRequest->leave_number}. HR will now complete final review.",
            'rejected' => 'Leave request '.$leaveRequest->leave_number.' was declined during the line manager step (CEO, actioned by HR).'
                .($notes ? " Reason: {$notes}" : ''),
            default => "Your leave request {$leaveRequest->leave_number} was updated.",
        };

        $this->notifications->notifyUser(
            (int) $employeeUserId,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            $decision === 'rejected' ? 'high' : 'normal',
            route('employee.leave.index'),
        );
    }

    private function notifyHrOfSubmission(LeaveRequest $leaveRequest, Staff $staff, bool $resubmitted = false): void
    {
        $userIds = $this->hrNotifierUserIds();
        if ($userIds === []) {
            return;
        }

        $title = $resubmitted ? 'Leave request resubmitted' : 'New leave request';
        $body = sprintf(
            '%s (%s) %s leave request %s for %s-%s (%s days).',
            $staff->fullName(),
            $staff->employee_number,
            $resubmitted ? 'resubmitted' : 'submitted',
            $leaveRequest->leave_number,
            $leaveRequest->start_date->format('d M Y'),
            $leaveRequest->end_date->format('d M Y'),
            number_format((int) $leaveRequest->days_requested)
        );

        $this->notifications->notifyUsers(
            $userIds,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            'normal',
            route('hr.leave.show', $leaveRequest),
        );
    }

    private function notifyLineManagerOfSubmission(LeaveRequest $leaveRequest, Staff $applicant, bool $resubmitted = false): void
    {
        $managerId = (int) ($applicant->line_manager_id ?? 0);
        if ($managerId <= 0) {
            return;
        }

        $manager = Staff::query()->find($managerId);
        $userId = $manager?->user_id;
        if (! $userId) {
            return;
        }

        $title = $resubmitted ? 'Leave request updated' : 'Leave request needs your review';
        $body = sprintf(
            '%s (%s) %s leave request %s for %s–%s (%s days). Approve or reject in My leave.',
            $applicant->fullName(),
            $applicant->employee_number,
            $resubmitted ? 'updated' : 'submitted',
            $leaveRequest->leave_number,
            $leaveRequest->start_date->format('d M Y'),
            $leaveRequest->end_date->format('d M Y'),
            number_format((int) $leaveRequest->days_requested)
        );

        $this->notifications->notifyUser(
            (int) $userId,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            'normal',
            route('employee.leave.review', $leaveRequest),
        );
    }

    private function notifyEmployeeLineManagerDecision(LeaveRequest $leaveRequest, string $decision, ?string $notes = null): void
    {
        $employeeUserId = $leaveRequest->staff?->user_id;
        if (! $employeeUserId) {
            return;
        }

        $title = match ($decision) {
            'approved' => 'Line manager approved your leave request',
            'rejected' => 'Line manager declined your leave request',
            default => 'Leave request updated',
        };

        $body = match ($decision) {
            'approved' => "Your line manager approved leave request {$leaveRequest->leave_number}. It has been sent to HR for final review.",
            'rejected' => 'Your line manager declined leave request '.$leaveRequest->leave_number
                .($notes ? ". Reason: {$notes}" : '.'),
            default => "Your leave request {$leaveRequest->leave_number} was updated.",
        };

        $this->notifications->notifyUser(
            (int) $employeeUserId,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            $decision === 'rejected' ? 'high' : 'normal',
            route('employee.leave.index'),
        );
    }

    private function notifyEmployeeDecision(LeaveRequest $leaveRequest, string $decision, ?string $notes = null): void
    {
        $employeeUserId = $leaveRequest->staff?->user_id;
        if (! $employeeUserId) {
            return;
        }

        $title = match ($decision) {
            'approved' => 'Leave request approved',
            'rejected' => 'Leave request rejected',
            'returned' => 'Leave request returned for changes',
            default => 'Leave request updated',
        };

        $body = match ($decision) {
            'approved' => "Your leave request {$leaveRequest->leave_number} has been approved.",
            'rejected' => "Your leave request {$leaveRequest->leave_number} was rejected. Reason: {$notes}",
            'returned' => "HR returned leave request {$leaveRequest->leave_number} for changes. Notes: {$notes}",
            default => "Your leave request {$leaveRequest->leave_number} was updated.",
        };

        $this->notifications->notifyUser(
            (int) $employeeUserId,
            $title,
            $body,
            'leave_request',
            (string) $leaveRequest->id,
            $decision === 'rejected' ? 'high' : 'normal',
            route('employee.leave.index'),
        );
    }

    /**
     * @return list<int>
     */
    private function hrNotifierUserIds(): array
    {
        return app(RBACService::class)->hrNotifierUserIds(includeExecutives: true);
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSnapshot(LeaveRequest $leaveRequest): array
    {
        return [
            'leave_number' => $leaveRequest->leave_number,
            'staff_id' => $leaveRequest->staff_id,
            'leave_type_id' => $leaveRequest->leave_type_id,
            'start_date' => $leaveRequest->start_date?->toDateString(),
            'end_date' => $leaveRequest->end_date?->toDateString(),
            'days_requested' => (int) $leaveRequest->days_requested,
            'overall_status' => $leaveRequest->overall_status,
        ];
    }

    public function validateMaxDays(LeaveType $leaveType, int $requestedDays, ?Staff $staff = null): void
    {
        $def = $this->catalog->definitionForType($leaveType);
        $normalEntitlement = (int) ($def['days_allowed_per_year'] ?? $leaveType->days_allowed_per_year ?? 0);
        $carryForward = strtoupper((string) $leaveType->leave_code) === 'ANNUAL'
            ? (int) ($def['carry_forward_days'] ?? 10)
            : 0;
        $maxAllowed = $normalEntitlement + $carryForward;

        if ($staff && strtoupper((string) $leaveType->leave_code) === 'ANNUAL') {
            app(LeaveAccrualService::class)->ensureBalancesForStaff($staff);

            $balance = DB::table('leave_balances')
                ->where('staff_id', $staff->id)
                ->where('leave_type_id', $leaveType->id)
                ->where('year', now()->year)
                ->first();
            if ($balance) {
                $available = (float) $balance->entitled_days
                    + (float) ($balance->carried_forward_days ?? 0)
                    - (float) $balance->days_taken
                    - (float) $balance->days_pending;
                $maxAllowed = (int) max(0, floor($available));
            } else {
                $maxAllowed = 0;
            }
        }

        if ($requestedDays > $maxAllowed) {
            throw new \InvalidArgumentException(
                "{$leaveType->leave_name} allows a maximum of {$maxAllowed} day(s). You requested {$requestedDays}."
            );
        }
    }

    /**
     * @param  array<string, mixed>  $def
     */
    private function assertGenderAllowed(Staff $staff, array $def): void
    {
        $restriction = $def['gender_restriction'] ?? 'any';
        $gender = strtolower((string) ($staff->gender ?? ''));

        if ($restriction === 'female_only' && ! in_array($gender, ['female', 'f'], true)) {
            throw new \InvalidArgumentException('This leave type is only available to female staff.');
        }
        if ($restriction === 'male_only' && ! in_array($gender, ['male', 'm'], true)) {
            throw new \InvalidArgumentException('This leave type is only available to male staff.');
        }
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  array<string, mixed>  $data
     */
    private function assertDocumentRequirements(
        LeaveType $leaveType,
        array $def,
        ?UploadedFile $certificate,
        array $data,
        ?LeaveRequest $existing = null
    ): void {
        if (empty($def['requires_document'])) {
            return;
        }

        $hasExisting = $existing && (
            filled($existing->medical_certificate_path) || filled($existing->supporting_document_path)
        );

        if (! $certificate && ! $hasExisting) {
            $label = $def['document_label'] ?? 'Supporting document';
            throw new \InvalidArgumentException($label.' is required for '.$leaveType->leave_name.'.');
        }
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  array<string, mixed>  $data
     */
    private function assertFamilyRelation(LeaveType $leaveType, array $def, array $data): void
    {
        if (empty($def['requires_family_relation'])) {
            return;
        }

        $relation = strtolower(trim((string) ($data['family_relation'] ?? '')));
        $allowed = $this->catalog->familyRelations();
        if (! in_array($relation, $allowed, true)) {
            throw new \InvalidArgumentException(
                'Select the family member (mother, father, child, or spouse) for '.$leaveType->leave_name.'.'
            );
        }
    }

    /**
     * @return array{full: int|null, half: int|null}
     */
    private function sickPaySplit(LeaveType $leaveType, Staff $staff, int $requestedDays): array
    {
        if (strtoupper((string) $leaveType->leave_code) !== 'SICK') {
            return ['full' => null, 'half' => null];
        }

        $year = now()->year;
        $takenFull = (int) LeaveRequest::query()
            ->where('staff_id', $staff->id)
            ->where('leave_type_id', $leaveType->id)
            ->whereYear('start_date', $year)
            ->where('overall_status', 'approved')
            ->sum('sick_full_pay_days');
        $takenHalf = (int) LeaveRequest::query()
            ->where('staff_id', $staff->id)
            ->where('leave_type_id', $leaveType->id)
            ->whereYear('start_date', $year)
            ->where('overall_status', 'approved')
            ->sum('sick_half_pay_days');

        $fullRemaining = max(0, 7 - $takenFull);
        $halfRemaining = max(0, 7 - $takenHalf);

        $full = min($requestedDays, $fullRemaining);
        $half = min(max(0, $requestedDays - $full), $halfRemaining);

        if ($full + $half < $requestedDays) {
            throw new \InvalidArgumentException(
                'Sick leave remaining this year is only '.($fullRemaining + $halfRemaining).' working day(s) (7 full-pay + 7 half-pay).'
            );
        }

        return ['full' => $full, 'half' => $half];
    }
}
