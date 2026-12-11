<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\WeeklySummaries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(WeeklySummaries $summaries): View
    {
        $weekStart = $summaries->weekStart();

        return view('admin.settings', [
            'weekStart' => $weekStart,
            'pending' => $summaries->pending($weekStart)->count(),
            'budget' => $summaries->budgetToday(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'low_balance_alert' => ['required', 'integer', 'min:0', 'max:1000000'],
            'mail_daily_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'mail_reserve' => ['required', 'integer', 'min:0', 'lte:mail_daily_limit'],
        ], ['mail_reserve.lte' => 'The reserve must be smaller than the daily limit.']);

        $before = collect(Setting::EDITABLE)->keys()->mapWithKeys(fn ($k) => [$k => config("cafeteria.{$k}")])->all();

        foreach ($data as $key => $value) {
            Setting::put($key, (int) $value);
        }
        Setting::put('weekly_summaries', $request->boolean('weekly_summaries'));

        $after = collect(Setting::EDITABLE)->keys()->mapWithKeys(fn ($k) => [$k => config("cafeteria.{$k}")])->all();
        AuditLog::record('settings.updated', null, ['before' => array_diff_assoc($before, $after), 'after' => array_diff_assoc($after, $before)]);

        return back()->with('status', 'Settings saved.');
    }
}
