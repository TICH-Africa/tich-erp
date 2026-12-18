<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Services\Logistics\LogisticsTripRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogisticsTripRequestController extends Controller
{
    public function __construct(protected LogisticsTripRequestService $trips) {}

    public function index(): View
    {
        $trips = LogisticsTripRequest::query()
            ->with(['requester.staff', 'requestingDepartment', 'vehicle'])
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('administration.logistics.trip-requests.index', compact('trips'));
    }

    public function show(LogisticsTripRequest $tripRequest): View
    {
        $tripRequest->load(['requester.staff.department', 'requestingDepartment', 'vehicle.assignedDriver', 'driver']);

        return view('administration.logistics.trip-requests.show', [
            'trip' => $tripRequest,
            'vehicles' => LogisticsVehicle::query()->orderBy('plate_number')->get(),
        ]);
    }

    public function approve(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:logistics_vehicles,id'],
        ]);

        $this->trips->adminApprove($request->user(), $tripRequest, (int) $validated['vehicle_id']);

        return back()->with('status', 'Approved. Waiting for the driver to confirm.');
    }

    public function reject(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->trips->adminReject($request->user(), $tripRequest, $validated['reason']);

        return back()->with('status', 'Request declined.');
    }
}