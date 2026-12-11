@php
    use App\Enums\Role;
    // Menu items mirror the prototype. Screens not built yet are shown as "soon".
    $items = match ($role) {
        Role::SuperAdmin => [
            ['Dashboard', 'admin.dashboard'], ['Students', null], ['Families', null], ['Bulk upload', null],
            ['Barcode labels', null], ['Vendors & users', 'admin.users.index'], ['Transactions', null],
            ['Parent messages', null], ['Settings', null], ['Access log', 'admin.access-log'], ['Audit log', null],
        ],
        Role::HealthClinic => [
            ['Dashboard', 'clinic.dashboard'], ['Students', null], ['Families', null], ['Bulk upload', null],
        ],
        Role::VendorManager => [
            ['Dashboard', 'vendor.dashboard'], ['Top-ups', 'vendor.top-ups.create'], ['Sibling transfer', null], ['Holds', null],
            ['Cash-up', null], ['Voids', null], ['Reports', null], ['Quick-sale buttons', null],
            ['Students', null], ['Families', null], ['Parent messages', null],
        ],
        Role::CounterStaff => [
            ['Counter', 'counter.home'],
        ],
    };
@endphp
<ul class="nav">
    @foreach ($items as [$label, $route])
        <li>
            @if ($route)
                <a href="{{ route($route) }}" @class(['nav__link', 'is-active' => request()->routeIs(substr_count($route, '.') > 1 ? \Illuminate\Support\Str::beforeLast($route, '.').'.*' : $route)])>{{ $label }}</a>
            @else
                <span class="nav__link is-disabled">{{ $label }} <small>soon</small></span>
            @endif
        </li>
    @endforeach
</ul>
