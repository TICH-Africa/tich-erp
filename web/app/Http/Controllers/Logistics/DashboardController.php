<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stats = [
            'vehicles_total' => Schema::hasTable('logistics_vehicles') ? LogisticsVehicle::query()->count() : 0,
            'vehicles_available' => Schema::hasTable('logistics_vehicles')
                ? LogisticsVehicle::query()->where('status', 'available')->count()
                : 0,
            'vehicles_on_trip' => Schema::hasTable('logistics_vehicles')
                ? LogisticsVehicle::query()->where('status', 'on_trip')->count()
                : 0,
            'pending_admin' => Schema::hasTable('logistics_trip_requests')
                ? LogisticsTripRequest::query()->where('status', LogisticsTripRequest::STATUS_PENDING_ADMIN)->count()
                : 0,
            'pending_driver' => Schema::hasTable('logistics_trip_requests')
                ? LogisticsTripRequest::query()->where('status', LogisticsTripRequest::STATUS_PENDING_DRIVER)->count()
                : 0,
            'on_trip' => Schema::hasTable('logistics_trip_requests')
                ? LogisticsTripRequest::query()->where('status', LogisticsTripRequest::STATUS_ON_TRIP)->count()
                : 0,
        ];

        $activeTrips = Schema::hasTable('logistics_trip_requests')
            ? LogisticsTripRequest::query()
                ->with(['requester.staff', 'vehicle', 'driver'])
                ->where('status', LogisticsTripRequest::STATUS_ON_TRIP)
                ->orderByDesc('trip_started_at')
                ->limit(12)
                ->get()
            : collect();

        return view('logistics.dashboard', [
            'stats' => $stats,
            'activeTrips' => $activeTrips,
        ]);
    }
}