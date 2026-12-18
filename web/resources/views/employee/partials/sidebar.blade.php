<aside class="tich-admin-sidebar" id="employee-admin-sidebar">
    @include('partials.navigation.sidebar-user')
    <p class="tich-admin-sidebar__title">My Employee Portal</p>
    <p class="tich-caption">{{ $staff->employee_number ?? '' }}</p>

    <nav class="tich-admin-sidebar__nav" aria-label="Employee portal navigation">
        @if ($employeeTimeLogHold ?? null)
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.time-logs.index'),
                'label' => 'Weekly Time Sheet',
                'icon' => 'calendar',
                'active' => request()->routeIs('employee.time-logs.*'),
            ])
        @else
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.profile.edit'),
                'label' => ($mustCompleteProfile ?? false) ? 'Complete profile' : 'Update profile',
                'icon' => 'clipboard-list',
                'active' => request()->routeIs('employee.profile.*'),
                'badgeKey' => ($mustCompleteProfile ?? false) ? null : 'profile-changes',
            ])

        @unless ($mustCompleteProfile ?? false)
            @include('partials.navigation.sidebar-link', ['href' => route('employee.dashboard'), 'label' => 'My profile', 'icon' => 'user', 'active' => request()->routeIs('employee.dashboard')])
            @include('partials.navigation.department-me-reports-link', ['module' => 'employee'])
            @include('partials.navigation.sidebar-logistics-links')
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.leave.index'),
                'label' => 'Apply for leave',
                'icon' => 'calendar-off',
                'active' => request()->routeIs('employee.leave.*'),
                'badgeKey' => 'leave.returned',
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.wfh.index'),
                'label' => 'Work from home',
                'icon' => 'home',
                'active' => request()->routeIs('employee.wfh.*'),
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.offboarding-questionnaires.index'),
                'label' => 'Offboarding questionnaire',
                'icon' => 'clipboard-list',
                'active' => request()->routeIs('employee.offboarding-questionnaires.*'),
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.appraisals.index'),
                'label' => 'Performance appraisals',
                'icon' => 'clipboard-check',
                'active' => request()->routeIs('employee.appraisals.*'),
                'badgeKey' => 'appraisals',
            ])
            @include('partials.navigation.sidebar-link', ['href' => route('employee.documents.index'), 'label' => 'My Documents', 'icon' => 'folder', 'active' => request()->routeIs('employee.documents.*')])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.finances.index'),
                'label' => 'Finances',
                'icon' => 'wallet',
                'active' => request()->routeIs('employee.finances.*'),
            ])
            @include('partials.navigation.sidebar-link', ['href' => route('employee.attendance.index'), 'label' => 'Clock in / out', 'icon' => 'clock', 'active' => request()->routeIs('employee.attendance.*')])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.time-logs.index'),
                'label' => 'Weekly Time Sheet',
                'icon' => 'calendar',
                'active' => request()->routeIs('employee.time-logs.*'),
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.concerns.index'),
                'label' => 'Concerns & issues',
                'icon' => 'shield',
                'active' => request()->routeIs('employee.concerns.*'),
                'badgeKey' => 'concerns',
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('employee.relations.feedback.index'),
                'label' => 'My feedback',
                'icon' => 'notebook',
                'active' => request()->routeIs('employee.relations.feedback.*'),
                'badgeKey' => 'feedback',
            ])
            @include('partials.navigation.sidebar-link', [
                'href' => route('policies.assigned'),
                'label' => 'HR Policies',
                'icon' => 'shield-check',
                'active' => request()->routeIs('policies.*'),
                'badgeKey' => 'policies',
            ])

            @if (auth()->user()->isTeachingStaff())
                @include('partials.navigation.sidebar-link', ['href' => route('staff.dashboard'), 'label' => 'Staff portal', 'icon' => 'book-open'])
            @endif
        @endunless
        @endif
    </nav>
    <div class="tich-admin-sidebar__footer">
        @unless ($mustCompleteProfile ?? false)
            @php
                $dashboardRoute = match (true) {
                    auth()->user()->hasRole('Super Admin') => route('dashboard'),
                    auth()->user()->hasPermission('finance.read') => route('finance.dashboard'),
                    auth()->user()->hasPermission('hr.read') => route('hr.dashboard'),
                    auth()->user()->hasPermission('administration.read') => route('administration.applications.index'),
                    auth()->user()->hasPermission('academics.read') => route('departments.academics.applications.index'),
                    auth()->user()->hasPermission('admissions.read') => route('administration.applications.index'),
                    auth()->user()->hasPermission('academics.read') => route('departments.academics.dashboard'),
                    auth()->user()->hasPermission('research.read') => route('research.dashboard'),
                    auth()->user()->hasPermission('qa.read') => route('qa.dashboard'),
                    auth()->user()->hasPermission('procurement.read') => route('procurement.dashboard'),
                    auth()->user()->hasPermission('logistics.read') => route('logistics.dashboard'),
                    default => route('dashboard'),
                };
            @endphp
            @include('partials.navigation.sidebar-link', ['href' => $dashboardRoute, 'label' => 'Main dashboard', 'icon' => 'home', 'muted' => true])
        @endunless
    </div>
</aside>
