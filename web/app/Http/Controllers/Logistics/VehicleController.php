<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Models\LogisticsVehicle;
use App\Models\Staff;
use App\Services\Logistics\LogisticsVehicleService;
use App\Support\VehiclePlateNumber;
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
            'drivers' => $this->driverOptions($vehicle->assigned_driver_staff_id),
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
        $request->merge([
            'plate_number' => VehiclePlateNumber::normalize((string) $request->input('plate_number', '')),
        ]);

        $plateRules = ['required', 'string', 'regex:'.VehiclePlateNumber::VALIDATION_REGEX];
        $plateUnique = 'unique:logistics_vehicles,plate_number';
        if ($ignoreId) {
            $plateUnique .= ','.$ignoreId;
        }
        $plateRules[] = $plateUnique;

        $currentAssignedDriverId = $ignoreId
            ? LogisticsVehicle::query()->whereKey($ignoreId)->value('assigned_driver_staff_id')
            : null;

        return $request->validate([
            'plate_number' => $plateRules,
            'make' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'color' => ['nullable', 'string', 'max:80'],
            'year_manufactured' => ['nullable', 'integer', 'min:1980', 'max:2100'],
            'assigned_driver_staff_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($currentAssignedDriverId) {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if ($currentAssignedDriverId && (int) $value === (int) $currentAssignedDriverId) {
                        return;
                    }
                    $isDriver = Staff::query()
                        ->where('id', $value)
                        ->where('employment_status', 'active')
                        ->whereHas('user.roles', fn ($role) => $role->where('role_name', 'Driver'))
                        ->exists();
                    if (! $isDriver) {
                        $fail('The selected driver must hold the Driver role.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:10240'],
            'insurance' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp,pdf', 'max:15360'],
        ], [
            'plate_number.regex' => 'Plate number must be 3 characters, a space, then 3 to 4 characters (e.g. KAA 123A).',
        ]);
    }

    protected function driverOptions(?int $alwaysIncludeStaffId = null)
    {
        return Staff::query()
            ->where('employment_status', 'active')
            ->where(function ($query) use ($alwaysIncludeStaffId) {
                $query->whereHas('user.roles', fn ($role) => $role->where('role_name', 'Driver'));
                if ($alwaysIncludeStaffId) {
                    $query->orWhere('id', $alwaysIncludeStaffId);
                }
            })
            ->orderBy('first_name')
            ->orderBy('surname')
            ->limit(200)
            ->get(['id', 'first_name', 'middle_name', 'surname', 'title', 'employee_number', 'primary_email']);
    }
}