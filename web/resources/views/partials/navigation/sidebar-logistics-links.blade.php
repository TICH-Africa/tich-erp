@can('logistics.read')
    @include('partials.navigation.sidebar-link', [
        'href' => route('logistics.dashboard'),
        'label' => 'Logistics dashboard',
        'icon' => 'package',
        'active' => request()->routeIs('logistics.*'),
    ])
@endcan
@include('partials.navigation.sidebar-link', [
    'href' => route('employee.logistics.trip-requests.index'),
    'label' => 'Logistics',
    'icon' => 'clipboard-list',
    'active' => request()->routeIs('employee.logistics.*'),
])