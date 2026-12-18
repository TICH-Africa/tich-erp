<?php

namespace App\Models;

use App\Models\Concerns\PrunesStoredFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogisticsVehicleAttachment extends Model
{
    use PrunesStoredFiles;

    /** @var array<string, string> */
    protected array $storedFiles = [
        'file_path' => 'public',
    ];

    protected $fillable = [
        'vehicle_id',
        'attachment_type',
        'file_path',
        'label',
        'display_order',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(LogisticsVehicle::class, 'vehicle_id');
    }
}