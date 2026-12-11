<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CashUp;
use App\Models\LedgerEntry;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * End-of-day cash count. Expected cash is the cash top-ups the vendor took
 * that day. A difference needs a reason before the day can close.
 */
class CashUpController extends Controller
{
    public function show(Request $request): View
    {
        $date = $this->date($request);
        $vendorId = $request->user()->vendor_id;

        return view('vendor.cash-up', [
            'date' => $date,
            'totals' => $this->totals($vendorId, $date),
            'closed' => CashUp::with('closer')->where('vendor_id', $vendorId)->whereDate('business_date', $date)->first(),
            'history' => CashUp::with('closer')->where('vendor_id', $vendorId)->latest('business_date')->limit(10)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $date = $this->date($request);
        $vendorId = $request->user()->vendor_id;
        $totals = $this->totals($vendorId, $date);

        $data = $request->validate(['counted_cash' => ['required', 'integer', 'min:0'], 'reason' => ['nullable', 'string', 'max:255']]);
        $difference = (int) $data['counted_cash'] - $totals['expected_cash'];

        if ($difference !== 0 && blank($data['reason'] ?? null)) {
            return back()->withInput()->withErrors(['reason' => 'The count is off by '.Money::format($difference).'. Give a reason before closing the day.']);
        }

        try {
            $cashUp = CashUp::create([
                'vendor_id' => $vendorId,
                'business_date' => $date->toDateString(),
                'expected_cash' => $totals['expected_cash'],
                'counted_cash' => (int) $data['counted_cash'],
                'difference' => $difference,
                'reason' => $data['reason'] ?? null,
                'totals' => $totals,
                'closed_by' => $request->user()->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['counted_cash' => 'This day is already closed.']);
        }

        AuditLog::record('cash_up.closed', $cashUp, ['difference' => $difference]);

        return redirect()->route('vendor.cash-up.show', ['date' => $date->toDateString()])->with('status', 'Day closed.');
    }

    private function date(Request $request): CarbonImmutable
    {
        $tz = config('app.timezone');
        $date = $request->filled('date') ? CarbonImmutable::parse($request->input('date'), $tz) : CarbonImmutable::now($tz);

        return $date->startOfDay()->min(CarbonImmutable::now($tz)->startOfDay());
    }

    /** @return array<string, int> */
    private function totals(?int $vendorId, CarbonImmutable $date): array
    {
        $range = [$date->utc(), $date->endOfDay()->utc()];
        $q = fn () => LedgerEntry::where('vendor_id', $vendorId)->whereBetween('created_at', $range);

        $topUps = $q()->where('type', LedgerType::TopUp)->selectRaw('method, SUM(amount) as total, COUNT(*) as n')->groupBy('method')->get()->keyBy(fn ($r) => $r->method?->value);

        $out = ['expected_cash' => (int) ($topUps[PaymentMethod::Cash->value]->total ?? 0)];

        foreach (PaymentMethod::cases() as $m) {
            $out['top_ups_'.$m->value] = (int) ($topUps[$m->value]->total ?? 0);
        }

        $out['sales'] = (int) -$q()->where('type', LedgerType::Sale)->sum('amount');
        $out['sales_count'] = $q()->where('type', LedgerType::Sale)->count();
        $out['voids'] = (int) -$q()->where('type', LedgerType::Void)->sum('amount');

        return $out;
    }
}
