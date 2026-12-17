<?php

namespace App\Services\Procurement;

use App\Models\ProcurementReceipt;
use App\Services\StoredFileService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProcurementReceiptService
{
    public const MAX_FILES = 8;

    public function __construct(
        protected StoredFileService $files,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function fileValidationRules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:10240'],
            'remove_file_paths' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'remove_file_paths.*' => ['string', 'max:500'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detailValidationRules(): array
    {
        return [
            'vendor_name' => ['nullable', 'string', 'max:255'],
            'receipt_date' => ['nullable', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'payment_method' => ['nullable', 'string', 'in:cash,mpesa,card,bank,other'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'capture_method' => ['nullable', 'string', 'in:upload,capture,camera,scan'],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createFromRequest(Request $request, array $attributes): ProcurementReceipt
    {
        $paths = $this->storeUploadedFiles($request->file('files', []));

        $attributes['receipt_number'] = (new ProcurementReceipt)->generateReceiptNumber();
        $attributes['file_paths'] = $paths;
        $attributes['currency'] = $attributes['currency'] ?? 'KES';
        $attributes['capture_method'] = $this->normalizeCaptureMethod($attributes['capture_method'] ?? 'upload');
        $attributes['recorded_by_user_id'] = Auth::id();
        $attributes['recorded_by_staff_id'] = Auth::user()?->staff_id;

        return ProcurementReceipt::query()->create($attributes);
    }

    public function updateFromRequest(Request $request, ProcurementReceipt $receipt, array $attributes): ProcurementReceipt
    {
        $paths = $this->mergeFilesFromRequest($request, $receipt->file_paths);

        if (array_key_exists('capture_method', $attributes)) {
            $attributes['capture_method'] = $this->normalizeCaptureMethod($attributes['capture_method']);
        }

        $receipt->fill($attributes);
        $receipt->file_paths = $paths;
        $receipt->save();

        return $receipt->fresh(['supplier', 'recordedByStaff']);
    }

    /**
     * @param  list<string>|null  $current
     * @return list<string>
     */
    public function mergeFilesFromRequest(Request $request, ?array $current): array
    {
        $current = $this->normalizePaths($current);
        $remove = $this->normalizePaths($request->input('remove_file_paths', []));

        foreach ($remove as $path) {
            if (! in_array($path, $current, true)) {
                throw ValidationException::withMessages([
                    'remove_file_paths' => 'One of the files marked for removal is invalid.',
                ]);
            }
        }

        $paths = array_values(array_diff($current, $remove));
        $uploads = array_filter(
            $request->file('files', []),
            fn ($file): bool => $file instanceof UploadedFile && $file->isValid(),
        );

        foreach ($uploads as $file) {
            $paths[] = $this->storeOne($file);
        }

        if (count($paths) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'files' => 'You can attach up to '.self::MAX_FILES.' files per receipt.',
            ]);
        }

        if ($paths === []) {
            throw ValidationException::withMessages([
                'files' => 'Attach at least one receipt image or PDF.',
            ]);
        }

        return $paths;
    }

    /**
     * @param  array<int, UploadedFile>  $uploads
     * @return list<string>
     */
    private function storeUploadedFiles(array $uploads): array
    {
        $paths = [];
        foreach ($uploads as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $paths[] = $this->storeOne($file);
            }
        }

        if ($paths === []) {
            throw ValidationException::withMessages([
                'files' => 'Attach at least one receipt image or PDF.',
            ]);
        }

        if (count($paths) > self::MAX_FILES) {
            throw ValidationException::withMessages([
                'files' => 'You can attach up to '.self::MAX_FILES.' files per receipt.',
            ]);
        }

        return $paths;
    }

    private function storeOne(UploadedFile $file): string
    {
        return $this->files->store($file, 'procurement/receipts', 'public');
    }

    /**
     * @return list<string>
     */
    public function fileUrlList(?array $paths): array
    {
        $paths = $this->normalizePaths($paths);

        return array_values(array_filter(array_map(
            fn (string $path) => $this->files->url($path),
            $paths,
        )));
    }

    /**
     * @param  list<string>|null  $paths
     * @return list<string>
     */
    private function normalizePaths(?array $paths): array
    {
        if ($paths === null) {
            return [];
        }

        return array_values(array_filter($paths, fn ($path) => is_string($path) && $path !== ''));
    }

    private function normalizeCaptureMethod(?string $method): string
    {
        $method = $method ?? 'upload';

        if (in_array($method, ['camera', 'scan', 'capture'], true)) {
            return 'capture';
        }

        return 'upload';
    }
}