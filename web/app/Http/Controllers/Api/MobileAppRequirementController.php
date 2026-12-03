<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobileAppRelease;
use App\Services\MobileAppReleaseRequirementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public version check for sideload / direct-download installs (ICT publishes on /mobile-app).
 */
class MobileAppRequirementController extends Controller
{
    public function __construct(protected MobileAppReleaseRequirementService $requirementService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $platform = strtolower((string) $request->query('platform', MobileAppRelease::PLATFORM_ANDROID));
        if (! in_array($platform, [MobileAppRelease::PLATFORM_ANDROID, MobileAppRelease::PLATFORM_IOS], true)) {
            return response()->json(['available' => false]);
        }

        $requirement = $this->requirementService->requirementPayloadForPlatform($platform);
        if ($requirement === null) {
            return response()->json(['available' => false]);
        }

        return response()->json([
            'available' => true,
            ...$requirement,
        ]);
    }
}