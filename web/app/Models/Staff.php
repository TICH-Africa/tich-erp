<?php

namespace App\Models;

use App\Models\Concerns\PrunesStoredFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Staff extends Model
{
    use HasFactory;
    use PrunesStoredFiles;
    use SoftDeletes;

    protected $table = 'staff';

    /** @var array<string, string> */
    protected array $storedFiles = [
        'photo_path' => 'public',
    ];

    protected $fillable = [
        'employee_number',
        'title',
        'first_name',
        'middle_name',
        'surname',
        'date_of_birth',
        'gender',
        'marital_status',
        'national_id_number',
        'passport_number',
        'nationality',
        'home_county',
        'primary_email',
        'organisation_email',
        'preferred_erp_email',
        'phone_number',
        'alt_phone_number',
        'postal_address',
        'postal_code',
        'physical_address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
        'photo_path',
        'department_id',
        'campus_id',
        'job_title',
        'job_description',
        'job_grade',
        'employment_category',
        'payroll_scheme',
        'employment_start_date',
        'contract_end_date',
        'is_on_probation',
        'probation_end_date',
        'confirmation_date',
        'gross_monthly_salary',
        'allowances_json',
        'bank_id',
        'kra_pin',
        'nssf_number',
        'sha_number',
        'helb_number',
        'pension_scheme_id',
        'employment_status',
        'exit_date',
        'exit_reason',
        'user_id',
        'onboarding_token',
        'onboarding_token_expires_at',
        'is_teaching_staff',
        'is_nursing_license_required',
        'line_manager_id',
        'salary_scale',
        'incremental_date',
        'project_code',
        'is_profile_locked',
        'onboarding_completed_at',
        'archived_at',
        'archived_by',
        'archive_reason',
    ];

    protected $casts = [
        'is_teaching_staff' => 'boolean',
        'is_nursing_license_required' => 'boolean',
        'is_on_probation' => 'boolean',
        'is_profile_locked' => 'boolean',
        'allowances_json' => 'array',
        'date_of_birth' => 'date',
        'employment_start_date' => 'date',
        'contract_end_date' => 'date',
        'probation_end_date' => 'date',
        'confirmation_date' => 'date',
        'incremental_date' => 'date',
        'exit_date' => 'date',
        'onboarding_token_expires_at' => 'datetime',
        'onboarding_completed_at' => 'datetime',
        'gross_monthly_salary' => 'decimal:2',
        'archived_at' => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lineManager(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'line_manager_id');
    }

    public function lineManagerIsCeo(): bool
    {
        $this->loadMissing('lineManager.user');
        $manager = $this->lineManager;

        if (! $manager?->user_id) {
            return false;
        }

        $manager->loadMissing('user');

        return $manager->user?->hasRole('CEO') ?? false;
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'archived_by');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null || $this->trashed();
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Staff::class, 'line_manager_id');
    }

    public function unitAllocations(): HasMany
    {
        return $this->hasMany(UnitAllocation::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(StaffBankAccount::class, 'bank_id');
    }

    public function pensionScheme(): BelongsTo
    {
        return $this->belongsTo(PensionScheme::class);
    }

    public function nextOfKin(): HasMany
    {
        return $this->hasMany(StaffNextOfKin::class);
    }

    public function primaryNextOfKin(): HasOne
    {
        return $this->hasOne(StaffNextOfKin::class)->where('is_primary', 1);
    }

    public function allowances(): HasMany
    {
        return $this->hasMany(StaffAllowance::class);
    }

    public function activeAllowances(): HasMany
    {
        return $this->hasMany(StaffAllowance::class)->where('is_active', 1);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function onboarding(): HasMany
    {
        return $this->hasMany(StaffOnboarding::class);
    }

    public function latestOnboarding(): HasOne
    {
        return $this->hasOne(StaffOnboarding::class)->latestOfMany();
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(StaffStatusHistory::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(StaffContract::class)
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(StaffQualification::class);
    }

    public function profileChangeRequests(): HasMany
    {
        return $this->hasMany(StaffProfileChangeRequest::class);
    }

    public function photoUrl(): ?string
    {
        return \App\Support\PublicAsset::media($this->photo_path);
    }

    public function photoAbsolutePath(): ?string
    {
        $path = $this->photo_path;

        if (! $path) {
            return null;
        }

        $normalized = str_replace('\\', '/', trim($path));

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return null;
        }

        $relative = str_starts_with($normalized, 'storage/')
            ? substr($normalized, 8)
            : ltrim($normalized, '/');

        if (! $relative || ! Storage::disk('public')->exists($relative)) {
            return null;
        }

        return Storage::disk('public')->path($relative);
    }

    public function documentPhotoSrc(bool $forPdf = false): ?string
    {
        $absolute = $this->photoAbsolutePath();

        if (! $absolute || ! is_file($absolute) || filesize($absolute) === 0) {
            return null;
        }

        if ($forPdf) {
            $mime = mime_content_type($absolute) ?: 'image/jpeg';
            $encoded = base64_encode((string) file_get_contents($absolute));

            return 'data:'.$mime.';base64,'.$encoded;
        }

        return $this->photoUrl();
    }

    public function initials(): string
    {
        $parts = array_filter([$this->first_name, $this->surname]);

        return strtoupper(collect($parts)->map(fn ($part) => mb_substr($part, 0, 1))->join(''));
    }

    public function professionalLicenses(): HasMany
    {
        return $this->hasMany(StaffProfessionalLicense::class);
    }

    public function disciplinaryCases(): HasMany
    {
        return $this->hasMany(StaffDisciplinaryCase::class);
    }

    public function professionalDevelopment(): HasMany
    {
        return $this->hasMany(ProfessionalDevelopment::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function workFromHomeRequests(): HasMany
    {
        return $this->hasMany(WorkFromHomeRequest::class);
    }

    public function performanceReviews(): HasMany
    {
        return $this->hasMany(HrAppraisal::class, 'staff_id');
    }

    public function hrAppraisals(): HasMany
    {
        return $this->hasMany(HrAppraisal::class, 'staff_id');
    }

    public function fullName(): string
    {
        $first = trim((string) $this->first_name);
        $surname = trim((string) $this->surname);

        if (strcasecmp($first, 'Pending') === 0 && strcasecmp($surname, 'Invitee') === 0) {
            $email = $this->primary_email ?: 'awaiting profile';

            return 'Invited employee ('.$email.')';
        }

        return trim(implode(' ', array_filter([$this->title, $this->first_name, $this->middle_name, $this->surname])));
    }

    /**
     * The two names a printed document carries - given name and surname, no title or middle name.
     */
    public function printedName(): string
    {
        if (strcasecmp(trim((string) $this->first_name), 'Pending') === 0) {
            return $this->fullName();
        }

        return trim(trim((string) $this->first_name).' '.trim((string) $this->surname)) ?: $this->fullName();
    }

    /**
     * Suggest an available @tich.africa address (ICT manual assignment helper only).
     * Must not be called automatically when creating staff records.
     */
    public static function organisationEmailFromName(string $firstName, string $surname, ?int $ignoreStaffId = null): string
    {
        $base = Str::slug(strtolower(trim($firstName).'.'.trim($surname)), '.');
        $base = preg_replace('/[^a-z0-9.]/', '', $base) ?: 'employee';
        $email = $base.'@tich.africa';
        $counter = 1;

        while (static::query()
            ->when($ignoreStaffId, fn ($query) => $query->where('id', '!=', $ignoreStaffId))
            ->where('organisation_email', $email)
            ->exists()) {
            $email = $base.$counter.'@tich.africa';
            $counter++;
        }

        return $email;
    }

    public const ERP_EMAIL_PRIMARY = 'primary';

    public const ERP_EMAIL_ORGANISATION = 'organisation';

    /** @var list<string> */
    public const TEACHING_ROLE_NAMES = [
        'Lecturer/Tutor',
        'HOD',
        'Head of Academics',
        'Dean of Students',
        'Academic Registrar',
    ];

    /**
     * Employment statuses still allowed to carry a unit.
     *
     * @var list<string>
     */
    public const TEACHING_EMPLOYMENT_STATUSES = [
        'active',
        'onboarding',
        'probation',
    ];

    /**
     * Resolve the address for outbound ERP mail based on staff preference.
     * Default preference is personal (primary). Falls back to the other address, then $fallback.
     */
    public function resolveErpEmail(?string $fallback = null): ?string
    {
        $preference = strtolower(trim((string) ($this->preferred_erp_email ?: self::ERP_EMAIL_PRIMARY)));
        if (! in_array($preference, [self::ERP_EMAIL_PRIMARY, self::ERP_EMAIL_ORGANISATION], true)) {
            $preference = self::ERP_EMAIL_PRIMARY;
        }

        $primary = $this->normalizedEmail($this->primary_email);
        $organisation = $this->normalizedEmail($this->organisation_email);
        $fallbackEmail = $this->normalizedEmail($fallback);

        $ordered = $preference === self::ERP_EMAIL_ORGANISATION
            ? [$organisation, $primary, $fallbackEmail]
            : [$primary, $organisation, $fallbackEmail];

        foreach ($ordered as $email) {
            if ($email !== null) {
                return $email;
            }
        }

        return null;
    }

    private function normalizedEmail(mixed $value): ?string
    {
        $email = is_string($value) ? strtolower(trim($value)) : '';
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $email;
    }

    public function syncLinkedUserEmail(): void
    {
        if ($this->user_id && $this->organisation_email) {
            User::query()
                ->whereKey($this->user_id)
                ->update(['email' => $this->organisation_email]);
        }
    }

    public function getTotalMonthlyCompensationAttribute(): float
    {
        $allowances = $this->activeAllowances()->sum('amount');

        return (float) $this->gross_monthly_salary + $allowances;
    }

    public function isOnProbation(): bool
    {
        return (bool) $this->is_on_probation;
    }

    public function isActive(): bool
    {
        return $this->employment_status === 'active';
    }

    public function isOnLeave(): bool
    {
        return $this->employment_status === 'on_leave';
    }

    public function isSuspended(): bool
    {
        return $this->employment_status === 'suspended';
    }

    public function isTerminated(): bool
    {
        return $this->employment_status === 'terminated';
    }

    public function hasResigned(): bool
    {
        return $this->employment_status === 'resigned';
    }

    public function hasExited(): bool
    {
        return in_array($this->employment_status, ['terminated', 'resigned', 'retired', 'deceased'], true);
    }

    public function scopeActive($query)
    {
        return $query->where('employment_status', 'active');
    }

    public function scopeOnboarding($query)
    {
        return $query->where('employment_status', 'onboarding');
    }

    /**
     * Staff the institution can put in front of a unit.
     *
     * Three signals are read because none of them is reliable on its own:
     * - HR profiles arrive with is_teaching_staff = 0, nobody ticks it during onboarding.
     * - staff.job_title is what the HR import actually carries ('Lecturer', 'Senior Lecturer').
     * - the linked account's role name is the portal's own definition, and it arrives with
     *   inconsistent spacing ('Lecturer/Tutor' vs 'Lecturer / Tutor').
     *
     * Lecturers also stay assignable while their profile is still onboarding: a unit needs a
     * name before the paperwork catches up, and requiring 'active' left the pickers empty.
     */
    public function scopeTeaching($query)
    {
        return $query
            ->where(function ($status) {
                $status->whereIn('employment_status', self::TEACHING_EMPLOYMENT_STATUSES)
                    ->orWhereNull('employment_status')
                    ->orWhere('employment_status', '');
            })
            ->where(function ($inner) {
                $inner->where('is_teaching_staff', 1)
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('users')
                            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
                            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                            ->where(function ($identity) {
                                $identity->whereColumn('users.staff_id', 'staff.id')
                                    ->orWhereColumn('users.id', 'staff.user_id');
                            })
                            ->whereIn(
                                DB::raw("REPLACE(LOWER(roles.role_name), ' ', '')"),
                                array_map(
                                    fn (string $role) => strtolower(str_replace(' ', '', $role)),
                                    self::TEACHING_ROLE_NAMES
                                )
                            );
                    })
                    ->orWhere('job_title', 'like', '%ecturer%')
                    ->orWhere('job_title', 'like', '%utor%');
            });
    }

    /**
     * Exclude Super Admin / platform operator accounts from HR workforce lists
     * (onboarding, contracts, etc.).
     */
    public function scopeExcludePlatformOperators($query)
    {
        $operatorTypes = [\App\Support\UserType::ADMIN, \App\Support\UserType::SUPER_ADMIN];

        return $query
            ->whereDoesntHave('user', function ($u) use ($operatorTypes) {
                $u->where(function ($inner) use ($operatorTypes) {
                    $inner->whereIn('user_type', $operatorTypes)
                        ->orWhereHas('roles', fn ($r) => $r->where('role_name', 'Super Admin'));
                });
            })
            ->whereNotIn('staff.id', function ($sub) use ($operatorTypes) {
                $sub->select('staff_id')
                    ->from('users')
                    ->whereNotNull('staff_id')
                    ->where(function ($u) use ($operatorTypes) {
                        $u->whereIn('user_type', $operatorTypes)
                            ->orWhereExists(function ($roleSub) {
                                $roleSub->selectRaw('1')
                                    ->from('user_roles')
                                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                                    ->whereColumn('user_roles.user_id', 'users.id')
                                    ->where('roles.role_name', 'Super Admin');
                            });
                    });
            });
    }

    public function isLinkedPlatformOperator(): bool
    {
        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        if (! $user) {
            $user = \App\Models\User::query()->where('staff_id', $this->id)->first();
        }

        return $user?->isPlatformOperator() ?? false;
    }

    public function requiresEmployeeStatutoryPayroll(): bool
    {
        return in_array(
            (string) $this->employment_category,
            config('tich-payroll.employee_statutory_employment_categories', ['permanent', 'contract']),
            true
        );
    }

    public function isUnpaidVolunteer(): bool
    {
        return in_array(
            (string) $this->employment_category,
            config('tich-payroll.unpaid_employment_categories', ['volunteer']),
            true
        );
    }

    public function isStipendEmployment(): bool
    {
        return in_array(
            (string) $this->employment_category,
            config('tich-payroll.stipend_employment_categories', ['intern']),
            true
        );
    }

    public function usesUnpaidPayroll(): bool
    {
        return $this->resolvedPayrollScheme() === 'unpaid';
    }

    public function usesStipendPayroll(): bool
    {
        return $this->resolvedPayrollScheme() === 'stipend';
    }

    public function usesWithholdingPayroll(): bool
    {
        return $this->resolvedPayrollScheme() === 'withholding';
    }

    public function resolvedPayrollScheme(): string
    {
        if ($this->isUnpaidVolunteer()) {
            return 'unpaid';
        }

        if ($this->isStipendEmployment()) {
            return 'stipend';
        }

        if (\App\Support\EmploymentCategory::isWithholdingEmployment($this->employment_category)) {
            return 'withholding';
        }

        if ($this->requiresEmployeeStatutoryPayroll()) {
            return 'employee';
        }

        if ($this->payroll_scheme) {
            return $this->payroll_scheme;
        }

        return 'employee';
    }

    public function payrollSchemeLabel(): string
    {
        return config('tich-payroll.payroll_schemes.'.$this->resolvedPayrollScheme(), ucfirst($this->resolvedPayrollScheme()));
    }
}
