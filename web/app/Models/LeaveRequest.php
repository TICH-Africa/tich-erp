<?php

namespace App\Models;

use App\Models\Concerns\PrunesStoredFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class LeaveRequest extends Model
{
    use PrunesStoredFiles;

    protected $table = 'leave_requests';

    /** @var array<string, string> */
    protected array $storedFiles = [
        'medical_certificate_path' => 'local',
        'supporting_document_path' => 'local',
    ];

    public $timestamps = true;

    const CREATED_AT = 'created_at';

    const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'leave_number',
        'staff_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'days_requested',
        'sick_full_pay_days',
        'sick_half_pay_days',
        'reason',
        'family_relation',
        'is_emergency',
        'medical_certificate_path',
        'supporting_document_path',
        'supporting_document_name',
        'hod_approval_status',
        'hod_approved_by',
        'hod_approved_at',
        'hr_approval_status',
        'hr_approved_by',
        'hr_approved_at',
        'overall_status',
        'is_cancelled',
        'cancellation_reason',
        'return_date',
        'is_completed',
        'handover_notes',
        'contact_mobile',
        'contact_email',
        'contact_postal_address',
        'hr_review_notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'return_date' => 'date',
        'hod_approved_at' => 'datetime',
        'hr_approved_at' => 'datetime',
        'days_requested' => 'integer',
        'sick_full_pay_days' => 'integer',
        'sick_half_pay_days' => 'integer',
        'is_emergency' => 'boolean',
        'is_cancelled' => 'boolean',
        'is_completed' => 'boolean',
    ];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function coverages(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LeaveRequestCoverage::class);
    }

    public function hodApprovedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'hod_approved_by');
    }

    public function hrApprovedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'hr_approved_by');
    }

    public function isEditableByEmployee(): bool
    {
        return $this->overall_status === 'returned' && ! $this->is_cancelled;
    }

    /**
     * Change stand-in appointees until the leave start date (inclusive of days before start).
     */
    public function isCoverageEditableByEmployee(): bool
    {
        if ($this->is_cancelled || in_array($this->overall_status, ['rejected', 'cancelled'], true)) {
            return false;
        }

        $start = $this->start_date?->copy()->startOfDay();

        return $start !== null && now()->startOfDay()->lt($start);
    }

    public function isCancellableByEmployee(): bool
    {
        return in_array($this->overall_status, ['pending_hod', 'pending_hr', 'returned'], true) && ! $this->is_cancelled;
    }

    public function isAwaitingCeoProxyHrApproval(): bool
    {
        if ($this->overall_status !== 'pending_hod' || $this->hod_approval_status !== 'pending') {
            return false;
        }

        $this->loadMissing('staff.lineManager.user');

        return $this->staff?->lineManagerIsCeo() ?? false;
    }

    /**
     * Line manager is CEO — HR completes the line-manager step, then HR final approval.
     */
    public function scopeAwaitingCeoProxyHrApproval(Builder $query): Builder
    {
        return $query
            ->where('overall_status', 'pending_hod')
            ->where('hod_approval_status', 'pending')
            ->whereHas('staff', function (Builder $staff) {
                $staff->excludePlatformOperators()
                    ->whereNotNull('line_manager_id')
                    ->whereExists(function ($sub) {
                        $sub->select(DB::raw('1'))
                            ->from('staff as ceo_lm')
                            ->join('user_roles as ur', 'ur.user_id', '=', 'ceo_lm.user_id')
                            ->join('roles as r', 'r.id', '=', 'ur.role_id')
                            ->whereColumn('ceo_lm.id', 'staff.line_manager_id')
                            ->where('r.role_name', 'CEO')
                            ->where(function ($expires) {
                                $expires->whereNull('ur.expires_at')
                                    ->orWhere('ur.expires_at', '>', now());
                            });
                    });
            });
    }

    public function statusLabel(): string
    {
        if ($this->isAwaitingCeoProxyHrApproval()) {
            return 'Awaiting HR (on behalf of CEO)';
        }

        return match ($this->overall_status) {
            'pending_hod' => 'Awaiting line manager review',
            'pending_hr' => 'Awaiting HR review',
            'returned' => 'Returned for changes',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->overall_status)),
        };
    }
}
