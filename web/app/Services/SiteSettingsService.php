<?php

namespace App\Services;

use App\Models\Site\ContactChannel;
use App\Models\Site\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SiteSettingsService
{
    /** @var array<string, string|null>|null */
    private ?array $cache = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $settings = $this->allKeyed();

        return $settings[$key] ?? $default;
    }

    /**
     * @return array<string, string|null>
     */
    public function allKeyed(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        if (! $this->hasTable('site_settings')) {
            return $this->cache = [];
        }

        $this->cache = SiteSetting::query()
            ->where('is_active', 1)
            ->pluck('setting_value', 'setting_key')
            ->all();

        return $this->cache;
    }

    public function set(string $key, ?string $value, ?int $userId = null, array $meta = []): SiteSetting
    {
        $setting = SiteSetting::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $value,
                'value_type' => $meta['value_type'] ?? 'string',
                'group_name' => $meta['group_name'] ?? 'general',
                'label' => $meta['label'] ?? null,
                'description' => $meta['description'] ?? null,
                'is_public' => $meta['is_public'] ?? 1,
                'is_active' => 1,
                'updated_by' => $userId,
                'updated_at' => now(),
            ]
        );

        $this->cache = null;

        return $setting;
    }

    /**
     * @return array<string, mixed>
     */
    public function siteMeta(): array
    {
        $defaults = config('tich-navigation.site', []);

        $shortName = $this->get('site.short_name', $defaults['short_name'] ?? 'TICH in Africa');
        $tagline = $this->get('site.tagline', $defaults['tagline'] ?? '');
        $logoPath = $this->get('site.logo_path');
        $ogImagePath = $this->get('site.og_image_path') ?: $logoPath;
        $metaDescription = $this->get(
            'site.meta_description',
            $this->get('site.tagline', $defaults['tagline'] ?? '')
        );
        $logoUrl = $this->resolvedLogoUrl($logoPath);
        $ogImageUrl = $this->resolvedPublicAssetUrl($ogImagePath) ?? $logoUrl;
        $publicBackgroundPath = trim((string) $this->get('site.public_section_background_path'));
        $publicBackgroundUrl = $this->resolvedPublicAssetUrl($publicBackgroundPath)
            ?: \App\Support\PublicAsset::url('images/graduation-parade-background.webp');
        $publicOverlayColor = strtolower(trim((string) ($this->get('site.public_section_overlay_color') ?: '#0a527c')));
        $publicOverlayOpacityValue = $this->get('site.public_section_overlay_opacity');
        $publicOverlayOpacity = is_numeric($publicOverlayOpacityValue)
            ? max(0, min(1, (float) $publicOverlayOpacityValue))
            : 0.76;

        if (! preg_match('/^#[0-9a-f]{6}$/', $publicOverlayColor)) {
            $publicOverlayColor = '#0a527c';
        }

        [$publicOverlayRed, $publicOverlayGreen, $publicOverlayBlue] = sscanf($publicOverlayColor, '#%02x%02x%02x');
        $publicOverlayRgb = implode(', ', [$publicOverlayRed, $publicOverlayGreen, $publicOverlayBlue]);
        $publicOverlay = 'linear-gradient(90deg, rgba('.$publicOverlayRgb.', '.number_format(min(1, $publicOverlayOpacity * 1.18), 2, '.', '').') 0%, rgba('.$publicOverlayRgb.', '.number_format($publicOverlayOpacity, 2, '.', '').') 58%, rgba('.$publicOverlayRgb.', '.number_format($publicOverlayOpacity * 0.84, 2, '.', '').') 100%)';

        return [
            'institution_name' => $this->get('site.institution_name', $defaults['institution_name'] ?? $shortName),
            'short_name' => $shortName,
            'tagline' => $tagline,
            'meta_description' => $metaDescription,
            'copyright' => $this->get('site.copyright', $defaults['copyright'] ?? $shortName),
            'website' => $this->get('site.website', $defaults['website'] ?? ''),
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
            'search_icon_url' => $this->searchIconUrl(),
            'og_image_path' => $ogImagePath,
            'og_image_url' => $ogImageUrl,
            'favicon_url' => $this->faviconUrl(),
            'favicon_ico_url' => $this->faviconIcoUrl(),
            'favicon_type' => $this->faviconMimeType(),
            'brand_name' => $this->get('site.brand_name', $shortName),
            'brand_tagline' => $this->get('site.brand_tagline', $tagline),
            'ticker_message' => $this->get('site.ticker_message', ''),
            'public_section_background_path' => $publicBackgroundPath !== '' ? $publicBackgroundPath : null,
            'public_section_background_url' => $publicBackgroundUrl,
            'public_section_overlay_color' => $publicOverlayColor,
            'public_section_overlay_opacity' => $publicOverlayOpacity,
            'public_section_overlay' => $publicOverlay,
        ];
    }

    /**
     * Branding payload for official print/PDF documents.
     *
     * @return array<string, mixed>
     */
    public function documentBranding(bool $forPdf = false, ?string $logoProfile = null): array
    {
        $meta = $this->siteMeta();
        $defaults = config('tich-navigation.site', []);

        return [
            'name' => $meta['institution_name'],
            'short_name' => $meta['short_name'],
            'tagline' => $meta['tagline'] ?: ($defaults['tagline'] ?? ''),
            'address' => $this->primaryPhysicalAddress(),
            'phone' => $this->primaryContactPhone(),
            'email' => $this->primaryContactEmail(),
            'copyright' => $meta['copyright'],
            'website' => $meta['website'] ?: ($defaults['website'] ?? ''),
            'logo_src' => $this->documentLogoSrc($forPdf, $logoProfile),
            'logo_url' => $meta['logo_url'],
            'brand_initial' => strtoupper(substr($meta['brand_name'] ?? $meta['short_name'] ?? 'T', 0, 1)),
        ];
    }

    public function logoAbsolutePath(): ?string
    {
        $path = $this->get('site.logo_path');

        if (! $path) {
            return null;
        }

        $relative = str_starts_with($path, 'storage/')
            ? substr($path, 8)
            : ltrim($path, '/');

        if (! $relative || ! Storage::disk('public')->exists($relative)) {
            return null;
        }

        return Storage::disk('public')->path($relative);
    }

    public function faviconUrl(): string
    {
        $dedicated = public_path('images/favicon.png');

        if (is_file($dedicated) && filesize($dedicated) > 0) {
            return \App\Support\PublicAsset::url('images/favicon.png');
        }

        return route('favicon');
    }

    public function faviconIcoUrl(): string
    {
        $ico = public_path('favicon.ico');

        if (is_file($ico) && filesize($ico) > 0) {
            return \App\Support\PublicAsset::url('favicon.ico');
        }

        if (is_file(public_path('images/favicon-48.png'))) {
            return \App\Support\PublicAsset::url('images/favicon-48.png');
        }

        return $this->faviconUrl();
    }

    public function searchIconUrl(): string
    {
        if (is_file(public_path('images/logo-mark.png'))) {
            return \App\Support\PublicAsset::url('images/logo-mark.png');
        }

        if (is_file(public_path('images/favicon-48.png'))) {
            return \App\Support\PublicAsset::url('images/favicon-48.png');
        }

        return $this->faviconUrl();
    }

    public function faviconAbsolutePath(): string
    {
        foreach ([
            public_path('images/favicon.png'),
            public_path('favicon.png'),
            public_path('favicon.ico'),
            public_path('images/logo-mark.png'),
        ] as $candidate) {
            if (is_file($candidate) && filesize($candidate) > 0) {
                return $candidate;
            }
        }

        return $this->logoAbsolutePath() ?? public_path('images/logo.png');
    }

    public function faviconMimeType(): string
    {
        $absolute = $this->faviconAbsolutePath();

        if (! is_file($absolute)) {
            return 'image/png';
        }

        $mime = mime_content_type($absolute) ?: null;

        if ($mime) {
            return $mime;
        }

        return str_ends_with(strtolower($absolute), '.ico') ? 'image/x-icon' : 'image/png';
    }

    public function documentLogoSrc(bool $forPdf = false, ?string $logoProfile = null): ?string
    {
        $absolute = $this->logoAbsolutePath();

        if (! $absolute) {
            $absolute = is_file(public_path('images/logo.png')) ? public_path('images/logo.png') : null;
        }

        if (! $absolute || ! is_file($absolute) || filesize($absolute) === 0) {
            return null;
        }

        if ($forPdf) {
            if (in_array($logoProfile, ['payslip', 'exam_card'], true)) {
                $optimized = $this->documentLogoPayslipDataUri($absolute);

                if ($optimized !== null) {
                    return $optimized;
                }
            }

            $mime = mime_content_type($absolute) ?: 'image/png';
            $encoded = base64_encode((string) file_get_contents($absolute));

            return 'data:'.$mime.';base64,'.$encoded;
        }

        if ($this->logoAbsolutePath() === null) {
            return \App\Support\PublicAsset::url('images/logo.png');
        }

        return $this->publicAssetUrl($this->get('site.logo_path'));
    }

    /**
     * One clean resize for mPDF (avoids blurry downscaling of huge uploads).
     */
    private function documentLogoPayslipDataUri(string $absolute): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $binary = @file_get_contents($absolute);
        if ($binary === false || $binary === '') {
            return null;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        if ($width < 1 || $height < 1) {
            imagedestroy($source);

            return null;
        }

        $targetWidth = 560;
        $output = $source;

        if ($width > $targetWidth) {
            $targetHeight = max(1, (int) round($height * ($targetWidth / $width)));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($resized !== false) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
                imagedestroy($source);
                $output = $resized;
            }
        }

        ob_start();
        $ok = imagepng($output, null, 6);
        $png = ob_get_clean();
        imagedestroy($output);

        if (! $ok || $png === false || $png === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }

    private function resolvedLogoUrl(?string $logoPath): string
    {
        $custom = $this->resolvedPublicAssetUrl($logoPath);

        if ($custom !== null && $this->logoAbsolutePath() !== null) {
            return $custom;
        }

        return \App\Support\PublicAsset::url('images/logo.png');
    }

    private function resolvedPublicAssetUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $url = $this->publicAssetUrl($path);

        if ($url === null) {
            return null;
        }

        return $this->storedPublicAssetExists($path) ? $url : null;
    }

    private function storedPublicAssetExists(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        $relative = str_starts_with($path, 'storage/')
            ? substr($path, 8)
            : ltrim($path, '/');

        if ($relative === '') {
            return false;
        }

        if (Storage::disk('public')->exists($relative)) {
            return true;
        }

        return is_file(public_path($relative));
    }

    private function primaryPhysicalAddress(): string
    {
        if ($this->hasTable('contact_channels')) {
            $channel = ContactChannel::query()
                ->where('is_active', 1)
                ->where('channel_type', 'physical_address')
                ->orderByDesc('is_primary')
                ->orderBy('display_order')
                ->first();

            if ($channel) {
                return $channel->display_value ?: $channel->value;
            }
        }

        $address = collect(config('tich-navigation.contact', []))
            ->firstWhere('channel_type', 'physical_address');

        return $address['display_value'] ?? $address['value'] ?? 'Kisumu, Kenya';
    }

    private function primaryContactPhone(): string
    {
        if ($this->hasTable('contact_channels')) {
            $channel = ContactChannel::query()
                ->where('is_active', 1)
                ->where('channel_type', 'phone')
                ->orderByDesc('is_primary')
                ->orderBy('display_order')
                ->first();

            if ($channel) {
                return $channel->display_value ?: (string) $channel->value;
            }
        }

        $phone = collect(config('tich-navigation.contact', []))
            ->firstWhere('channel_type', 'phone');

        return $phone['display_value'] ?? $phone['value'] ?? '';
    }

    private function primaryContactEmail(): string
    {
        if ($this->hasTable('contact_channels')) {
            $channel = ContactChannel::query()
                ->where('is_active', 1)
                ->where('channel_type', 'email')
                ->orderByDesc('is_primary')
                ->orderBy('display_order')
                ->first();

            if ($channel) {
                return $channel->display_value ?: (string) $channel->value;
            }
        }

        $email = collect(config('tich-navigation.contact', []))
            ->firstWhere('channel_type', 'email');

        return $email['display_value'] ?? $email['value'] ?? '';
    }

    public function storePublicUpload(?UploadedFile $file, string $directory): ?string
    {
        if (! $file) {
            return null;
        }

        $stored = app(StoredFileService::class)->store($file, $directory, 'public');

        return 'storage/'.$stored;
    }

    public function deletePublicAsset(?string $path): void
    {
        app(StoredFileService::class)->delete($path, 'public');
    }

    public function publicAssetUrl(?string $path): ?string
    {
        return app(StoredFileService::class)->url($path, 'public');
    }

    public function forgetCache(): void
    {
        $this->cache = null;
    }

    private function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
