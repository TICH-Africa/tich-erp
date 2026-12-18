<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Services\Logistics\LogisticsTripRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeLogisticsTripRequestController extends Controller
{
    public function __construct(protected LogisticsTripRequestService $trips) {}

    public function index(Request $request): View
    {
        $trips = LogisticsTripRequest::query()
            ->where('requested_by_user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('employee.logistics.trip-requests.index', compact('trips'));
    }

    public function create(Request $request): View
    {
        return view('employee.logistics.trip-requests.create', [
            'departments' => Department::query()->where('is_active', true)->orderBy('dept_name')->get(['id', 'dept_name', 'dept_code']),
            'vehicles' => LogisticsVehicle::query()->where('status', 'available')->orderBy('plate_number')->get(),
            'defaultDepartmentId' => $request->user()->staff?->department_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'requesting_department_id' => ['nullable', 'exists:departments,id'],
            'vehicle_id' => ['nullable', 'exists:logistics_vehicles,id'],
            'origin' => ['required', 'string', 'max:500'],
            'destination' => ['required', 'string', 'max:500'],
            'purpose' => ['required', 'string', 'max:4000'],
            'estimated_minutes' => ['nullable', 'integer', 'min:15', 'max:10080'],
            'preferred_departure_at' => ['nullable', 'date'],
        ]);

        $trip = $this->trips->create($request->user(), $validated);

        return redirect()
            ->route('employee.logistics.trip-requests.show', $trip)
            ->with('status', 'Vehicle request submitted. Administration will review it first.');
    }

    public function show(Request $request, LogisticsTripRequest $tripRequest): View
    {
        abort_unless((int) $tripRequest->requested_by_user_id === (int) $request->user()->id, 403);
        $tripRequest->load(['requestingDepartment', 'vehicle.assignedDriver', 'driver']);

        return view('employee.logistics.trip-requests.show', ['trip' => $tripRequest]);
    }

    public function cancel(Request $request, LogisticsTripRequest $tripRequest): RedirectResponse
    {
        $this->trips->cancel($request->user(), $tripRequest);

        return redirect()
            ->route('employee.logistics.trip-requests.index')
            ->with('status', 'Request cancelled.');
    }
}