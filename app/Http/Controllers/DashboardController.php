<?php

namespace App\Http\Controllers;

use App\Enums\StudentStatus;
use App\Models\Family;
use App\Models\LedgerEntry;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function home(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->role->homeRoute());
    }

    public function admin(): View
    {
        return view('dashboards.admin', ['stats' => $this->moneyStats() + $this->recordStats()]);
    }

    public function vendor(): View
    {
        return view('dashboards.vendor', ['stats' => $this->moneyStats()]);
    }

    /** The clinic sees record counts only: no balances, transactions or statements. */
    public function clinic(): View
    {
        return view('dashboards.clinic', [
            'stats' => $this->recordStats() + [
                'with_allergies' => Student::active()->whereNotNull('allergies')->where('allergies', '!=', '')->count(),
            ],
        ]);
    }

    public function counter(): View
    {
        return view('dashboards.counter');
    }

    private function recordStats(): array
    {
        return [
            'students' => Student::where('status', StudentStatus::Active)->count(),
            'families' => Family::current()->count(),
            'needs_sticker' => Student::active()->whereNull('sticker_issued_at')->count(),
        ];
    }

    private function moneyStats(): array
    {
        $today = now()->startOfDay();

        return [
            'prepaid_held' => (int) Student::where('balance', '>', 0)->sum('balance'),
            'owed' => (int) -Student::where('balance', '<', 0)->sum('balance'),
            'sales_today' => (int) -LedgerEntry::where('type', 'sale')->where('created_at', '>=', $today)->sum('amount'),
            'top_ups_today' => (int) LedgerEntry::where('type', 'top_up')->where('created_at', '>=', $today)->sum('amount'),
            'on_hold' => Student::active()->whereNotNull('held_at')->count(),
            'below_alert' => Student::active()->where('balance', '<', config('cafeteria.low_balance_alert'))->count(),
        ];
    }
}
