<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsTripRequest extends Model
{
    public const STATUS_PENDING_ADMIN = 'pending_admin';

    public const STATUS_PENDING_DRIVER = 'pending_driver';

    public const STATUS_ON_TRIP = 'on_trip';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED_ADMIN = 'rejected_admin';

    public const STATUS_REJECTED_DRIVER = 'rejected_driver';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'request_number',
        'requested_by_user_id',
        'requesting_department_id',
        'vehicle_id',
        'driver_staff_id',
        'origin',
        'destination',
        'purpose',
        'estimated_minutes',
        'preferred_departure_at',
        'status',
        'admin_reviewed_by_user_id',
        'admin_reviewed_at',
        'admin_rejection_reason',
        'driver_reviewed_by_user_id',
        'driver_reviewed_at',
        'driver_rejection_reason',
        'trip_started_at',
        'completed_at',
        'completion_notes',
    ];

    protected $casts = [
        'estimated_minutes' => 'integer',
        'preferred_departure_at' => 'datetime',
        'admin_reviewed_at' => 'datetime',
        'driver_reviewed_at' => 'datetime',
        'trip_started_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function requestingDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'requesting_department_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(LogisticsVehicle::class, 'vehicle_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'driver_staff_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_ADMIN => 'Awaiting admin approval',
            self::STATUS_PENDING_DRIVER => 'Awaiting driver approval',
            self::STATUS_ON_TRIP => 'On trip',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_REJECTED_ADMIN => 'Rejected by admin',
            self::STATUS_REJECTED_DRIVER => 'Rejected by driver',
            self::STATUS_CANCELLED => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public static function generateRequestNumber(): string
    {
        $prefix = 'TRP-'.now()->format('Ymd');
        $latest = static::query()
            ->where('request_number', 'like', $prefix.'-%')
            ->orderByDesc('id')
            ->value('request_number');
        $seq = $latest ? ((int) substr((string) $latest, -4)) + 1 : 1;

        return $prefix.'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}