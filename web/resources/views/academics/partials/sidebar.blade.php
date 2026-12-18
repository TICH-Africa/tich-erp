@php
    // A department HOD works from their own portal menu, wherever inside academics they land.
    $accessService = app(\App\Services\AcademicsAccessService::class);
    $hodDepartment = auth()->user() !== null && isset($department) && $accessService->isDepartmentHod(auth()->user())
        ? $accessService->primaryLearningDepartment(auth()->user(), $department)
        : null;
@endphp
@if (request()->routeIs('departments.academics.programs.curriculum') && ! empty($curriculumSidebarNavigation) && ! empty($program))
    @include('academics.partials.program-curriculum-sidebar', [
        'program' => $program,
        'curriculumSidebarNavigation' => $curriculumSidebarNavigation,
    ])
@elseif (! empty($learningDepartment))
    @php
        $departmentDashboard = app(\App\Services\DepartmentDashboardService::class);
    @endphp
    @include('departments.partials.sidebar', [
        'department' => $learningDepartment,
        'sidebarNavigation' => $departmentDashboard->sidebarNavigation(auth()->user(), $learningDepartment),
        'categoryLabel' => fn (\App\Models\Department $dept) => $departmentDashboard->categoryLabel($dept),
    ])
@elseif ($hodDepartment !== null)
    @php
        $departmentDashboard = app(\App\Services\DepartmentDashboardService::class);
    @endphp
    @include('departments.partials.sidebar', [
        'department' => $hodDepartment,
        'sidebarNavigation' => $departmentDashboard->sidebarNavigation(auth()->user(), $hodDepartment),
        'categoryLabel' => fn (\App\Models\Department $dept) => $departmentDashboard->categoryLabel($dept),
    ])
@else
    @php
        $attendanceBadgeKey = auth()->user()?->hasAnyRole(['Academic Registrar', 'Super Admin'])
            ? 'attendance-ledger.registrar'
            : 'attendance-ledger.hod';
    @endphp
    <aside class="tich-admin-sidebar" id="academics-admin-sidebar">
        @include('partials.navigation.sidebar-user')
        <p class="tich-admin-sidebar__title">{{ $department->dept_name }}</p>
        <p class="tich-caption">Academics &amp; curriculum</p>

        <nav class="tich-admin-sidebar__nav">
            @php
                $hub = \App\Support\AcademicsRouteParams::for([
                    'learning_department' => request()->integer('learning_department') ?: null,
                ]);

                $canReviewWorkplans = auth()->user()?->hasAnyRole(['Academic Registrar', 'Super Admin', 'Head of Academics']);

                $suggestionsOnly = app(\App\Services\AcademicsAccessService::class)->isSuggestionsOnly(auth()->user());
                $canManageStudentServices = auth()->user()?->hasAnyRole(['Academic Registrar', 'Super Admin', 'Head of Academics']);
                $canReviewDeferments = auth()->user()?->hasAnyRole(['Academic Registrar', 'Dean of Students', 'Super Admin', 'Head of Academics']);
                $canReviewLessonPlans = auth()->user()?->hasAnyRole(['Academic Registrar', 'Dean of Students', 'Super Admin']);
            @endphp

            @can('academics.read')
                @unless ($suggestionsOnly)
                    @include('partials.navigation.sidebar-link', [
                        'href' => route('departments.academics.dashboard', $hub),
                        'label' => 'Overview',
                        'icon' => 'dashboard',
                        'active' => request()->routeIs('departments.academics.dashboard'),
                    ])

                    @include('partials.navigation.sidebar-link', [
                        'href' => route('departments.academics.applications.index', $hub),
                        'label' => 'Application review',
                        'icon' => 'clipboard-list',
                        'active' => request()->routeIs('departments.academics.applications.*'),
                        'badgeKey' => 'applications.pending',
                    ])

                    @include('partials.navigation.sidebar-link', [
                        'href' => route('departments.academics.departments.index', $hub),
                        'label' => 'Learning Departments',
                        'icon' => 'building-2',
                        'active' => request()->routeIs('departments.academics.departments.*'),
                    ])

                    @include('partials.navigation.sidebar-group', [
                        'label' => 'Assessment & Exams',
                        'icon' => 'clipboard-check',
                        'flat' => true,
                        'badgeKey' => 'assessment',
                        'items' => array_values(array_filter([
                            [
                                'href' => route('departments.academics.attendance-ledger.index', $hub),
                                'label' => 'Attendance ledger',
                                'icon' => 'clipboard-check',
                                'active' => request()->routeIs('departments.academics.attendance-ledger.*'),
                                'badgeKey' => $attendanceBadgeKey,
                            ],
                            [
                                'href' => route('departments.academics.clearance.index', $hub),
                                'label' => 'Academic clearance',
                                'icon' => 'check-circle',
                                'active' => request()->routeIs('departments.academics.clearance.*'),
                            ],
                            [
                                'href' => route('departments.academics.performance.index', $hub),
                                'label' => 'Performance terminal',
                                'icon' => 'bar-chart',
                                'active' => request()->routeIs('departments.academics.performance.*'),
                            ],
                            [
                                'href' => route('departments.academics.special-exam-requests.index', $hub),
                                'label' => 'Special exam requests',
                                'icon' => 'file-text',
                                'active' => request()->routeIs('departments.academics.special-exam-requests.*'),
                                'badgeKey' => 'special-exam-requests.pending',
                            ],
                            [
                                'href' => route('departments.academics.supplementary-requests.index', $hub),
                                'label' => 'Supplementary requests',
                                'icon' => 'refresh-cw',
                                'active' => request()->routeIs('departments.academics.supplementary-requests.*'),
                                'badgeKey' => 'supplementary-requests.pending',
                            ],
                            $accessService->canApproveRegistry(auth()->user()) ? [
                                'href' => route('departments.academics.unit-allocations.index', $hub),
                                'label' => 'Unit allocation approvals',
                                'icon' => 'badge-check',
                                'active' => request()->routeIs('departments.academics.unit-allocations.*'),
                                'badgeKey' => 'unit-allocations.pending',
                            ] : null,
                        ])),
                    ])
                @endunless

                @include('partials.navigation.sidebar-group', [
                    'label' => 'Student voice',
                    'icon' => 'clipboard-list',
                    'flat' => true,
                    'badgeKey' => 'student-voice',
                    'items' => array_values(array_filter([
                        [
                            'href' => route('departments.academics.suggestions.index', $hub),
                            'label' => 'Suggestion box',
                            'icon' => 'clipboard-list',
                            'active' => request()->routeIs('departments.academics.suggestions.*'),
                            'badgeKey' => 'suggestions.open',
                        ],
                        $canReviewDeferments ? [
                            'href' => route('departments.academics.lifecycle-requests.index', $hub),
                            'label' => 'Deferment requests',
                            'icon' => 'refresh-cw',
                            'active' => request()->routeIs('departments.academics.lifecycle-requests.*'),
                            'badgeKey' => 'lifecycle.pending',
                        ] : null,
                    ])),
                ])

                @unless ($suggestionsOnly)
                    @if ($canManageStudentServices)
                        @include('partials.navigation.sidebar-group', [
                            'label' => 'Student services',
                            'icon' => 'users',
                            'flat' => true,
                            'items' => [
                                [
                                    'href' => route('academics.students.index'),
                                    'label' => 'Student Directory',
                                    'icon' => 'book-open',
                                    'active' => request()->routeIs('academics.students.*'),
                                ],
                                [
                                    'href' => route('academics.alumni.index'),
                                    'label' => 'Alumni',
                                    'icon' => 'users',
                                    'active' => request()->routeIs('academics.alumni.*'),
                                ],
                                [
                                    'href' => route('departments.academics.profile-changes.index', $hub),
                                    'label' => 'Profile approvals',
                                    'icon' => 'user',
                                    'active' => request()->routeIs('departments.academics.profile-changes.*'),
                                ],
                                [
                                    'href' => route('departments.academics.transcript-requests.index', $hub),
                                    'label' => 'Transcript requests',
                                    'icon' => 'file-text',
                                    'active' => request()->routeIs('departments.academics.transcript-requests.*'),
                                ],
                                [
                                    'href' => route('departments.academics.document-requests.index', $hub),
                                    'label' => 'Document requests',
                                    'icon' => 'folder',
                                    'active' => request()->routeIs('departments.academics.document-requests.*'),
                                ],
                                [
                                    'href' => route('departments.academics.evaluation-windows.index', $hub),
                                    'label' => 'Evaluations',
                                    'icon' => 'clipboard-check',
                                    'active' => request()->routeIs('departments.academics.evaluation-windows.*'),
                                ],
                            ],
                        ])
                    @endif

                    @include('partials.navigation.sidebar-group', [
                        'label' => 'Planning',
                        'icon' => 'calendar',
                        'flat' => true,
                        'items' => array_values(array_filter([
                            [
                                'href' => route('departments.academics.calendar.index', $hub),
                                'label' => 'Academic calendar',
                                'icon' => 'calendar',
                                'active' => request()->routeIs('departments.academics.calendar.*'),
                            ],
                            $canReviewWorkplans ? [
                                'href' => route('departments.academics.workplans.index', $hub),
                                'label' => 'Workplans',
                                'icon' => 'file-text',
                                'active' => request()->routeIs('departments.academics.workplans.*'),
                            ] : null,
                            $canReviewLessonPlans ? [
                                'href' => route('departments.academics.lesson-plans.audit', $hub),
                                'label' => 'Lesson plans',
                                'icon' => 'notebook',
                                'active' => request()->routeIs('departments.academics.lesson-plans.*'),
                            ] : null,
                        ])),
                    ])

                    @include('partials.navigation.sidebar-section', ['label' => 'Planning & budget'])
                    @include('partials.navigation.sidebar-logistics-links')
                    @include('partials.navigation.department-budgeting-link', ['module' => 'academics'])
                    @include('partials.navigation.department-technical-plan-link', ['module' => 'academics'])
                    @include('partials.navigation.department-finance-policy-sign-link', ['module' => 'academics'])
                    @include('partials.navigation.department-me-reports-link', ['module' => 'academics'])
                @endunless
            @endcan

            <p class="tich-admin-sidebar__section">Navigation</p>
            @include('partials.navigation.sidebar-link', [
                'href' => $suggestionsOnly
                    ? route('departments.academics.suggestions.index', $hub)
                    : route('departments.academics.dashboard', $hub),
                'label' => $department->dept_name.' hub',
                'icon' => 'layout-grid',
                'muted' => true,
            ])
        </nav>
    </aside>
@endif
