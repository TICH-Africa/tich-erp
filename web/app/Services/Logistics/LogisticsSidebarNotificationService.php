<?php

namespace App\Services\Logistics;

use App\Models\LogisticsTripRequest;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class LogisticsSidebarNotificationService
{
    /** @var list<string> */
    public const MENU_KEYS = [
        'trip_requests.pending_driver',
    ];

    /**
     * @param  array<string, int>  $counts
     * @return array<string, string|null>
     */
    public function formattedCounts(array $counts): array
    {
        $labels = [];
        foreach ($counts as $key => $value) {
            $labels[$key] = $value > 0 ? (string) $value : null;
        }

        return $labels;
    }

    /**
     * @return array<string, int>
     */
    public function countsFor(User $user): array
    {
        if (! Schema::hasTable('logistics_trip_requests')) {
            return [
                'trip_requests.pending_admin' => 0,
                'trip_requests.pending_driver' => 0,
                'trip_requests.on_trip' => 0,
            ];
        }

        $staffId = $user->staff_id;

        $pendingAdmin = LogisticsTripRequest::query()
            ->where('status', LogisticsTripRequest::STATUS_PENDING_ADMIN)
            ->count();

        $pendingDriverQuery = LogisticsTripRequest::query()
            ->where('status', LogisticsTripRequest::STATUS_PENDING_DRIVER);

        if ($staffId) {
            $pendingDriverQuery->where('driver_staff_id', $staffId);
        } else {
            $pendingDriverQuery->whereRaw('1 = 0');
        }

        $onTripQuery = LogisticsTripRequest::query()
            ->where('status', LogisticsTripRequest::STATUS_ON_TRIP);

        if ($staffId) {
            $onTripQuery->where('driver_staff_id', $staffId);
        }

        return [
            'trip_requests.pending_admin' => $pendingAdmin,
            'trip_requests.pending_driver' => $pendingDriverQuery->count(),
            'trip_requests.on_trip' => $onTripQuery->count(),
        ];
    }
}