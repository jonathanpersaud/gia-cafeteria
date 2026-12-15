@php
    use App\Enums\Role;
    // Menu items and order mirror the prototype. A screen whose route doesn't exist yet shows as "soon".
    $items = match ($role) {
        Role::SuperAdmin => [
            ['Dashboard', 'dashboard', 'admin.dashboard'],
            ['Students', 'students', 'students.index'],
            ['Families', 'families', 'families.index'],
            ['Bulk upload', 'upload', 'bulk.index'],
            ['Barcode labels', 'labels', 'labels.index'],
            ['Vendors', 'vendors', 'admin.vendors.index'],
            ['Users', 'staff', 'admin.users.index'],
            ['Transactions', 'ledger', 'transactions.index'],
            ['Parent messages', 'mail', 'messages.index'],
            ['Settings', 'settings', 'settings.edit'],
            ['Access log', 'audit', 'admin.access-log'],
            ['Audit log', 'audit', 'audit-log'],
        ],
        Role::HealthClinic => [
            ['Overview', 'dashboard', 'clinic.dashboard'],
            ['Students & allergies', 'students', 'students.index'],
            ['Families', 'families', 'families.index'],
            ['Bulk upload', 'upload', 'bulk.index'],
        ],
        Role::VendorManager => [
            ['Dashboard', 'dashboard', 'vendor.dashboard'],
            ['Top-up', 'topup', 'vendor.top-ups.create'],
            ['Sibling transfer', 'transfer', 'vendor.transfer.create'],
            ['Parent messages', 'mail', 'messages.index'],
            ['Holds & negatives', 'holds', 'vendor.holds.index'],
            ['Cash-up', 'cashup', 'vendor.cash-up.show'],
            ['Void approvals', 'voids', 'vendor.voids.index'],
            ['Reports', 'reports', 'vendor.reports.index'],
            ['Quick-sale items', 'items', 'vendor.quick-sale.index'],
            ['Student lookup', 'lookup', 'students.index'],
            ['Families', 'families', 'families.index'],
        ],
        Role::CounterStaff => [
            ['Counter', 'counter', 'counter.home'],
            ["Today's sales", 'ledger', 'counter.recent'],
        ],
    };
    // students.index lights up on every students.* page; dashboards only on themselves.
    $areaPattern = function (string $route) {
        $prefix = \Illuminate\Support\Str::beforeLast($route, '.');

        return $prefix === $route || in_array($prefix, ['admin', 'vendor', 'clinic', 'counter'], true) ? $route : $prefix.'.*';
    };
@endphp
@foreach ($items as [$label, $icon, $route])
    @if (Route::has($route))
        <a class="nav" href="{{ route($route) }}" aria-current="{{ request()->routeIs($areaPattern($route)) ? 'page' : 'false' }}"><x-icon :name="$icon" />{{ $label }}</a>
    @else
        <span class="nav off" title="Coming soon"><x-icon :name="$icon" />{{ $label }}</span>
    @endif
@endforeach
