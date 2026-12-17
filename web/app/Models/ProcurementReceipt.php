<?php

namespace App\Models;

use App\Models\Concerns\PrunesStoredFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementReceipt extends Model
{
    use PrunesStoredFiles;

    protected $table = 'procurement_receipts';

    /** @var array<string, string> */
    protected array $storedFileArrays = [
        'file_paths' => 'public',
    ];

    protected $fillable = [
        'receipt_number',
        'vendor_name',
        'receipt_date',
        'amount',
        'currency',
        'payment_method',
        'reference_number',
        'notes',
        'file_paths',
        'capture_method',
        'supplier_id',
        'recorded_by_staff_id',
        'recorded_by_user_id',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
        'file_paths' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function recordedByStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'recorded_by_staff_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function generateReceiptNumber(): string
    {
        $year = now()->year;
        $prefix = "RCPT-{$year}-";
        $last = self::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('receipt_number')
            ->value('receipt_number');
        $seq = $last ? (int) substr($last, strlen($prefix)) : 0;

        return $prefix.str_pad((string) ($seq + 1), 4, '0', STR_PAD_LEFT);
    }
}