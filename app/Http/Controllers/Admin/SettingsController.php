<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ParentMessage;
use App\Models\Setting;
use App\Services\Brevo;
use App\Services\WeeklySummaries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Settings screen with three tabs: Balances, Email (limits + weekly summary schedule) and SMTP (Brevo). */
class SettingsController extends Controller
{
    public const TABS = ['balances' => 'Balances', 'email' => 'Email', 'smtp' => 'SMTP · Brevo'];

    public function edit(Request $request, WeeklySummaries $summaries, Brevo $brevo): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'balances';
        $weekStart = $summaries->weekStart();
        $tz = config('app.timezone');
        $apiKey = Setting::value('brevo_api_key');

        return view('admin.settings', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'weekStart' => $weekStart,
            'pending' => $summaries->pending($weekStart)->count(),
            'budget' => $summaries->budgetToday(),
            'schedule' => $summaries->scheduleLabel(),
            'mail' => [
                'driver' => Setting::value('mail_driver') ?? 'env',
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
                'smtp_login' => Setting::value('brevo_smtp_login'),
                'has_api_key' => filled($apiKey),
                'api_key_hint' => $apiKey ? '••••'.substr($apiKey, -4) : null,
                'has_smtp_key' => filled(Setting::value('brevo_smtp_key')),
                'active_mailer' => config('mail.default'),
            ],
            // Plan usage is only fetched on the SMTP tab, and cached for 5 minutes.
            'brevo' => $tab === 'smtp' && $apiKey ? $brevo->account($apiKey, $request->boolean('refresh')) : null,
            'sentToday' => ParentMessage::whereNotNull('sent_at')->where('sent_at', '>=', now($tz)->startOfDay()->utc())->count(),
            'sentMonth' => ParentMessage::whereNotNull('sent_at')->where('sent_at', '>=', now($tz)->startOfMonth()->utc())->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $section = $request->input('section', 'balances');
        $before = $this->snapshot();

        match ($section) {
            'email' => $this->saveEmail($request),
            'smtp' => $this->saveSmtp($request),
            default => $this->saveBalances($request),
        };

        AuditLog::record('settings.updated', null, ['section' => $section, 'before' => array_diff_assoc($before, $this->snapshot()), 'after' => array_diff_assoc($this->snapshot(), $before)]);

        return redirect()->route('settings.edit', ['tab' => $section])->with('status', 'Settings saved.');
    }

    /** Send a test email to the signed-in admin with the current mail settings. */
    public function testEmail(Request $request): RedirectResponse
    {
        try {
            Mail::raw("This is a test email from GIA Cafeteria.\n\nIf you can read this, parent emails will be delivered.", function ($m) use ($request) {
                $m->to($request->user()->email)->subject('GIA Cafeteria test email');
            });
        } catch (Throwable $e) {
            return redirect()->route('settings.edit', ['tab' => 'smtp'])->withErrors(['test' => 'The test email failed: '.$e->getMessage()]);
        }
        AuditLog::record('settings.test_email', null, ['mailer' => config('mail.default')]);

        return redirect()->route('settings.edit', ['tab' => 'smtp'])->with('status', 'Test email sent to '.$request->user()->email.' using '.$this->mailerLabel().'.');
    }

    private function saveBalances(Request $request): void
    {
        $data = $request->validate(['low_balance_alert' => ['required', 'integer', 'min:0', 'max:1000000']]);
        Setting::put('low_balance_alert', (int) $data['low_balance_alert']);
    }

    private function saveEmail(Request $request): void
    {
        $data = $request->validate([
            'mail_daily_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'mail_reserve' => ['required', 'integer', 'min:0', 'lte:mail_daily_limit'],
            'weekly_day' => ['required', 'integer', 'between:1,7'],
            'weekly_time' => ['required', 'date_format:H:i'],
        ], ['mail_reserve.lte' => 'The reserve must be smaller than the daily limit.']);

        Setting::put('mail_daily_limit', (int) $data['mail_daily_limit']);
        Setting::put('mail_reserve', (int) $data['mail_reserve']);
        Setting::put('weekly_day', (int) $data['weekly_day']);
        Setting::put('weekly_time', $data['weekly_time']);
        Setting::put('weekly_summaries', $request->boolean('weekly_summaries'));
    }

    private function saveSmtp(Request $request): void
    {
        $driver = $request->input('mail_driver');
        $data = $request->validate([
            'mail_driver' => ['required', Rule::in(['env', 'log', 'brevo_api', 'brevo_smtp'])],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:100'],
            'brevo_api_key' => [Rule::requiredIf($driver === 'brevo_api' && blank(Setting::value('brevo_api_key'))), 'nullable', 'string', 'max:255'],
            'brevo_smtp_login' => [Rule::requiredIf($driver === 'brevo_smtp'), 'nullable', 'string', 'max:255'],
            'brevo_smtp_key' => [Rule::requiredIf($driver === 'brevo_smtp' && blank(Setting::value('brevo_smtp_key'))), 'nullable', 'string', 'max:255'],
        ], [
            'brevo_api_key.required' => 'Paste the API key from Brevo (SMTP & API → API keys).',
            'brevo_smtp_key.required' => 'Paste the SMTP key from Brevo (SMTP & API → SMTP).',
        ]);

        Setting::put('mail_driver', $data['mail_driver'] === 'env' ? null : $data['mail_driver']);
        Setting::put('mail_from_address', $data['mail_from_address']);
        Setting::put('mail_from_name', $data['mail_from_name']);
        Setting::put('brevo_smtp_login', $data['brevo_smtp_login'] ?? null);
        // Blank secret fields keep the saved value; tick "remove" to clear.
        foreach (['brevo_api_key', 'brevo_smtp_key'] as $secret) {
            if ($request->boolean("forget_{$secret}")) {
                Setting::put($secret, null);
            } elseif (filled($data[$secret] ?? null)) {
                Setting::put($secret, trim($data[$secret]));
            }
        }
    }

    private function snapshot(): array
    {
        return collect(Setting::EDITABLE)->keys()->mapWithKeys(fn ($k) => [$k => (string) config("cafeteria.{$k}")])
            ->merge(['mail_driver' => (string) Setting::value('mail_driver'), 'mail_from_address' => (string) Setting::value('mail_from_address')])
            ->all();
    }

    private function mailerLabel(): string
    {
        return match (config('mail.default')) {
            'brevo' => 'the Brevo API',
            'smtp' => 'SMTP ('.config('mail.mailers.smtp.host').')',
            'log' => 'the log only (not really sent)',
            default => config('mail.default'),
        };
    }
}
