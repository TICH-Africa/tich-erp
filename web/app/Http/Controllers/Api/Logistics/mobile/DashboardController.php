<?php

namespace App\Http\Controllers\Api\Logistics\mobile;

use App\Http\Controllers\Controller;
use App\Services\Logistics\LogisticsMobilePortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected LogisticsMobilePortalService $portal,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        return response()->json($this->portal->dashboard($request->user()));
    }
}