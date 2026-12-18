<aside class="tich-admin-sidebar" id="logistics-admin-sidebar">
    @include('partials.navigation.sidebar-user')
    <p class="tich-admin-sidebar__title">Logistics</p>
    <nav class="tich-admin-sidebar__nav" aria-label="Logistics module navigation">
        @include('partials.navigation.sidebar-link', ['href' => route('logistics.dashboard'), 'label' => 'Dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('logistics.dashboard')])
        @include('partials.navigation.sidebar-link', [
            'href' => route('logistics.vehicles.index'),
            'label' => 'Vehicles',
            'icon' => 'package',
            'active' => request()->routeIs('logistics.vehicles.*'),
        ])
        @include('partials.navigation.sidebar-link', [
            'href' => route('logistics.trip-requests.index'),
            'label' => 'Trip requests',
            'icon' => 'clipboard-list',
            'active' => request()->routeIs('logistics.trip-requests.*'),
            'badgeKey' => 'trip_requests.pending_driver',
        ])
    </nav>
    <div class="tich-admin-sidebar__footer">
        @include('partials.navigation.sidebar-link', ['href' => route('employee.dashboard'), 'label' => 'Back to my employee portal', 'icon' => 'arrow-left', 'muted' => true])
    </div>
</aside>