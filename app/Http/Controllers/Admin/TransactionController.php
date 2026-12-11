<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LedgerType;
use App\Http\Controllers\Controller;
use App\Models\LedgerEntry;
use App\Models\Student;
use App\Models\Vendor;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Every ledger entry across all vendors, for the GIA Super Admin. */
class TransactionController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $request->validate(['type' => ['nullable', Rule::enum(LedgerType::class)], 'vendor' => ['nullable', 'integer']]);
        $tz = config('app.timezone');
        $parse = fn ($v, $fallback) => rescue(fn () => $v ? CarbonImmutable::parse($v, $tz) : $fallback, $fallback, false);
        $to = $parse($request->input('to'), CarbonImmutable::now($tz))->endOfDay();
        $from = $parse($request->input('from'), $to->subDays(6))->startOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $query = LedgerEntry::with('student.family', 'user', 'vendor')
            ->whereBetween('created_at', [$from->utc(), $to->utc()])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('vendor'), fn ($q) => $q->where('vendor_id', $request->integer('vendor')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim((string) $request->input('q'));
                $q->where(fn ($w) => $w->where('reference', $term)
                    ->orWhereIn('student_id', Student::withTrashed()->search($term)->select('id')));
            })
            ->latest('id');

        if ($request->query('export') === 'csv') {
            return $this->csv($query->get(), $from, $to);
        }

        $totals = (clone $query)->reorder()->selectRaw('type, SUM(amount) as total, COUNT(*) as n')->groupBy('type')->get()
            ->mapWithKeys(fn ($r) => [$r->type->value => ['total' => (int) $r->total, 'count' => (int) $r->n]]);

        return view('admin.transactions', [
            'entries' => $query->paginate(50)->withQueryString(),
            'totals' => $totals,
            'from' => $from,
            'to' => $to,
            'vendors' => Vendor::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function csv($entries, CarbonImmutable $from, CarbonImmutable $to): StreamedResponse
    {
        $tz = config('app.timezone');

        return response()->streamDownload(function () use ($entries, $tz) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'Type', 'Student ID', 'Student', 'Family', 'Vendor', 'Item / note', 'Method', 'Reference', 'Amount (G$)', 'Balance after', 'By']);
            foreach ($entries as $e) {
                $at = $e->created_at->timezone($tz);
                fputcsv($out, [$at->toDateString(), $at->format('H:i'), $e->type->value, $e->student?->student_code, $e->student?->full_name,
                    $e->student?->family?->code, $e->vendor?->name, $e->item ?? $e->note, $e->method?->label(), $e->reference, $e->amount, $e->balance_after, $e->user?->name]);
            }
            fclose($out);
        }, 'transactions-'.$from->toDateString().'-to-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }
}
