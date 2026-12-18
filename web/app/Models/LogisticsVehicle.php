<?php

namespace App\Models;

use App\Models\Concerns\PrunesStoredFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogisticsVehicle extends Model
{
    use PrunesStoredFiles;

    public const STATUSES = ['available', 'on_trip', 'inactive'];

    protected $fillable = [
        'plate_number',
        'make',
        'model',
        'color',
        'year_manufactured',
        'status',
        'assigned_driver_staff_id',
        'notes',
        'created_by_user_id',
    ];

    protected $casts = [
        'year_manufactured' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function assignedDriver(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'assigned_driver_staff_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LogisticsVehicleAttachment::class, 'vehicle_id')->orderBy('display_order');
    }

    public function tripRequests(): HasMany
    {
        return $this->hasMany(LogisticsTripRequest::class, 'vehicle_id');
    }

    public function displayLabel(): string
    {
        $parts = array_filter([
            $this->plate_number,
            trim($this->make.' '.$this->model),
        ]);

        return implode(' · ', $parts);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }
}