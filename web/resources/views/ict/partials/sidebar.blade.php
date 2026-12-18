<aside class="tich-admin-sidebar" id="ict-admin-sidebar">
    @include('partials.navigation.sidebar-user')
    <p class="tich-admin-sidebar__title">ICT</p>
    <nav class="tich-admin-sidebar__nav" aria-label="ICT module navigation">
        @include('partials.navigation.sidebar-link', ['href' => route('ict.dashboard'), 'label' => 'Dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('ict.dashboard')])
        <p class="tich-admin-sidebar__title tich-mt-4">Platform Performance</p>
        @include('partials.navigation.sidebar-link', [
            'href' => route('ict.platform-performance.index'),
            'label' => 'Live metrics',
            'icon' => 'cpu',
            'active' => request()->routeIs('ict.platform-performance.*'),
        ])

        @include('partials.navigation.sidebar-logistics-links')
        @include('partials.navigation.department-budgeting-link', ['module' => 'ict'])
        @include('partials.navigation.department-technical-plan-link', ['module' => 'ict'])
        @include('partials.navigation.department-finance-policy-sign-link', ['module' => 'ict'])
        @include('partials.navigation.department-me-reports-link', ['module' => 'ict'])

        <p class="tich-admin-sidebar__title tich-mt-4">Website content</p>
        @can('site_settings.read')
            @include('partials.navigation.sidebar-link', ['href' => route('site-settings.index', ['panel' => 'general']), 'label' => 'Page backgrounds', 'icon' => 'settings', 'active' => request()->routeIs('site-settings.*')])
        @endcan
        @include('partials.navigation.sidebar-link', ['href' => route('ict.content.about.index'), 'label' => 'About Us', 'icon' => 'book-open', 'active' => request()->routeIs('ict.content.about.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.content.blogs.index'), 'label' => 'Blogs', 'icon' => 'layers', 'active' => request()->routeIs('ict.content.blogs.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.content.pages.index'), 'label' => 'Legal pages', 'icon' => 'file-text', 'active' => request()->routeIs('ict.content.pages.*'), 'badgeKey' => 'pages'])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.content.events.index'), 'label' => 'Events', 'icon' => 'calendar', 'active' => request()->routeIs('ict.content.events.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.content.courses.index'), 'label' => 'Courses', 'icon' => 'graduation-cap', 'active' => request()->routeIs('ict.content.courses.*')])

        @include('partials.navigation.sidebar-link', ['href' => route('ict.mobile-app.index'), 'label' => 'Mobile app releases', 'icon' => 'smartphone', 'active' => request()->routeIs('ict.mobile-app.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.efundi.index'), 'label' => 'e-Fundi opportunities', 'icon' => 'briefcase', 'active' => request()->routeIs('ict.efundi.*')])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.registration-invites.index'), 'label' => 'ERP registration invites', 'icon' => 'mail', 'active' => request()->routeIs('ict.registration-invites.*'), 'badgeKey' => 'invites'])
        @include('partials.navigation.sidebar-link', ['href' => route('ict.student-invites.index'), 'label' => 'Student portal invites', 'icon' => 'mail', 'active' => request()->routeIs('ict.student-invites.*'), 'badgeKey' => 'student_invites'])
        @can('users.access.manage')
            @include('partials.navigation.sidebar-link', ['href' => route('ict.users.index'), 'label' => 'Users & access', 'icon' => 'users', 'active' => request()->routeIs('ict.users.*')])
            @include('partials.navigation.sidebar-link', ['href' => route('ict.roles.index'), 'label' => 'User roles', 'icon' => 'shield', 'active' => request()->routeIs('ict.roles.*', 'ict.role-categories.*')])
        @endcan
    </nav>
    <div class="tich-admin-sidebar__footer">
        @include('partials.navigation.sidebar-link', ['href' => route('employee.dashboard'), 'label' => 'Back to my employee portal', 'icon' => 'arrow-left', 'muted' => true])
    </div>
</aside>
