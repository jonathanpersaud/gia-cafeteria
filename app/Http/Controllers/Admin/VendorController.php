<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Vendors (the cafeteria businesses) and their business details. */
class VendorController extends Controller
{
    public function index(): View
    {
        $vendors = Vendor::withCount([
            'staff as managers_count' => fn ($q) => $q->where('role', Role::VendorManager)->where('is_active', true),
            'staff as counter_staff_count' => fn ($q) => $q->where('role', Role::CounterStaff)->where('is_active', true),
            'counters',
        ])->orderBy('name')->get();

        return view('admin.vendors.index', ['vendors' => $vendors]);
    }

    public function create(): View
    {
        return view('admin.vendors.form', ['vendor' => new Vendor(['started_on' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $vendor = Vendor::create($this->validated($request));
        Counter::create(['vendor_id' => $vendor->id, 'name' => 'Main counter']);
        AuditLog::record('vendor.created', $vendor);

        return redirect()->route('admin.vendors.index')->with('status', "Vendor {$vendor->name} added.");
    }

    public function edit(Vendor $vendor): View
    {
        return view('admin.vendors.form', ['vendor' => $vendor]);
    }

    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $vendor->update($this->validated($request, $vendor));
        AuditLog::record('vendor.updated', $vendor);

        return redirect()->route('admin.vendors.index')->with('status', "{$vendor->name} saved.");
    }

    private function validated(Request $request, ?Vendor $vendor = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('vendors', 'name')->ignore($vendor)],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'contact_email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'started_on' => ['required', 'date', 'before_or_equal:today'],
            'is_active' => ['nullable', 'boolean'],
        ], ['contact_phone.regex' => 'Enter the phone with its country code, e.g. +592 600 1234.']);
        $data['is_active'] = $request->boolean('is_active', $vendor === null ? true : false);

        return $data;
    }
}
