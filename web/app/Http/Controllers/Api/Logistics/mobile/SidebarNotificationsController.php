<?php

namespace App\Http\Controllers\Api\Logistics\mobile;

use App\Http\Controllers\Controller;
use App\Services\Logistics\LogisticsSidebarNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SidebarNotificationsController extends Controller
{
    public function __invoke(Request $request, LogisticsSidebarNotificationService $notifications): JsonResponse
    {
        $counts = $notifications->countsFor($request->user());

        return response()->json([
            'counts' => $counts,
            'labels' => $notifications->formattedCounts($counts),
        ]);
    }
}