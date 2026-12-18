<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\LogisticsVehicle;
use App\Models\Staff;
use App\Services\Logistics\LogisticsVehicleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function __construct(protected LogisticsVehicleService $vehicles) {}

    public function index(): View
    {
        $vehicles = LogisticsVehicle::query()
            ->with(['assignedDriver', 'attachments'])
            ->orderBy('plate_number')
            ->paginate(25);

        return view('logistics.vehicles.index', compact('vehicles'));
    }

    public function create(): View
    {
        return view('logistics.vehicles.create', [
            'drivers' => $this->driverOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $vehicle = $this->vehicles->create(
            $request->user(),
            $validated,
            $request->file('photos', []) ?? [],
            $request->file('insurance'),
        );

        return redirect()
            ->route('logistics.vehicles.show', $vehicle)
            ->with('status', 'Vehicle registered.');
    }

    public function show(LogisticsVehicle $vehicle): View
    {
        $vehicle->load(['assignedDriver', 'attachments']);

        return view('logistics.vehicles.show', compact('vehicle'));
    }

    public function edit(LogisticsVehicle $vehicle): View
    {
        $vehicle->load(['assignedDriver', 'attachments']);

        return view('logistics.vehicles.edit', [
            'vehicle' => $vehicle,
            'drivers' => $this->driverOptions(),
        ]);
    }

    public function update(Request $request, LogisticsVehicle $vehicle): RedirectResponse
    {
        $validated = $this->validated($request, $vehicle->id);
        $this->vehicles->update(
            $vehicle,
            $validated,
            $request->file('photos', []) ?? [],
            $request->file('insurance'),
        );

        return redirect()
            ->route('logistics.vehicles.show', $vehicle)
            ->with('status', 'Vehicle updated.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        $plateRule = 'required|string|max:32|unique:logistics_vehicles,plate_number';
        if ($ignoreId) {
            $plateRule .= ','.$ignoreId;
        }

        return $request->validate([
            'plate_number' => $plateRule,
            'make' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'max:80'],
            'year_manufactured' => ['nullable', 'integer', 'min:1980', 'max:2100'],
            'status' => ['nullable', 'in:available,on_trip,inactive'],
            'assigned_driver_staff_id' => ['nullable', 'exists:staff,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
            'insurance' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:15360'],
        ]);
    }

    protected function driverOptions()
    {
        return Staff::query()
            ->where('employment_status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(200)
            ->get(['id', 'first_name', 'last_name', 'employee_number']);
    }
}