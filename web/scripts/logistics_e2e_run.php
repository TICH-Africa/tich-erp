<?php

/**
 * Headless logistics happy-path (create vehicle → request → admin approve → driver approve → complete).
 * Run: php scripts/logistics_e2e_run.php
 */

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\LogisticsTripRequest;
use App\Models\LogisticsVehicle;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\Logistics\LogisticsTripRequestService;
use App\Services\Logistics\LogisticsVehicleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

function step(string $label): void
{
    echo "\n=== {$label} ===\n";
}

function fail(Throwable $e): void
{
    fwrite(STDERR, 'ERROR: '.$e->getMessage()."\n");
    fwrite(STDERR, $e->getTraceAsString()."\n");
    exit(1);
}

try {
    $logisticsUser = User::query()->where('email', 'osumbaevans21@gmail.com')->firstOrFail();
    $requester = User::query()->where('email', 'registrar@tich.ac.ke')->firstOrFail();
    $adminUser = User::query()->where('email', 'lucy.wambui@tich.africa')->first()
        ?? User::query()->where('email', 'erp@tich.africa')->firstOrFail();

    $driverRole = Role::query()->where('role_name', 'Driver')->firstOrFail();

    $driverStaff = Staff::query()
        ->where('employment_status', 'active')
        ->whereNotNull('user_id')
        ->where('id', '!=', $requester->staff_id)
        ->first();

    if (! $driverStaff) {
        $driverStaff = Staff::query()->where('employment_status', 'active')->whereNotNull('user_id')->firstOrFail();
    }

    $driverUser = User::query()->findOrFail($driverStaff->user_id);

    DB::table('user_roles')->updateOrInsert(
        ['user_id' => $driverUser->id, 'role_id' => $driverRole->id],
        ['department_id' => $driverStaff->department_id, 'campus_id' => $driverStaff->campus_id]
    );

    echo "Actors: logistics={$logisticsUser->email}, requester={$requester->email}, admin={$adminUser->email}, driver={$driverUser->email} (staff {$driverStaff->id})\n";

    $vehicleService = app(LogisticsVehicleService::class);
    $tripService = app(LogisticsTripRequestService::class);

    step('Create vehicle');
    $plate = 'TST '.substr((string) time(), -4);
    $vehicle = $vehicleService->create($logisticsUser, [
        'plate_number' => $plate,
        'make' => 'Toyota',
        'model' => 'Corolla',
        'color' => 'White',
        'year_manufactured' => 2020,
        'assigned_driver_staff_id' => $driverStaff->id,
        'notes' => 'E2E probe',
    ]);
    echo "Vehicle #{$vehicle->id} {$vehicle->plate_number} status={$vehicle->status}\n";

    step('Employee trip request');
    $trip = $tripService->create($requester, [
        'origin' => 'Main campus',
        'destination' => 'Nairobi CBD',
        'purpose' => 'E2E logistics test',
        'estimated_minutes' => 120,
        'vehicle_id' => $vehicle->id,
    ]);
    echo "Trip #{$trip->id} {$trip->request_number} status={$trip->status}\n";

    step('Admin approve');
    $trip = $tripService->adminApprove($adminUser, $trip->fresh(), $vehicle->id);
    echo "Trip status={$trip->status} driver_staff_id={$trip->driver_staff_id}\n";

    step('Driver approve');
    $trip = $tripService->driverApprove($driverUser, $trip->fresh());
    $vehicle->refresh();
    echo "Trip status={$trip->status} vehicle status={$vehicle->status}\n";

    step('Driver complete');
    $trip = $tripService->completeTrip($driverUser, $trip->fresh(), 'Back on yard.');
    $vehicle->refresh();
    echo "Trip status={$trip->status} vehicle status={$vehicle->status}\n";

    step('Web pages (GET smoke)');
    $pages = [
        ['osumbaevans21@gmail.com', '/logistics/vehicles/create'],
        ['osumbaevans21@gmail.com', '/logistics/vehicles/'.$vehicle->id],
        ['registrar@tich.ac.ke', '/employee/logistics/trip-requests/create'],
        ['registrar@tich.ac.ke', '/employee/logistics/trip-requests/'.$trip->id],
        ['lucy.wambui@tich.africa', '/administration/logistics/trip-requests/'.$trip->id],
        ['grace.wanjiru@tich.africa', '/logistics/trip-requests/'.$trip->id],
    ];

    foreach ($pages as [$email, $path]) {
        $user = User::query()->where('email', $email)->firstOrFail();
        Auth::login($user);
        $response = app()->handle(Request::create($path, 'GET'));
        $status = $response->getStatusCode();
        echo "{$email} GET {$path} => {$status}\n";
        if ($status >= 500) {
            throw new RuntimeException("Server error on {$path}: ".substr((string) $response->getContent(), 0, 500));
        }
        if ($status >= 400) {
            throw new RuntimeException("HTTP {$status} on {$path} for {$email}");
        }
    }

    echo "\nOK — full logistics flow completed (services + web pages).\n";
} catch (Throwable $e) {
    fail($e);
}