<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Services\Logistics\LogisticsTripRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripRequestController extends Controller
{
    public function __construct(protected LogisticsTripRequestService $trips) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $query = LogisticsTripRequest::query()
            ->with(['requester.staff', 'requestingDepartment', 'vehicle', 'driver'])
            ->orderByDesc('created_at');

        if ($status !== '') {
            $query->where('status', $status);
        }

        return view('logistics.trip-requests.index', [
            'trips' => $query->paginate(25)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(LogisticsTripRequest $tripRequest): View
    {
        $tripRequest->load(['requester.staff.department', 'requestingDepartment', 'vehicle.assignedDriver', 'driver']);

        return view('logistics.trip-requests.show', [
            'trip' => $tripRequest,
            'vehicles' => LogisticsVehicle::query()->where('status', 'available')->orderBy('plate_number')->get(),
        ]);
    }

    public function driverApprove(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $this->trips->driverApprove($request->user(), $tripRequest);

        return back()->with('status', 'Trip approved. Vehicle is now on trip.');
    }

    public function driverReject(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->trips->driverReject($request->user(), $tripRequest, $validated['reason']);

        return back()->with('status', 'Trip declined.');
    }

    public function complete(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $validated = $request->validate(['completion_notes' => ['nullable', 'string', 'max:2000']]);
        $this->trips->completeTrip($request->user(), $tripRequest, $validated['completion_notes'] ?? null);

        return back()->with('status', 'Trip marked complete. Vehicle is available again.');
    }
}