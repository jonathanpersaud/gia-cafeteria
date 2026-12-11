<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\LedgerType;
use App\Http\Controllers\Controller;
use App\Models\LedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sales and top-ups for a date range: by day, by item, by payment method. CSV export. */
class ReportController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $tz = config('app.timezone');
        $from = CarbonImmutable::parse($request->input('from', now($tz)->startOfMonth()->toDateString()), $tz)->startOfDay();
        $to = CarbonImmutable::parse($request->input('to', now($tz)->toDateString()), $tz)->endOfDay();

        if ($to->lessThan($from)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $entries = LedgerEntry::with('student')
            ->where('vendor_id', $request->user()->vendor_id)
            ->whereIn('type', [LedgerType::Sale, LedgerType::Void, LedgerType::TopUp])
            ->whereBetween('created_at', [$from->utc(), $to->utc()])
            ->orderBy('created_at')
            ->get();

        if ($request->query('export') === 'csv') {
            return $this->csv($entries, $from, $to);
        }

        $sales = $entries->whereIn('type', [LedgerType::Sale, LedgerType::Void]);

        return view('vendor.reports', [
            'from' => $from, 'to' => $to,
            'byDay' => $this->byDay($entries),
            'byItem' => $sales->groupBy(fn ($e) => $e->item ?: 'Other')
                ->map(fn (Collection $g) => ['count' => $g->where('type', LedgerType::Sale)->count() - $g->where('type', LedgerType::Void)->count(), 'total' => -$g->sum('amount')])
                ->sortByDesc('total'),
            'byMethod' => $entries->where('type', LedgerType::TopUp)->groupBy(fn ($e) => $e->method?->label() ?? 'Other')->map->sum('amount'),
            'salesTotal' => -$sales->sum('amount'),
            'topUpTotal' => $entries->where('type', LedgerType::TopUp)->sum('amount'),
        ]);
    }

    private function byDay(Collection $entries): Collection
    {
        return $entries->groupBy(fn ($e) => $e->created_at->timezone(config('app.timezone'))->toDateString())
            ->map(fn (Collection $g) => [
                'sales' => -$g->whereIn('type', [LedgerType::Sale, LedgerType::Void])->sum('amount'),
                'transactions' => $g->where('type', LedgerType::Sale)->count(),
                'top_ups' => $g->where('type', LedgerType::TopUp)->sum('amount'),
            ]);
    }

    private function csv(Collection $entries, CarbonImmutable $from, CarbonImmutable $to): StreamedResponse
    {
        $name = 'cafeteria-'.$from->toDateString().'-to-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($entries) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'Type', 'Student ID', 'Student', 'Item', 'Method', 'Reference', 'Amount (G$)', 'Balance after']);

            foreach ($entries as $e) {
                $at = $e->created_at->timezone(config('app.timezone'));
                fputcsv($out, [
                    $at->toDateString(), $at->format('H:i'), $e->type->value, $e->student?->student_code,
                    $e->student?->full_name, $e->item, $e->method?->label(), $e->reference, $e->amount, $e->balance_after,
                ]);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
