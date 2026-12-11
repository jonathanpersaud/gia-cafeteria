@php
    use App\Enums\Role;
    // Menu items mirror the prototype.
    $items = match ($role) {
        Role::SuperAdmin => [
            ['Dashboard', 'admin.dashboard'], ['Students', 'students.index'], ['Families', 'families.index'], ['Bulk upload', 'bulk.index'],
            ['Barcode labels', 'labels.index'], ['Vendors & users', 'admin.users.index'], ['Transactions', 'transactions.index'],
            ['Parent messages', 'messages.index'], ['Settings', 'settings.edit'], ['Access log', 'admin.access-log'], ['Audit log', 'audit-log'],
        ],
        Role::HealthClinic => [
            ['Dashboard', 'clinic.dashboard'], ['Students', 'students.index'], ['Families', 'families.index'], ['Bulk upload', 'bulk.index'],
        ],
        Role::VendorManager => [
            ['Dashboard', 'vendor.dashboard'], ['Top-ups', 'vendor.top-ups.create'], ['Sibling transfer', 'vendor.transfer.create'], ['Holds', 'vendor.holds.index'],
            ['Cash-up', 'vendor.cash-up.show'], ['Voids', 'vendor.voids.index'], ['Reports', 'vendor.reports.index'], ['Quick-sale buttons', 'vendor.quick-sale.index'],
            ['Students', 'students.index'], ['Families', 'families.index'], ['Parent messages', 'messages.index'],
        ],
        Role::CounterStaff => [
            ['Counter', 'counter.home'], ['Today\'s sales', 'counter.recent'],
        ],
    };
    // students.index lights up on every students.* page; admin.dashboard only on itself.
    $areaPattern = function (string $route) {
        $prefix = \Illuminate\Support\Str::beforeLast($route, '.');

        return $prefix === $route || in_array($prefix, ['admin', 'vendor', 'clinic', 'counter'], true) ? $route : $prefix.'.*';
    };
@endphp
<ul class="nav">
    @foreach ($items as [$label, $route])
        <li>
            @if ($route)
                <a href="{{ route($route) }}" @class(['nav__link', 'is-active' => request()->routeIs($areaPattern($route))])>{{ $label }}</a>
            @else
                <span class="nav__link is-disabled">{{ $label }} <small>soon</small></span>
            @endif
        </li>
    @endforeach
</ul>
