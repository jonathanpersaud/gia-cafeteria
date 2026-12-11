<?php

namespace App\Http\Controllers;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\StudentStatus;
use App\Models\LedgerEntry;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** KPI cards that open a detail list, as in the prototype. */
    public const METRICS = [
        'held' => 'Prepaid balances held',
        'owed' => 'Owed by parents (negative)',
        'sales' => 'Sales today',
        'topups' => 'Top-ups today',
        'hold' => 'Students on hold',
        'low' => 'Below alert level',
    ];

    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role->homeRoute());
    }

    public function admin(): View
    {
        return view('dashboards.admin', [
            'stats' => $this->moneyStats(),
            'week' => $this->salesThisWeek(),
            'attention' => $this->needsAttention(),
            'activity' => $this->latestActivity(),
        ]);
    }

    public function vendor(): View
    {
        $today = now()->startOfDay();
        $byMethod = LedgerEntry::where('type', LedgerType::TopUp)->where('created_at', '>=', $today)
            ->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method');

        return view('dashboards.vendor', [
            'stats' => $this->moneyStats(),
            'methods' => collect(PaymentMethod::cases())->mapWithKeys(fn ($m) => [$m->label() => (int) ($byMethod[$m->value] ?? 0)]),
            'attention' => $this->needsAttention(),
            'activity' => $this->latestActivity(),
        ]);
    }

    /** The clinic sees records and allergies only: no balances, transactions or statements. */
    public function clinic(): View
    {
        $withAllergies = Student::active()->whereNotNull('allergies')->where('allergies', '!=', '')
            ->orderBy('last_name')->orderBy('first_name')->get();

        return view('dashboards.clinic', [
            'stats' => [
                'students' => Student::where('status', StudentStatus::Active)->count(),
                'with_allergies' => $withAllergies->count(),
                'needs_sticker' => Student::active()->whereNull('sticker_issued_at')->count(),
            ],
            'allergies' => $withAllergies,
        ]);
    }

    /** "View details" behind each KPI card (admin and vendor manager). */
    public function detail(Request $request, string $metric): View
    {
        abort_unless(array_key_exists($metric, self::METRICS), 404);
        $today = now()->startOfDay();
        $low = (int) config('cafeteria.low_balance_alert');

        [$rows, $kind] = match ($metric) {
            'held' => [Student::active()->with('family')->where('balance', '>', 0)->orderByDesc('balance')->get(), 'students'],
            'owed' => [Student::active()->with('family')->where('balance', '<', 0)->orderBy('balance')->get(), 'students'],
            'hold' => [Student::active()->with('family')->whereNotNull('held_at')->orderBy('last_name')->get(), 'students'],
            'low' => [Student::active()->with('family')->where('balance', '<', $low)->orderBy('balance')->get(), 'students'],
            'sales' => [LedgerEntry::with('student.family')->where('type', LedgerType::Sale)->where('created_at', '>=', $today)->latest('id')->get(), 'entries'],
            'topups' => [LedgerEntry::with('student.family')->where('type', LedgerType::TopUp)->where('created_at', '>=', $today)->latest('id')->get(), 'entries'],
        };

        return view('dashboards.detail', [
            'metric' => $metric,
            'title' => self::METRICS[$metric],
            'rows' => $rows,
            'kind' => $kind,
            'total' => $kind === 'entries' ? abs((int) $rows->sum('amount')) : (int) $rows->sum('balance'),
            'back' => $request->user()->role->homeRoute(),
        ]);
    }

    private function moneyStats(): array
    {
        $today = now()->startOfDay();

        return [
            'held' => (int) Student::active()->where('balance', '>', 0)->sum('balance'),
            'owed' => (int) -Student::active()->where('balance', '<', 0)->sum('balance'),
            'sales' => (int) -LedgerEntry::where('type', LedgerType::Sale)->where('created_at', '>=', $today)->sum('amount'),
            'topups' => (int) LedgerEntry::where('type', LedgerType::TopUp)->where('created_at', '>=', $today)->sum('amount'),
            'hold' => Student::active()->whereNotNull('held_at')->count(),
            'low' => Student::active()->where('balance', '<', config('cafeteria.low_balance_alert'))->count(),
        ];
    }

    /** Net sales per school day this week (Mon → today), for the bar chart. */
    private function salesThisWeek(): Collection
    {
        $start = now()->startOfWeek(Carbon::MONDAY);
        $entries = LedgerEntry::whereIn('type', [LedgerType::Sale, LedgerType::Void])
            ->where('created_at', '>=', $start)->get(['amount', 'created_at']);

        $days = collect();
        for ($d = $start->copy(); $d->lte(now()); $d->addDay()) {
            if ($d->isWeekend()) {
                continue;
            }
            $total = -(int) $entries->filter(fn ($e) => $e->created_at->isSameDay($d))->sum('amount');
            $days[$d->isToday() ? 'Today' : $d->format('D')] = max(0, $total);
        }

        return $days;
    }

    private function needsAttention(): Collection
    {
        return Student::active()->where(fn ($q) => $q->where('balance', '<', 0)->orWhereNotNull('held_at'))
            ->orderBy('balance')->limit(8)->get();
    }

    private function latestActivity(): Collection
    {
        return LedgerEntry::with('student')->latest('id')->limit(10)->get();
    }
}
