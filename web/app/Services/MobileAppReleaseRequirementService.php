<?php

namespace App\Services;

use App\Models\MobileAppRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MobileAppReleaseRequirementService
{
    public function enforcementEnabled(): bool
    {
        return (bool) config('mobile_app.enforce_minimum_build', false);
    }

    public function resolvePlatform(Request $request): string
    {
        $raw = strtolower(trim((string) $request->header('X-TICH-App-Platform', '')));
        if (in_array($raw, [MobileAppRelease::PLATFORM_ANDROID, MobileAppRelease::PLATFORM_IOS], true)) {
            return $raw;
        }

        return MobileAppRelease::PLATFORM_ANDROID;
    }

    public function installedBuildFromRequest(Request $request): int
    {
        $raw = trim((string) $request->header('X-TICH-App-Build', ''));
        if ($raw === '') {
            return 0;
        }

        if (is_numeric($raw)) {
            return max(0, (int) $raw);
        }

        return 0;
    }

    public function currentReleaseForPlatform(string $platform): ?MobileAppRelease
    {
        if (! Schema::hasTable('mobile_app_releases')) {
            return null;
        }

        return MobileAppRelease::currentForPlatform($platform);
    }

    /**
     * @return array{
     *     platform: string,
     *     version_label: string,
     *     build_number: int,
     *     download_page_url: string,
     *     download_direct_url: string,
     *     release_notes: ?string,
     * }|null
     */
    public function requirementPayloadForPlatform(string $platform): ?array
    {
        $release = $this->currentReleaseForPlatform($platform);
        if ($release === null || $release->build_number === null || $release->build_number < 1) {
            return null;
        }

        return [
            'platform' => $platform,
            'version_label' => $release->version_label,
            'build_number' => (int) $release->build_number,
            'download_page_url' => route('mobile-app.index'),
            'download_direct_url' => route('mobile-app.download', $platform),
            'release_notes' => $release->release_notes,
        ];
    }

    public function updateRequired(Request $request, ?string $platform = null): bool
    {
        $platform ??= $this->resolvePlatform($request);
        $requirement = $this->requirementPayloadForPlatform($platform);
        if ($requirement === null) {
            return false;
        }

        $installed = $this->installedBuildFromRequest($request);

        return $installed < $requirement['build_number'];
    }

    /**
     * @return array<string, mixed>
     */
    public function blockedJsonBody(Request $request, ?string $platform = null): array
    {
        $platform ??= $this->resolvePlatform($request);
        $requirement = $this->requirementPayloadForPlatform($platform);
        $requiredBuild = $requirement['build_number'] ?? 0;
        $versionLabel = $requirement['version_label'] ?? '';
        $pageUrl = $requirement['download_page_url'] ?? route('mobile-app.index');

        return [
            'message' => "Update required. Install TICH Mobile {$versionLabel} (build {$requiredBuild}) from {$pageUrl} to continue.",
            'code' => 'mobile_app_update_required',
            'mobile_app_update_required' => true,
            'required_build_number' => $requiredBuild,
            'required_version_label' => $versionLabel,
            'installed_build_number' => $this->installedBuildFromRequest($request),
            'download_page_url' => $pageUrl,
            'download_direct_url' => $requirement['download_direct_url'] ?? route('mobile-app.download', $platform),
            'release_notes' => $requirement['release_notes'] ?? null,
        ];
    }
}