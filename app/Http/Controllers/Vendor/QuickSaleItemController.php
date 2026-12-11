<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\QuickSaleItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The vendor's quick-sale buttons (no full menu: meals change weekly). */
class QuickSaleItemController extends Controller
{
    public function index(Request $request): View
    {
        return view('vendor.quick-sale', [
            'items' => QuickSaleItem::where('vendor_id', $request->user()->vendor_id)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['vendor_id'] = $request->user()->vendor_id;
        $data['sort_order'] ??= (int) QuickSaleItem::where('vendor_id', $data['vendor_id'])->max('sort_order') + 1;

        $item = QuickSaleItem::create($data);
        AuditLog::record('quick_sale.created', $item, $data);

        return back()->with('status', "{$item->label} added.");
    }

    public function update(Request $request, QuickSaleItem $item): RedirectResponse
    {
        abort_unless($item->vendor_id === $request->user()->vendor_id, 403);
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $before = $item->only(array_keys($data));
        $item->update($data);
        AuditLog::record('quick_sale.updated', $item, ['before' => $before, 'after' => $item->only(array_keys($data))]);

        return back()->with('status', "{$item->label} saved.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'price' => ['required', 'integer', 'min:1', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
    }
}
