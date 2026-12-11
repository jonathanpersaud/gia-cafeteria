@php
    use App\Enums\Role;
    // Menu items and order mirror the prototype. A screen whose route doesn't exist yet shows as "soon".
    $items = match ($role) {
        Role::SuperAdmin => [
            ['Dashboard', 'dashboard', 'admin.dashboard'],
            ['Students', 'students', 'admin.students.index'],
            ['Families', 'families', 'admin.families.index'],
            ['Bulk upload', 'upload', 'admin.upload.create'],
            ['Barcode labels', 'labels', 'admin.labels.index'],
            ['Vendors & users', 'vendors', 'admin.vendors.index'],
            ['Transactions', 'ledger', 'admin.transactions.index'],
            ['Parent messages', 'mail', 'admin.messages.index'],
            ['Settings', 'settings', 'admin.settings.edit'],
            ['Audit log', 'audit', 'admin.audit.index'],
        ],
        Role::HealthClinic => [
            ['Overview', 'dashboard', 'clinic.dashboard'],
            ['Students & allergies', 'students', 'clinic.students.index'],
            ['Families', 'families', 'clinic.families.index'],
            ['Bulk upload', 'upload', 'clinic.upload.create'],
            ['Barcode labels', 'labels', 'clinic.labels.index'],
        ],
        Role::VendorManager => [
            ['Dashboard', 'dashboard', 'vendor.dashboard'],
            ['Top-up', 'topup', 'vendor.top-ups.create'],
            ['Sibling transfer', 'transfer', 'vendor.transfers.create'],
            ['Parent messages', 'mail', 'vendor.messages.index'],
            ['Holds & negatives', 'holds', 'vendor.holds.index'],
            ['Cash-up', 'cashup', 'vendor.cashup.index'],
            ['Void approvals', 'voids', 'vendor.voids.index'],
            ['Reports', 'reports', 'vendor.reports.index'],
            ['Quick-sale items', 'items', 'vendor.items.index'],
            ['Student lookup', 'lookup', 'vendor.students.index'],
            ['Families', 'families', 'vendor.families.index'],
            ['Staff & counters', 'staff', 'vendor.staff.index'],
        ],
        Role::CounterStaff => [
            ['Counter', 'counter', 'counter.home'],
        ],
    };
@endphp
@foreach ($items as [$label, $icon, $route])
    @if (Route::has($route))
        @php($prefix = \Illuminate\Support\Str::beforeLast($route, '.'))
        <a class="nav" href="{{ route($route) }}" aria-current="{{ request()->routeIs($route, substr_count($route, '.') > 1 ? $prefix.'.*' : $route) ? 'page' : 'false' }}"><x-icon :name="$icon" />{{ $label }}</a>
    @else
        <span class="nav off" title="Coming soon"><x-icon :name="$icon" />{{ $label }}</span>
    @endif
@endforeach
