<?php

namespace App\Services\Procurement;

use App\Services\StoredFileService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ProcurementItemImageService
{
    public const MAX_IMAGES = 10;

    public function __construct(
        protected StoredFileService $files,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function validationRules(): array
    {
        return [
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
            'remove_image_paths' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'remove_image_paths.*' => ['string', 'max:500'],
        ];
    }

    /**
     * @param  list<string>|null  $current
     * @return list<string>
     */
    public function mergeFromRequest(Request $request, ?array $current): array
    {
        $current = $this->normalizePaths($current);
        $remove = $this->normalizePaths($request->input('remove_image_paths', []));

        foreach ($remove as $path) {
            if (! in_array($path, $current, true)) {
                throw ValidationException::withMessages([
                    'remove_image_paths' => 'One of the images marked for removal is invalid.',
                ]);
            }
        }

        $paths = array_values(array_diff($current, $remove));

        $uploads = array_filter(
            $request->file('images', []),
            fn ($file): bool => $file instanceof UploadedFile && $file->isValid(),
        );

        foreach ($uploads as $file) {
            $paths[] = $this->files->store($file, 'procurement/item-images', 'public');
        }

        if (count($paths) > self::MAX_IMAGES) {
            throw ValidationException::withMessages([
                'images' => 'You can attach up to '.self::MAX_IMAGES.' images per record.',
            ]);
        }

        return $paths;
    }

    /**
     * @param  list<string>|null  $paths
     * @return list<string>
     */
    public function urlList(?array $paths): array
    {
        $paths = $this->normalizePaths($paths);

        return array_values(array_filter(array_map(
            fn (string $path) => $this->files->url($path),
            $paths,
        )));
    }

    /**
     * @return list<string>
     */
    private function normalizePaths(mixed $value): array
    {
        if (is_string($value) && $value !== '') {
            return [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, fn ($path) => is_string($path) && $path !== ''));
    }
}