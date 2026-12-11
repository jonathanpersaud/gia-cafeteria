<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Minimal vendor setup so vendor managers and counter staff can be assigned. */
class VendorController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:vendors,name'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ]);

        $vendor = Vendor::create($data);
        Counter::create(['vendor_id' => $vendor->id, 'name' => 'Main counter']);
        AuditLog::record('vendor.created', $vendor);

        return redirect()->route('admin.users.index')->with('status', "Vendor {$vendor->name} added.");
    }
}
