<?php

namespace App\Services\Logistics;

use App\Models\LogisticsVehicle;
use App\Models\LogisticsVehicleAttachment;
use App\Models\User;
use App\Services\StoredFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class LogisticsVehicleService
{
    public function __construct(
        protected StoredFileService $files,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function create(User $user, array $data, array $photos = [], ?UploadedFile $insurance = null): LogisticsVehicle
    {
        return DB::transaction(function () use ($user, $data, $photos, $insurance) {
            $vehicle = LogisticsVehicle::query()->create([
                'plate_number' => $data['plate_number'],
                'make' => $data['make'],
                'model' => $data['model'],
                'color' => $data['color'] ?? null,
                'year_manufactured' => $data['year_manufactured'] ?? null,
                'status' => $data['status'] ?? 'available',
                'assigned_driver_staff_id' => $data['assigned_driver_staff_id'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by_user_id' => $user->id,
            ]);

            $this->syncAttachments($vehicle, $photos, $insurance);

            return $vehicle->load(['assignedDriver', 'attachments']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function update(LogisticsVehicle $vehicle, array $data, array $photos = [], ?UploadedFile $insurance = null): LogisticsVehicle
    {
        return DB::transaction(function () use ($vehicle, $data, $photos, $insurance) {
            if (($data['status'] ?? $vehicle->status) === 'available' && $vehicle->status === 'on_trip') {
                unset($data['status']);
            }

            $updates = [
                'plate_number' => $data['plate_number'],
                'make' => $data['make'],
                'model' => $data['model'],
                'color' => $data['color'] ?? null,
                'year_manufactured' => $data['year_manufactured'] ?? null,
                'assigned_driver_staff_id' => $data['assigned_driver_staff_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ];

            if (array_key_exists('status', $data)) {
                $updates['status'] = $data['status'];
            }

            $vehicle->update($updates);

            if ($photos !== [] || $insurance) {
                $this->syncAttachments($vehicle, $photos, $insurance, false);
            }

            return $vehicle->fresh(['assignedDriver', 'attachments']);
        });
    }

    /**
     * @param  list<UploadedFile>  $photos
     */
    protected function syncAttachments(LogisticsVehicle $vehicle, array $photos, ?UploadedFile $insurance, bool $replaceInsurance = true): void
    {
        $order = (int) $vehicle->attachments()->max('display_order');

        foreach ($photos as $photo) {
            $path = $this->files->store($photo, 'logistics/vehicles', 'public');
            $order++;
            LogisticsVehicleAttachment::query()->create([
                'vehicle_id' => $vehicle->id,
                'attachment_type' => 'photo',
                'file_path' => $path,
                'display_order' => $order,
            ]);
        }

        if ($insurance) {
            if ($replaceInsurance) {
                $vehicle->attachments()->where('attachment_type', 'insurance')->delete();
            }
            $path = $this->files->store($insurance, 'logistics/vehicles/insurance', 'public');
            LogisticsVehicleAttachment::query()->create([
                'vehicle_id' => $vehicle->id,
                'attachment_type' => 'insurance',
                'file_path' => $path,
                'label' => 'Insurance',
                'display_order' => 0,
            ]);
        }
    }
}