<?php

namespace App\Http\Controllers\Api\Logistics\mobile;

use App\Http\Controllers\Controller;
use App\Models\LogisticsTripRequest;
use App\Services\Logistics\LogisticsMobilePortalService;
use App\Services\Logistics\LogisticsTripRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripRequestsController extends Controller
{
    public function __construct(
        protected LogisticsMobilePortalService $portal,
        protected LogisticsTripRequestService $trips,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->string('status')->toString() ?: null;
        $page = max(1, $request->integer('page', 1));
        $perPage = min(50, max(10, $request->integer('per_page', 25)));

        return response()->json($this->portal->tripList($request->user(), $status, $page, $perPage));
    }

    public function show(LogisticsTripRequest $tripRequest): JsonResponse
    {
        return response()->json([
            'trip' => $this->portal->serializeTrip($tripRequest),
        ]);
    }

    public function driverApprove(Request $request, LogisticsTripRequest $tripRequest): JsonResponse
    {
        $trip = $this->trips->driverApprove($request->user(), $tripRequest);

        return response()->json([
            'trip' => $this->portal->serializeTrip($trip),
            'message' => 'Trip approved. Vehicle is now on trip.',
        ]);
    }

    public function complete(Request $request, LogisticsTripRequest $tripRequest): JsonResponse
    {
        $validated = $request->validate(['completion_notes' => ['nullable', 'string', 'max:2000']]);
        $trip = $this->trips->completeTrip($request->user(), $tripRequest, $validated['completion_notes'] ?? null);

        return response()->json([
            'trip' => $this->portal->serializeTrip($trip),
            'message' => 'Trip marked complete.',
        ]);
    }
}