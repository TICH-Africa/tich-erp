<?php

namespace App\Http\Controllers\Logistics;

use App\Http\Controllers\Controller;
use App\Services\Logistics\LogisticsSidebarNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SidebarNotificationController extends Controller
{
    public function __invoke(Request $request, LogisticsSidebarNotificationService $service): JsonResponse
    {
        return response()->json([
            'counts' => $service->countsFor($request->user()),
        ]);
    }
}