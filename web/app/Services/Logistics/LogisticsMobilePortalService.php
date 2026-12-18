<?php

namespace App\Services\Logistics;

use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class LogisticsMobilePortalService
{
    public function __construct(
        protected LogisticsSidebarNotificationService $sidebarCounts,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        if (! Schema::hasTable('logistics_vehicles')) {
            return [
                'metrics' => [],
                'active_trips' => [],
                'counts' => $this->sidebarCounts->countsFor($user),
            ];
        }

        $staffId = $user->staff_id;

        $activeTrips = LogisticsTripRequest::query()
            ->with(['requester.staff', 'vehicle', 'driver'])
            ->where('status', LogisticsTripRequest::STATUS_ON_TRIP)
            ->when($staffId, fn ($q) => $q->where(function ($inner) use ($staffId, $user) {
                $inner->where('driver_staff_id', $staffId)
                    ->orWhere('requested_by_user_id', $user->id);
            }))
            ->orderByDesc('trip_started_at')
            ->limit(10)
            ->get()
            ->map(fn (LogisticsTripRequest $trip) => $this->serializeTrip($trip))
            ->values()
            ->all();

        return [
            'metrics' => [
                'vehicles_total' => LogisticsVehicle::query()->count(),
                'vehicles_available' => LogisticsVehicle::query()->where('status', 'available')->count(),
                'vehicles_on_trip' => LogisticsVehicle::query()->where('status', 'on_trip')->count(),
                'pending_admin' => LogisticsTripRequest::query()->where('status', LogisticsTripRequest::STATUS_PENDING_ADMIN)->count(),
                'pending_driver' => LogisticsTripRequest::query()
                    ->where('status', LogisticsTripRequest::STATUS_PENDING_DRIVER)
                    ->when($staffId, fn ($q) => $q->where('driver_staff_id', $staffId))
                    ->count(),
                'on_trip' => LogisticsTripRequest::query()->where('status', LogisticsTripRequest::STATUS_ON_TRIP)->count(),
            ],
            'active_trips' => $activeTrips,
            'counts' => $this->sidebarCounts->countsFor($user),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function tripList(User $user, ?string $status = null, int $page = 1, int $perPage = 25): array
    {
        $query = LogisticsTripRequest::query()
            ->with(['requester.staff', 'vehicle', 'driver'])
            ->orderByDesc('created_at');

        $staffId = $user->staff_id;
        if ($staffId) {
            $query->where(function ($inner) use ($staffId, $user) {
                $inner->where('driver_staff_id', $staffId)
                    ->orWhere('requested_by_user_id', $user->id);
            });
        } else {
            $query->where('requested_by_user_id', $user->id);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())->map(fn (LogisticsTripRequest $trip) => $this->serializeTrip($trip))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeTrip(LogisticsTripRequest $trip): array
    {
        $trip->loadMissing(['requester.staff', 'vehicle', 'driver', 'requestingDepartment']);

        return [
            'id' => $trip->id,
            'request_number' => $trip->request_number,
            'status' => $trip->status,
            'status_label' => $trip->statusLabel(),
            'origin' => $trip->origin,
            'destination' => $trip->destination,
            'purpose' => $trip->purpose,
            'estimated_minutes' => $trip->estimated_minutes,
            'preferred_departure_at' => optional($trip->preferred_departure_at)?->toIso8601String(),
            'requester_name' => $trip->requester?->staff?->fullName() ?? $trip->requester?->name,
            'department_name' => $trip->requestingDepartment?->dept_name,
            'vehicle_label' => $trip->vehicle?->displayLabel(),
            'driver_name' => $trip->driver?->fullName(),
            'trip_started_at' => optional($trip->trip_started_at)?->toIso8601String(),
            'completed_at' => optional($trip->completed_at)?->toIso8601String(),
        ];
    }
}