<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use App\Services\MobileAppReleaseRequirementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rejects API calls from the Flutter app when ICT has published a higher build.
 * Legacy installs that omit X-TICH-App-Build count as build 0 and are blocked too.
 */
class EnforceMobileAppMinimumBuild
{
    public function __construct(
        protected AuthService $authService,
        protected MobileAppReleaseRequirementService $requirementService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->requirementService->enforcementEnabled()) {
            return $next($request);
        }

        if (! $this->authService->isMobileClient($request)) {
            return $next($request);
        }

        if ($request->is('api/mobile-app/requirement')) {
            return $next($request);
        }

        if (! $this->requirementService->updateRequired($request)) {
            return $next($request);
        }

        return response()->json(
            $this->requirementService->blockedJsonBody($request),
            426,
        );
    }
}