<?php

namespace App\Services;

use App\Models\Department;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RBACService
{
    /** @var list<string> */
    private const PLATFORM_ADMIN_DEPARTMENT_CODES = ['ICT', 'ICTO', 'ADM'];

    /** @var list<string> */
    private const SITE_SETTINGS_DEPARTMENT_CODES = ['ICT', 'ICTO', 'MKT'];

    /** @var list<string> */
    private const PLATFORM_ADMIN_ROLES = ['CEO', 'Academic Registrar'];

    public function __construct(
        protected PlatformNotificationService $notificationService,
    ) {}

    /**
     * AuditService depends on this service, so it is resolved lazily to avoid a circular constructor graph.
     */
    private function audit(): AuditService
    {
        return app(AuditService::class);
    }

    public function resolvePermissionSlug(string $permission): string
    {
        $aliases = config('tich.permission_aliases', []);

        if (isset($aliases[$permission])) {
            return $aliases[$permission];
        }

        return str_replace(['.', ':', '-'], '_', $permission);
    }

    public function hasPermission(User $user, string $permission): bool
    {
        if ($this->isPlatformAdministrator($user)) {
            return true;
        }

        if ($this->isPlatformAdministrationPermission($permission)) {
            return $this->canAccessPlatformAdministration($user);
        }

        if ($this->isSiteSettingsPermission($permission)) {
            return $this->canAccessSiteSettings($user);
        }

        if ($this->isAdministrationDepartmentLogisticsPermission($permission)
            && $this->userBelongsToDepartmentsByCodes($user, ['ADM'])) {
            return true;
        }

        $slug = $this->resolvePermissionSlug($permission);

        if ($this->userHasPermissionSlug($user, $slug)) {
            return true;
        }

        // Allow category wildcard e.g. admin_manage_applicants_* via prefix match on module+action
        if (str_contains($slug, '_') && $this->userHasPermissionPrefix($user, $slug)) {
            return true;
        }

        if ($this->hasPermissionViaDepartmentModule($user, $permission)) {
            return true;
        }

        return false;
    }

    /**
     * Full institution audit trail (not department-scoped).
     * ICT / ICTO staff, CEO, Chief Institution Administrator, and Super Admin.
     */
    public function canViewUnrestrictedAuditLogs(User $user): bool
    {
        if ($this->isPlatformAdministrator($user)) {
            return true;
        }

        if ($this->hasAnyRole($user, ['CEO', 'Chief Institution Administrator', 'Super Admin'])) {
            return true;
        }

        return $this->userBelongsToDepartmentsByCodes($user, ['ICT', 'ICTO']);
    }

    /**
     * Dashboard "Platform administration" + /admin hub.
     * ICT + Administration department members, CEO, Academic Registrar (and Super Admin via hasPermission).
     */
    public function canAccessPlatformAdministration(User $user): bool
    {
        if ($this->isPlatformAdministrator($user)) {
            return true;
        }

        if ($this->hasAnyRole($user, self::PLATFORM_ADMIN_ROLES)) {
            return true;
        }

        return $this->userBelongsToDepartmentsByCodes($user, self::PLATFORM_ADMIN_DEPARTMENT_CODES);
    }

    /**
     * Dashboard "Site settings" + branding routes.
     * ICT + Marketing department members only (and Super Admin via hasPermission).
     */
    public function canAccessSiteSettings(User $user): bool
    {
        if ($this->isPlatformAdministrator($user)) {
            return true;
        }

        return $this->userBelongsToDepartmentsByCodes($user, self::SITE_SETTINGS_DEPARTMENT_CODES);
    }

    private function isPlatformAdministrationPermission(string $permission): bool
    {
        $keys = [
            'admin.access',
            'campuses.manage',
            'departments.read',
            'departments.manage',
            'programs.read',
            'programs.manage',
            'users.access.manage',
            'roles.assign',
            'admin.manage_staff.view',
            'admin.manage_staff.assign',
            'admin.manage_staff.revoke',
        ];

        if (in_array($permission, $keys, true)) {
            return true;
        }

        if (str_starts_with($permission, 'admin.manage_staff.')) {
            return true;
        }

        $slug = $this->resolvePermissionSlug($permission);

        // Do not include core_manage_campuses_view — that slug also backs dashboard.access.
        return in_array($slug, [
            'core_manage_campuses_manage',
            'core_manage_departments_view',
            'core_manage_departments_manage',
            'core_manage_programs_view',
            'core_manage_programs_manage',
            'admin_manage_staff_view',
            'admin_manage_staff_manage',
            'admin_manage_staff_assign',
            'admin_manage_staff_revoke',
        ], true)
            || str_starts_with($slug, 'admin_manage_staff_');
    }

    private function isSiteSettingsPermission(string $permission): bool
    {
        if (in_array($permission, [
            'site_settings.read',
            'site_settings.manage',
            'marketing.site_settings.read',
        ], true)) {
            return true;
        }

        $slug = $this->resolvePermissionSlug($permission);

        return str_starts_with($slug, 'site_settings_');
    }

    private function isAdministrationDepartmentLogisticsPermission(string $permission): bool
    {
        return in_array($permission, [
            'logistics.read',
            'logistics.manage',
            'logistics.approve',
        ], true);
    }

    /**
     * @param  list<string>  $codes
     */
    public function userBelongsToDepartmentsByCodes(User $user, array $codes): bool
    {
        $codes = array_values(array_unique(array_map(
            static fn (string $code) => strtoupper(trim($code)),
            $codes
        )));

        if ($codes === []) {
            return false;
        }

        $userDepartmentIds = $this->getUserDepartmentIds($user);
        if ($userDepartmentIds === []) {
            return false;
        }

        $targetIds = Department::query()
            ->whereIn('dept_code', $codes)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($targetIds === []) {
            // Case-insensitive fallback for oddly cased legacy codes.
            $targetIds = Department::query()
                ->get(['id', 'dept_code'])
                ->filter(fn ($row) => in_array(strtoupper((string) $row->dept_code), $codes, true))
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($targetIds === []) {
            return false;
        }

        $scopeIds = [];
        foreach ($targetIds as $targetId) {
            $department = Department::query()->find($targetId);
            if ($department) {
                $scopeIds = array_merge($scopeIds, $department->selfAndDescendantIds());
            }
        }
        $scopeIds = array_values(array_unique($scopeIds));

        $parentMap = Department::parentMap();

        foreach ($userDepartmentIds as $userDepartmentId) {
            if (in_array($userDepartmentId, $scopeIds, true)) {
                return true;
            }

            $rootId = Department::resolveRootIdFromMap($userDepartmentId, $parentMap);
            if (in_array($rootId, $targetIds, true) || in_array($rootId, $scopeIds, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->hasPermission($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Platform operators: Super Admin role or users.user_type = admin.
     * Distinct from job roles in the roles table (HR Manager, Staff, etc.).
     */
    public function isPlatformAdministrator(User $user): bool
    {
        return \App\Support\UserType::isPlatformOperator((string) $user->user_type)
            || $this->hasRole($user, 'Super Admin');
    }

    public function hasRole(User $user, string $roleName, ?int $departmentId = null): bool
    {
        return DB::table('user_roles as ur')
            ->join('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('ur.user_id', $user->id)
            ->where('r.role_name', $roleName)
            ->when($departmentId !== null, function ($query) use ($departmentId) {
                $query->where(function ($scoped) use ($departmentId) {
                    $scoped->whereNull('ur.department_id')
                        ->orWhere('ur.department_id', $departmentId);
                });
            })
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->exists();
    }

    public function hasAnyRole(User $user, array $roleNames): bool
    {
        foreach ($roleNames as $roleName) {
            if ($this->hasRole($user, trim((string) $roleName))) {
                return true;
            }
        }

        return false;
    }

    public function hasInstitutionWideAdmissionsAccess(User $user): bool
    {
        if ($this->hasAnyRole($user, ['Super Admin', 'Academic Registrar', 'Admissions Officer', 'CEO'])) {
            return true;
        }

        return $this->hasUnscopedPermission($user, 'admissions.read');
    }

    public function hasUnscopedPermission(User $user, string $permission): bool
    {
        if ($this->hasRole($user, 'Super Admin')) {
            return true;
        }

        $slug = $this->resolvePermissionSlug($permission);

        $roleRows = DB::table('user_roles as ur')
            ->join('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('ur.user_id', $user->id)
            ->whereNull('ur.department_id')
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->get(['r.role_name', 'r.module_key']);

        $catalog = app(RbacCatalogService::class);

        foreach ($roleRows as $row) {
            if ($catalog->roleRecordGrantsSlug($row->role_name, $row->module_key, $slug)) {
                return true;
            }
        }

        return false;
    }

    public function roleLevel(string $roleName): int
    {
        return config("tich.role_hierarchy.{$roleName}", 0);
    }

    public function hasMinimumRole(User $user, string $minimumRole): bool
    {
        $requiredLevel = $this->roleLevel($minimumRole);
        $roles = $this->getUserRoles($user);

        foreach ($roles as $role) {
            if ($this->roleLevel($role['role_name']) >= $requiredLevel) {
                return true;
            }
        }

        return false;
    }

    public function canAccessCampus(User $user, int $campusId): bool
    {
        if ($this->hasAnyRole($user, ['Super Admin', 'CEO', 'Academic Registrar'])) {
            return true;
        }

        return DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where(function ($query) use ($campusId) {
                $query->whereNull('campus_id')
                    ->orWhere('campus_id', $campusId);
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    public function canAccessDepartment(User $user, int $departmentId): bool
    {
        if ($this->hasAnyRole($user, ['Super Admin', 'CEO', 'Academic Registrar', 'Dean of Students', 'HR Manager', 'Finance Manager'])) {
            return true;
        }

        return DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where(function ($query) use ($departmentId) {
                $query->whereNull('department_id')
                    ->orWhere('department_id', $departmentId);
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }

    public function canApprove(User $user, string $module, string $level): bool
    {
        $permission = "{$module}.approve.{$level}";

        if ($this->hasPermission($user, $permission)) {
            return true;
        }

        $approvalHierarchy = [
            'hod' => 'HOD',
            'finance' => 'Finance Manager',
            'ceo' => 'CEO',
            'registrar' => 'Academic Registrar',
            'hr' => 'HR Manager',
        ];

        return isset($approvalHierarchy[$level])
            && $this->hasRole($user, $approvalHierarchy[$level]);
    }

    public function getUserPermissions(User $user): array
    {
        $catalog = app(RbacCatalogService::class);
        $bySlug = [];
        $permissionIndex = collect($catalog->permissions())->keyBy('slug');

        $roleRows = DB::table('user_roles as ur')
            ->join('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('ur.user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->get(['r.role_name', 'r.module_key']);

        foreach ($roleRows as $row) {
            foreach (array_keys($catalog->grantedSlugSetForRoleRecord($row->role_name, $row->module_key)) as $slug) {
                if (isset($bySlug[$slug])) {
                    continue;
                }

                $permission = $permissionIndex->get($slug);

                if ($permission) {
                    $bySlug[$slug] = (object) [
                        'slug' => $permission['slug'],
                        'permission_name' => $permission['permission_name'],
                        'module' => $permission['module'],
                        'category' => $permission['category'],
                    ];
                }
            }
        }

        return array_values($bySlug);
    }

    public function getUserRoles(User $user): array
    {
        return DB::table('user_roles as ur')
            ->where('ur.user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->join('roles as r', 'ur.role_id', '=', 'r.id')
            ->leftJoin('departments as d', 'ur.department_id', '=', 'd.id')
            ->leftJoin('campuses as c', 'ur.campus_id', '=', 'c.id')
            ->select(
                'r.role_name',
                'r.role_category',
                'ur.role_id',
                'ur.campus_id',
                'ur.department_id',
                'd.dept_name',
                'c.campus_name',
            )
            ->get()
            ->map(fn ($row) => (array) $row)
            ->toArray();
    }

    /**
     * @return list<int>
     */
    public function getUserDepartmentIds(User $user): array
    {
        $fromRoles = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->whereNotNull('department_id')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->pluck('department_id');

        $fromStaff = $user->staff?->department_id
            ? collect([$user->staff->department_id])
            : collect();

        return $fromRoles
            ->merge($fromStaff)
            ->unique()
            ->values()
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function assignRoleToUser(
        User $user,
        int $roleId,
        ?int $campusId = null,
        ?int $departmentId = null,
        ?int $assignedBy = null,
        bool $sendNotification = false,
    ): void {
        DB::table('user_roles')->updateOrInsert(
            [
                'user_id' => $user->id,
                'role_id' => $roleId,
                'campus_id' => $campusId,
                'department_id' => $departmentId,
            ],
            [
                'assigned_at' => now(),
                'assigned_by' => $assignedBy,
            ]
        );

        $roleName = DB::table('roles')->where('id', $roleId)->value('role_name');

        $this->audit()->log(
            'rbac.role.assigned',
            'user_roles',
            "{$user->id}:{$roleId}",
            null,
            [
                'target_user_id' => $user->id,
                'role_id' => $roleId,
                'role_name' => $roleName,
                'campus_id' => $campusId,
                'department_id' => $departmentId,
                'assigned_by' => $assignedBy,
            ],
            null,
            'success',
            $assignedBy
        );

        if ($sendNotification) {
            $this->notifyUserOfAccessAssignment($user, [
                [
                    'role_id' => $roleId,
                    'campus_id' => $campusId,
                    'department_id' => $departmentId,
                ],
            ], $assignedBy);
        }

        $this->reconcileStaffEmploymentDepartment($user);
    }

    public function revokeRoleFromUser(User $user, int $roleId, ?int $revokedBy = null): void
    {
        $roleName = DB::table('roles')->where('id', $roleId)->value('role_name');

        DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where('role_id', $roleId)
            ->delete();

        $this->audit()->log(
            'rbac.role.revoked',
            'user_roles',
            "{$user->id}:{$roleId}",
            ['role_id' => $roleId, 'role_name' => $roleName],
            null,
            null,
            'success',
            $revokedBy
        );
    }

    /**
     * @deprecated Direct user permissions were removed; access is role-based only.
     */
    public function assignPermissionToUser(User $user, int $permissionId, ?int $campusId = null, ?int $departmentId = null, ?int $grantedBy = null): void
    {
        // no-op - permissions catalog is code-owned; assign roles instead
    }

    /**
     * @deprecated Direct user permissions were removed; access is role-based only.
     */
    public function revokePermissionFromUser(User $user, int $permissionId, ?int $revokedBy = null): void
    {
        // no-op
    }

    /**
     * @param  list<array{role_id: int, department_id?: int|null, campus_id?: int|null}>  $assignments
     * @param  list<array{permission: string, department_id?: int|null, campus_id?: int|null}>  $permissionGrants
     */
    public function syncUserAccess(
        User $user,
        array $assignments,
        array $permissionGrants,
        int $assignedBy,
    ): void {
        DB::table('user_roles')->where('user_id', $user->id)->delete();

        foreach ($assignments as $assignment) {
            $this->assignRoleToUser(
                $user,
                (int) $assignment['role_id'],
                ! empty($assignment['campus_id']) ? (int) $assignment['campus_id'] : null,
                ! empty($assignment['department_id']) ? (int) $assignment['department_id'] : null,
                $assignedBy
            );
        }

        $this->audit()->log(
            'rbac.user.access_synced',
            'users',
            $user->id,
            null,
            [
                'assignments' => $assignments,
                'permission_grants' => [],
            ],
            'User platform access updated by administrator',
            'success',
            $assignedBy
        );

        if ($assignments !== []) {
            $this->notifyUserOfAccessAssignment($user, $assignments, $assignedBy);
        }

        $this->reconcileStaffEmploymentDepartment($user);
    }

    /**
     * Align HR staff.department_id with platform role assignments - never invent a default.
     */
    public function reconcileStaffEmploymentDepartment(User $user): void
    {
        $staff = $user->relationLoaded('staff') ? $user->staff : $user->staff()->first();

        if (! $staff) {
            return;
        }

        $departmentIds = DB::table('user_roles')
            ->where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->whereNotNull('department_id')
            ->pluck('department_id')
            ->unique()
            ->values();

        $targetDepartmentId = $departmentIds->isEmpty()
            ? null
            : (int) $departmentIds->first();

        if ((int) ($staff->department_id ?? 0) !== ($targetDepartmentId ?? 0)) {
            $staff->update(['department_id' => $targetDepartmentId]);
        }
    }

    /**
     * @return list<array{permission: string, department_id: ?int, campus_id: ?int, label: string}>
     */
    public function getUserModulePermissionGrants(User $user): array
    {
        return [];
    }

    public function permissionRequiresDepartment(string $permissionKey): bool
    {
        $module = collect(config('tich-dashboards.modules', []))
            ->firstWhere('permission', $permissionKey);

        return ($module['scope'] ?? 'department') === 'department';
    }

    public function roleAllowsInstitutionWideAssignment(string $roleName): bool
    {
        return in_array($roleName, config('tich.institution_wide_roles', []), true);
    }

    /**
     * @return \Illuminate\Support\Collection<string, string> slug => permission key
     */
    public function dashboardModuleSlugMap(): \Illuminate\Support\Collection
    {
        return collect(config('tich-dashboards.modules', []))
            ->unique('permission')
            ->mapWithKeys(fn (array $module) => [
                $this->resolvePermissionSlug($module['permission']) => $module['permission'],
            ]);
    }

    public function assignDefaultRole(User $user): void
    {
        $roleName = config("tich.default_roles.{$user->user_type}");

        if (! $roleName) {
            return;
        }

        $roleId = app(RbacCatalogService::class)->roleIdByName($roleName);

        if ($roleId) {
            $this->assignRoleToUser($user, $roleId);
        }
    }

    /**
     * Active users who hold at least one of the given role names in user_roles.
     * Users with no role assignments are never included (department membership alone is not enough).
     *
     * @param  list<string>  $roleNames
     * @return list<int>
     */
    public function activeUserIdsWithRoles(array $roleNames): array
    {
        $roleNames = array_values(array_unique(array_filter(array_map(
            static fn ($name) => trim((string) $name),
            $roleNames,
        ))));

        if ($roleNames === []) {
            return [];
        }

        return DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->whereIn('r.role_name', $roleNames)
            ->where('u.is_active', 1)
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->distinct()
            ->pluck('ur.user_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Recipients for operational HR alerts (emails / in-app). Role-backed only.
     *
     * @return list<int>
     */
    public function hrNotifierUserIds(bool $includeExecutives = true): array
    {
        $roles = ['HR Manager', 'Assistant HR Manager'];

        if ($includeExecutives) {
            $roles = array_merge($roles, ['Super Admin', 'CEO']);
        }

        return $this->activeUserIdsWithRoles($roles);
    }

    /**
     * Recipients for administration compliance / licence expiry alerts.
     *
     * @return list<int>
     */
    public function administrationNotifierUserIds(bool $includeExecutives = true): array
    {
        $roles = ['Administration Manager', 'Assistant Administrator'];

        if ($includeExecutives) {
            $roles = array_merge($roles, ['Super Admin', 'CEO']);
        }

        return $this->activeUserIdsWithRoles($roles);
    }

    /**
     * One HR Manager contact for employee-facing copy (named role only).
     */
    public function primaryHrManagerStaff(): ?Staff
    {
        return Staff::query()
            ->excludePlatformOperators()
            ->whereHas('user', function ($query) {
                $query->where('is_active', 1)
                    ->whereHas('roles', function ($roleQuery) {
                        $roleQuery->where('roles.role_name', 'HR Manager');
                    });
            })
            ->orderBy('id')
            ->first();
    }

    public function primaryHrManagerDisplayName(): string
    {
        $staff = $this->primaryHrManagerStaff();
        if ($staff === null) {
            return 'the HR team';
        }

        $parts = array_values(array_filter([
            trim((string) $staff->title),
            trim($staff->fullName()),
        ]));

        return $parts === [] ? 'the HR team' : implode(' ', $parts);
    }

    private function userHasPermissionSlug(User $user, string $slug): bool
    {
        $roleRows = DB::table('user_roles as ur')
            ->join('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('ur.user_id', $user->id)
            ->where(function ($query) {
                $query->whereNull('ur.expires_at')
                    ->orWhere('ur.expires_at', '>', now());
            })
            ->get(['r.role_name', 'r.module_key']);

        if ($roleRows->isEmpty()) {
            return false;
        }

        $catalog = app(RbacCatalogService::class);

        foreach ($roleRows as $row) {
            if ($catalog->roleRecordGrantsSlug($row->role_name, $row->module_key, $slug)) {
                return true;
            }
        }

        return false;
    }

    private function userHasPermissionPrefix(User $user, string $slug): bool
    {
        $parts = explode('_', $slug);
        if (count($parts) < 3) {
            return false;
        }

        array_pop($parts);
        $prefix = implode('_', $parts).'_';

        $permissions = $this->getUserPermissions($user);

        foreach ($permissions as $permission) {
            if (str_starts_with($permission->slug ?? $permission['slug'], $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function hasPermissionViaDepartmentModule(User $user, string $permission): bool
    {
        $moduleKey = app(DepartmentModuleService::class)->moduleKeyForPermission($permission);

        if (! $moduleKey) {
            return false;
        }

        // Belonging to a department that runs Academics (etc.) is not enough; the user's role must
        // include that module (e.g. Driver / procurement-only must not inherit academics.read).
        if (! $this->userHasRoleForDepartmentModule($user, $moduleKey)) {
            return false;
        }

        $departmentIds = $this->getUserDepartmentIds($user);

        if ($departmentIds === []) {
            return false;
        }

        $assignedByDepartment = app(DepartmentModuleService::class)
            ->assignedModulesByDepartmentIds($departmentIds);

        foreach ($departmentIds as $departmentId) {
            if (in_array($moduleKey, $assignedByDepartment[$departmentId] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether any of the user's roles grant access to tools for this department module key
     * (matches tich-department-modules assignment keys such as procurement, academics, hr).
     */
    public function userHasRoleForDepartmentModule(User $user, string $departmentModuleKey): bool
    {
        if ($this->isPlatformAdministrator($user)) {
            return true;
        }

        $departmentModuleKey = trim($departmentModuleKey);
        if ($departmentModuleKey === '') {
            return false;
        }

        $eligibleRbacModules = $this->rbacModulesForDepartmentModule($departmentModuleKey);
        $catalog = app(RbacCatalogService::class);

        foreach ($this->getUserRoles($user) as $role) {
            $roleName = (string) ($role['role_name'] ?? '');
            if ($roleName === '') {
                continue;
            }

            $definition = $catalog->definitionForRole($roleName);
            if ($definition) {
                $roleModules = $definition['permission_modules'] ?? [];
                if (array_intersect($eligibleRbacModules, $roleModules) !== []) {
                    return true;
                }
            }

            $recordModuleKey = (string) ($role['module_key'] ?? '');
            if ($recordModuleKey !== '' && $recordModuleKey === $departmentModuleKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function rbacModulesForDepartmentModule(string $departmentModuleKey): array
    {
        $modules = [$departmentModuleKey];

        foreach (config('tich-department-modules.dashboard_permission_modules', []) as $permissionKey => $deptKeys) {
            if ($deptKeys === null) {
                continue;
            }

            $keys = is_array($deptKeys) ? $deptKeys : [$deptKeys];
            if (! in_array($departmentModuleKey, $keys, true)) {
                continue;
            }

            $prefix = explode('.', (string) $permissionKey, 2)[0];
            $modules[] = match ($prefix) {
                'academics' => 'academics',
                'admissions', 'students' => 'admin',
                'finance' => 'finance',
                'hr' => 'hr',
                'qa' => 'qa',
                'administration' => 'administration',
                'procurement' => 'procurement',
                'logistics' => 'logistics',
                'research' => 'research',
                'ict', 'marketing' => 'ict',
                'monitoring_evaluation' => 'monitoring_evaluation',
                'dashboard' => 'core',
                default => $prefix,
            };
        }

        if ($departmentModuleKey === 'portal' || $departmentModuleKey === 'site_settings') {
            $modules[] = 'portal';
            $modules[] = 'site_settings';
        }

        return array_values(array_unique(array_filter($modules)));
    }

    /**
     * @param  list<array{role_id: int, department_id?: int|null, campus_id?: int|null}>  $assignments
     */
    private function notifyUserOfAccessAssignment(User $user, array $assignments, ?int $assignedBy): void
    {
        $roleIds = collect($assignments)->pluck('role_id')->filter()->unique()->values();
        $departmentIds = collect($assignments)->pluck('department_id')->filter()->unique()->values();
        $campusIds = collect($assignments)->pluck('campus_id')->filter()->unique()->values();

        $roleNames = DB::table('roles')->whereIn('id', $roleIds)->pluck('role_name', 'id');
        $departmentNames = DB::table('departments')->whereIn('id', $departmentIds)->pluck('dept_name', 'id');
        $campusNames = DB::table('campuses')->whereIn('id', $campusIds)->pluck('campus_name', 'id');

        $lines = [];
        foreach ($assignments as $assignment) {
            $roleId = (int) ($assignment['role_id'] ?? 0);
            $line = $roleNames[$roleId] ?? 'Assigned role';

            $departmentId = $assignment['department_id'] ?? null;
            if ($departmentId) {
                $line .= ' · '.($departmentNames[$departmentId] ?? 'Department #'.$departmentId);
            } else {
                $line .= ' · Institution-wide';
            }

            $campusId = $assignment['campus_id'] ?? null;
            if ($campusId) {
                $line .= ' · '.($campusNames[$campusId] ?? 'Campus #'.$campusId);
            }

            $lines[] = $line;
        }

        $body = 'You have been assigned the following department and role access on TICH ERP:'."\n\n"
            .implode("\n", $lines)
            ."\n\nSign in to open your department dashboards and tools.";

        if ($assignedBy) {
            $assigner = User::query()->with('staff')->find($assignedBy);
            if ($assigner) {
                $body .= "\n\nAssigned by: ".$assigner->displayName();
            }
        }

        $this->notificationService->notifyUser(
            $user->id,
            'Your ERP access has been updated',
            $body,
            'user_roles',
            (string) $user->id,
            'normal',
            route('dashboard'),
        );
    }
}
