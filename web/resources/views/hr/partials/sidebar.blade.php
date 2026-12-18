<aside class="tich-admin-sidebar" id="hr-admin-sidebar">
    @include('partials.navigation.sidebar-user')
    <p class="tich-admin-sidebar__title">HR Module</p>
    <nav class="tich-admin-sidebar__nav" aria-label="HR module navigation">
        @include('partials.navigation.sidebar-link', ['href' => route('hr.dashboard'), 'label' => 'Dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('hr.dashboard')])
        @include('partials.navigation.sidebar-link', ['href' => route('hr.calendar.index'), 'label' => 'Calendar', 'icon' => 'calendar', 'active' => request()->routeIs('hr.calendar.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('hr.staff.index'), 'label' => 'Staff Directory', 'icon' => 'users', 'active' => request()->routeIs('hr.staff.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('hr.archive.index'), 'label' => 'Staff Archive', 'icon' => 'archive', 'active' => request()->routeIs('hr.archive.*')])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.profile-changes.index'),
            'label' => 'Profile changes',
            'icon' => 'clipboard-check',
            'active' => request()->routeIs('hr.profile-changes.*'),
            'badgeKey' => 'profile-changes',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.attendance.index'),
            'label' => 'Attendance reviews',
            'icon' => 'clock',
            'active' => request()->routeIs('hr.attendance.*'),
            'badgeKey' => 'attendance',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.time-logs.index'),
            'label' => 'Time sheets',
            'icon' => 'calendar',
            'active' => request()->routeIs('hr.time-logs.*'),
            'badgeKey' => 'time-logs',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.wfh.index'),
            'label' => 'Work from home',
            'icon' => 'home',
            'active' => request()->routeIs('hr.wfh.*'),
            'badgeKey' => 'wfh',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.onboarding.index'),
            'label' => 'Onboarding',
            'icon' => 'user-plus',
            'active' => request()->routeIs('hr.onboarding.*'),
            'badgeKey' => 'onboarding',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.contracts.index'),
            'label' => 'Contracts',
            'icon' => 'file-text',
            'active' => request()->routeIs('hr.contracts.*'),
            'badgeKey' => 'contracts',
        ])
        @include('partials.navigation.sidebar-logistics-links')
        @include('partials.navigation.department-budgeting-link', ['module' => 'hr'])
        @include('partials.navigation.department-technical-plan-link', ['module' => 'hr'])
        @include('partials.navigation.department-finance-policy-sign-link', ['module' => 'hr'])
        @include('partials.navigation.department-me-reports-link', ['module' => 'hr'])
        @include('partials.navigation.sidebar-link', ['href' => route('hr.vacancies.index'), 'label' => 'Vacancies', 'icon' => 'briefcase', 'active' => request()->routeIs('hr.vacancies.*')])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.recruitment.index'),
            'label' => 'Recruitment',
            'icon' => 'user-search',
            'active' => request()->routeIs('hr.recruitment.*'),
            'badgeKey' => 'recruitment',
        ])

        @php
            $leaveRoutesActive = request()->routeIs('hr.leave.*');
            $leaveSidebarItems = [
                [
                    'href' => route('hr.leave.index'),
                    'label' => 'Leave requests',
                    'icon' => 'clipboard-list',
                    'active' => request()->routeIs('hr.leave.index') || request()->routeIs('hr.leave.show'),
                    'badgeKey' => 'leave.requests',
                ],
            ];
            if (auth()->user()?->hasPermission('hr.manage_leave')) {
                $leaveSidebarItems[] = [
                    'href' => route('hr.leave.apply.create'),
                    'label' => 'Apply for employee',
                    'icon' => 'user-plus',
                    'active' => request()->routeIs('hr.leave.apply.*'),
                ];
            }
            $leaveSidebarItems = array_merge($leaveSidebarItems, [
                [
                    'href' => route('hr.leave.overview'),
                    'label' => 'Leave overview',
                    'icon' => 'clipboard-check',
                    'active' => request()->routeIs('hr.leave.overview'),
                ],
                [
                    'href' => route('hr.leave.employees'),
                    'label' => 'All employees',
                    'icon' => 'users',
                    'active' => request()->routeIs('hr.leave.employees'),
                ],
            ]);
        @endphp

        @include('partials.navigation.sidebar-group', [
            'label' => 'Leave',
            'icon' => 'calendar-off',
            'open' => $leaveRoutesActive,
            'active' => $leaveRoutesActive,
            'badgeKey' => 'leave',
            'items' => $leaveSidebarItems,
        ])

        @include('partials.navigation.sidebar-group', [
            'label' => 'Payroll & tax',
            'icon' => 'wallet',
            'open' => request()->routeIs('hr.payroll.*', 'hr.p9-forms.*'),
            'active' => request()->routeIs('hr.payroll.*', 'hr.p9-forms.*'),
            'items' => [
                [
                    'href' => route('hr.payroll.index'),
                    'label' => 'Payroll',
                    'icon' => 'wallet',
                    'active' => request()->routeIs('hr.payroll.*'),
                ],
                [
                    'href' => route('hr.p9-forms.index'),
                    'label' => 'P9 Forms',
                    'icon' => 'file-text',
                    'active' => request()->routeIs('hr.p9-forms.*'),
                ],
            ],
        ])
        @can('finance.read')
            @include('partials.navigation.sidebar-link', ['href' => route('finance.employee.index'), 'label' => 'Finance: Employee', 'icon' => 'briefcase', 'active' => request()->routeIs('finance.employee.*', 'finance.payroll-integration.*'), 'muted' => true])
        @endcan
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.policies.index'),
            'label' => 'HR Policies',
            'icon' => 'shield-check',
            'active' => request()->routeIs('hr.policies.*'),
            'badgeKey' => 'policies',
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('hr.documents.index'),
            'label' => 'Staff Documents',
            'icon' => 'folder',
            'active' => request()->routeIs('hr.documents.index') || request()->routeIs('hr.documents.show') || request()->routeIs('hr.staff.documents.*'),
            'badgeKey' => 'documents',
        ])
        @include('partials.navigation.sidebar-group', [
            'label' => 'Offboarding',
            'icon' => 'log-out',
            'open' => request()->routeIs('hr.offboarding.*'),
            'active' => request()->routeIs('hr.offboarding.*'),
            'badgeKey' => 'offboarding',
            'items' => [
                [
                    'href' => route('hr.offboarding.index'),
                    'label' => 'Exit clearance',
                    'icon' => 'log-out',
                    'active' => request()->routeIs('hr.offboarding.index')
                        || request()->routeIs('hr.offboarding.create')
                        || request()->routeIs('hr.offboarding.show'),
                ],
                [
                    'href' => route('hr.offboarding.questionnaires.templates.index'),
                    'label' => 'Questionnaire templates',
                    'icon' => 'clipboard-list',
                    'active' => request()->routeIs('hr.offboarding.questionnaires.templates.*'),
                ],
                [
                    'href' => route('hr.offboarding.questionnaires.invitations.index'),
                    'label' => 'Questionnaires sent',
                    'icon' => 'inbox',
                    'active' => request()->routeIs('hr.offboarding.questionnaires.invitations.*'),
                    'badgeKey' => 'offboarding.questionnaires',
                ],
            ],
        ])
        @include('partials.navigation.sidebar-link', ['href' => route('hr.training.index'), 'label' => 'Training', 'icon' => 'presentation', 'active' => request()->routeIs('hr.training.*')])

        @can('hr.manage_performance')
            @include('partials.navigation.sidebar-group', [
                'label' => 'Performance',
                'icon' => 'clipboard-check',
                'open' => request()->routeIs('hr.appraisals.*'),
                'active' => request()->routeIs('hr.appraisals.*'),
                'badgeKey' => 'appraisals',
                'items' => [
                    [
                        'href' => route('hr.appraisals.index'),
                        'label' => 'Appraisals',
                        'icon' => 'clipboard-list',
                        'active' => request()->routeIs('hr.appraisals.index') || request()->routeIs('hr.appraisals.show'),
                        'badgeKey' => 'appraisals',
                    ],
                    [
                        'href' => route('hr.appraisals.cycles'),
                        'label' => 'Cycles',
                        'icon' => 'calendar',
                        'active' => request()->routeIs('hr.appraisals.cycles*'),
                    ],
                    [
                        'href' => route('hr.appraisals.corporate-goals'),
                        'label' => 'Corporate goals',
                        'icon' => 'flag',
                        'active' => request()->routeIs('hr.appraisals.corporate-goals*'),
                    ],
                ],
            ])
        @endcan

        @php
            $erRoutesActive = request()->routeIs('hr.employee-relations.*');
        @endphp

        @include('partials.navigation.sidebar-group', [
            'label' => 'Employee Relations',
            'icon' => 'users',
            'open' => $erRoutesActive,
            'active' => $erRoutesActive,
            'badgeKey' => 'employee-relations',
            'items' => [
                [
                    'href' => route('hr.employee-relations.disciplinary.index'),
                    'label' => 'Disciplinary',
                    'icon' => 'alert-triangle',
                    'active' => request()->routeIs('hr.employee-relations.disciplinary.*'),
                ],
                [
                    'href' => route('hr.employee-relations.grievances.index'),
                    'label' => 'Grievances',
                    'icon' => 'message-square',
                    'active' => request()->routeIs('hr.employee-relations.grievances.*'),
                    'badgeKey' => 'grievances',
                ],
                [
                    'href' => route('hr.employee-relations.feedback.index'),
                    'label' => 'Feedback',
                    'icon' => 'feedback',
                    'active' => request()->routeIs('hr.employee-relations.feedback.*'),
                    'badgeKey' => 'feedback',
                ],
            ],
        ])
    </nav>
    <div class="tich-admin-sidebar__footer">
        @include('partials.navigation.sidebar-link', ['href' => route('employee.dashboard'), 'label' => 'Back to my employee portal', 'icon' => 'arrow-left', 'muted' => true])
    </div>
</aside>
