<?php

namespace App\Services\Logistics;

use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Models\Staff;
use App\Models\User;
use App\Services\Logistics\LogisticsNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LogisticsTripRequestService
{
    public function __construct(
        protected LogisticsNotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $requester, array $data): LogisticsTripRequest
    {
        $departmentId = $data['requesting_department_id'] ?? $requester->staff?->department_id;

        $trip = LogisticsTripRequest::query()->create([
            'request_number' => LogisticsTripRequest::generateRequestNumber(),
            'requested_by_user_id' => $requester->id,
            'requesting_department_id' => $departmentId,
            'origin' => $data['origin'],
            'destination' => $data['destination'],
            'purpose' => $data['purpose'],
            'estimated_minutes' => $data['estimated_minutes'] ?? null,
            'preferred_departure_at' => $data['preferred_departure_at'] ?? null,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'status' => LogisticsTripRequest::STATUS_PENDING_ADMIN,
        ]);

        if ($trip->vehicle_id) {
            $vehicle = LogisticsVehicle::query()->find($trip->vehicle_id);
            if ($vehicle?->assigned_driver_staff_id) {
                $trip->update(['driver_staff_id' => $vehicle->assigned_driver_staff_id]);
            }
        }

        $this->notifications->tripSubmitted($trip);

        return $trip->fresh(['requester.staff', 'requestingDepartment', 'vehicle.assignedDriver']);
    }

    public function adminApprove(User $reviewer, LogisticsTripRequest $trip, int $vehicleId): LogisticsTripRequest
    {
        if ($trip->status !== LogisticsTripRequest::STATUS_PENDING_ADMIN) {
            throw ValidationException::withMessages(['trip' => 'This request is not waiting for admin approval.']);
        }

        $vehicle = LogisticsVehicle::query()->findOrFail($vehicleId);
        if (! $vehicle->isAvailable()) {
            throw ValidationException::withMessages(['vehicle_id' => 'That vehicle is not available.']);
        }

        if (! $vehicle->assigned_driver_staff_id) {
            throw ValidationException::withMessages(['vehicle_id' => 'Assign a driver to this vehicle before approving the trip.']);
        }

        $trip->update([
            'vehicle_id' => $vehicle->id,
            'driver_staff_id' => $vehicle->assigned_driver_staff_id,
            'status' => LogisticsTripRequest::STATUS_PENDING_DRIVER,
            'admin_reviewed_by_user_id' => $reviewer->id,
            'admin_reviewed_at' => now(),
            'admin_rejection_reason' => null,
        ]);

        $this->notifications->tripAdminApproved($trip->fresh());

        return $trip->fresh(['requester.staff', 'vehicle.assignedDriver', 'driver']);
    }

    public function adminReject(User $reviewer, LogisticsTripRequest $trip, string $reason): LogisticsTripRequest
    {
        if ($trip->status !== LogisticsTripRequest::STATUS_PENDING_ADMIN) {
            throw ValidationException::withMessages(['trip' => 'This request is not waiting for admin approval.']);
        }

        $trip->update([
            'status' => LogisticsTripRequest::STATUS_REJECTED_ADMIN,
            'admin_reviewed_by_user_id' => $reviewer->id,
            'admin_reviewed_at' => now(),
            'admin_rejection_reason' => $reason,
        ]);

        $this->notifications->tripAdminRejected($trip->fresh());

        return $trip;
    }

    public function driverApprove(User $driverUser, LogisticsTripRequest $trip): LogisticsTripRequest
    {
        if ($trip->status !== LogisticsTripRequest::STATUS_PENDING_DRIVER) {
            throw ValidationException::withMessages(['trip' => 'This request is not waiting for driver approval.']);
        }

        $this->assertDriverForTrip($driverUser, $trip);

        return DB::transaction(function () use ($driverUser, $trip) {
            $vehicle = $trip->vehicle;
            if (! $vehicle || ! $vehicle->isAvailable()) {
                throw ValidationException::withMessages(['vehicle' => 'The assigned vehicle is no longer available.']);
            }

            $trip->update([
                'status' => LogisticsTripRequest::STATUS_ON_TRIP,
                'driver_reviewed_by_user_id' => $driverUser->id,
                'driver_reviewed_at' => now(),
                'trip_started_at' => now(),
                'driver_rejection_reason' => null,
            ]);

            $vehicle->update(['status' => 'on_trip']);

            $this->notifications->tripDriverApproved($trip->fresh());

            return $trip->fresh(['requester', 'vehicle', 'driver']);
        });
    }

    public function driverReject(User $driverUser, LogisticsTripRequest $trip, string $reason): LogisticsTripRequest
    {
        if ($trip->status !== LogisticsTripRequest::STATUS_PENDING_DRIVER) {
            throw ValidationException::withMessages(['trip' => 'This request is not waiting for driver approval.']);
        }

        $this->assertDriverForTrip($driverUser, $trip);

        $trip->update([
            'status' => LogisticsTripRequest::STATUS_REJECTED_DRIVER,
            'driver_reviewed_by_user_id' => $driverUser->id,
            'driver_reviewed_at' => now(),
            'driver_rejection_reason' => $reason,
        ]);

        $this->notifications->tripDriverRejected($trip->fresh());

        return $trip;
    }

    public function completeTrip(User $driverUser, LogisticsTripRequest $trip, ?string $notes = null): LogisticsTripRequest
    {
        if ($trip->status !== LogisticsTripRequest::STATUS_ON_TRIP) {
            throw ValidationException::withMessages(['trip' => 'Only active trips can be completed.']);
        }

        $this->assertDriverForTrip($driverUser, $trip);

        return DB::transaction(function () use ($trip, $notes) {
            $trip->update([
                'status' => LogisticsTripRequest::STATUS_COMPLETED,
                'completed_at' => now(),
                'completion_notes' => $notes,
            ]);

            $trip->vehicle?->update(['status' => 'available']);

            $this->notifications->tripCompleted($trip->fresh());

            return $trip;
        });
    }

    public function cancel(User $requester, LogisticsTripRequest $trip): LogisticsTripRequest
    {
        if ((int) $trip->requested_by_user_id !== (int) $requester->id) {
            abort(403);
        }

        if (! in_array($trip->status, [
            LogisticsTripRequest::STATUS_PENDING_ADMIN,
            LogisticsTripRequest::STATUS_PENDING_DRIVER,
        ], true)) {
            throw ValidationException::withMessages(['trip' => 'This trip can no longer be cancelled.']);
        }

        $trip->update(['status' => LogisticsTripRequest::STATUS_CANCELLED]);

        return $trip;
    }

    protected function assertDriverForTrip(User $driverUser, LogisticsTripRequest $trip): void
    {
        $staffId = $driverUser->staff_id;
        if (! $staffId || (int) $trip->driver_staff_id !== (int) $staffId) {
            abort(403, 'Only the assigned driver can action this trip.');
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function administrationApprovers(): \Illuminate\Support\Collection
    {
        return User::query()
            ->whereHas('staff.department', fn ($q) => $q->where('dept_code', 'ADM'))
            ->where(function ($query) {
                $query->whereIn('user_type', [\App\Support\UserType::ADMIN, \App\Support\UserType::SUPER_ADMIN]);
            })
            ->orWhereHas('roles', fn ($q) => $q->whereIn('role_name', ['Chief Institution Administrator', 'Super Admin']))
            ->limit(50)
            ->get();
    }
}