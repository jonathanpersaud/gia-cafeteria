@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <div class="chips" role="tablist" style="margin-bottom:16px">
        @foreach ($tabs as $key => $label)
            <a class="chip" role="tab" href="{{ route('settings.edit', ['tab' => $key]) }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-pressed="{{ $tab === $key ? 'true' : 'false' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($tab === 'balances')
        <form method="POST" action="{{ route('settings.update') }}" class="card grid" style="gap:12px;max-width:640px">
            @csrf @method('PUT')
            <input type="hidden" name="section" value="balances">
            <h3>Balances</h3>
            <label class="f">Low-balance alert level (G$)
                <input class="i" type="number" name="low_balance_alert" value="{{ old('low_balance_alert', config('cafeteria.low_balance_alert')) }}" min="0" step="1" required inputmode="numeric">
            </label>
            @error('low_balance_alert')<p class="ferr">{{ $message }}</p>@enderror
            <p class="muted small" style="margin:0">Parents get an email when a child's balance drops below this. A family or student can have its own level.</p>
            <div><button type="submit" class="btn pri">Save balances</button></div>
        </form>
    @endif

    @if ($tab === 'email')
        <form method="POST" action="{{ route('settings.update') }}" class="card grid" style="gap:12px;max-width:640px">
            @csrf @method('PUT')
            <input type="hidden" name="section" value="email">
            <h3>Daily limit</h3>
            <div class="grid g2" style="gap:12px">
                <label class="f">Emails allowed per day
                    <input class="i" type="number" name="mail_daily_limit" value="{{ old('mail_daily_limit', config('cafeteria.mail_daily_limit')) }}" min="1" step="1" required inputmode="numeric">
                </label>
                <label class="f">Kept for receipts and alerts
                    <input class="i" type="number" name="mail_reserve" value="{{ old('mail_reserve', config('cafeteria.mail_reserve')) }}" min="0" step="1" required inputmode="numeric">
                </label>
            </div>
            @error('mail_daily_limit')<p class="ferr">{{ $message }}</p>@enderror
            @error('mail_reserve')<p class="ferr">{{ $message }}</p>@enderror
            <p class="muted small" style="margin:0">Match the daily limit to your Brevo plan (the free plan allows 300 a day). Weekly summaries only use what's left after the reserve.</p>

            <h3 style="margin-top:8px">Weekly summary</h3>
            <input type="hidden" name="weekly_summaries" value="0">
            <label class="row small"><input type="checkbox" name="weekly_summaries" value="1" @checked(old('weekly_summaries', config('cafeteria.weekly_summaries')))> Send each family a weekly summary</label>
            <div class="grid g2" style="gap:12px">
                <label class="f">Day of the week
                    <select class="i" name="weekly_day">
                        @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $n => $d)
                            <option value="{{ $n }}" @selected((int) old('weekly_day', config('cafeteria.weekly_day')) === $n)>{{ $d }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="f">Time of day
                    <input class="i" type="time" name="weekly_time" value="{{ old('weekly_time', config('cafeteria.weekly_time')) }}" required step="300">
                </label>
            </div>
            @error('weekly_day')<p class="ferr">{{ $message }}</p>@enderror
            @error('weekly_time')<p class="ferr">{{ $message }}</p>@enderror
            <p class="muted small" style="margin:0">
                Summaries start <b>{{ $schedule }}</b> (Guyana time), families in surname order. If they don't all fit in that day's limit, the rest go at the same time the next day.
                A Saturday or Sunday send covers the school week just finished; a weekday send covers the week before.
                For the week of {{ $weekStart->format('j M') }}: <b>{{ $pending }}</b> families still to send; <b>{{ $budget }}</b> emails available for summaries today.
            </p>
            <div><button type="submit" class="btn pri">Save email settings</button></div>
        </form>
    @endif

    @if ($tab === 'smtp')
        @error('test')<p class="notice err">{{ $message }}</p>@enderror
        <div class="grid g2" style="align-items:start">
            <form method="POST" action="{{ route('settings.update') }}" class="card grid" style="gap:12px">
                @csrf @method('PUT')
                <input type="hidden" name="section" value="smtp">
                <h3>How emails are sent</h3>
                @php($driver = old('mail_driver', $mail['driver'] === 'env' && ! $mail['has_api_key'] ? 'brevo_api' : $mail['driver']))
                <label class="f">Send with
                    <select class="i" name="mail_driver" id="mailDriver">
                        <option value="brevo_api" @selected($driver === 'brevo_api')>Brevo API key (recommended)</option>
                        <option value="brevo_smtp" @selected($driver === 'brevo_smtp')>Brevo SMTP relay</option>
                        <option value="log" @selected($driver === 'log')>Don't send (write to the log, for testing)</option>
                        <option value="env" @selected($driver === 'env')>Server settings (.env)</option>
                    </select>
                </label>
                <div class="grid g2" style="gap:12px">
                    <label class="f">From address<input class="i" type="email" name="mail_from_address" value="{{ old('mail_from_address', $mail['from_address']) }}" required></label>
                    <label class="f">From name<input class="i" name="mail_from_name" value="{{ old('mail_from_name', $mail['from_name']) }}" required maxlength="100"></label>
                </div>
                @error('mail_from_address')<p class="ferr">{{ $message }}</p>@enderror
                <p class="muted small" style="margin:0">The from address must be a sender verified in Brevo (Senders, domains &amp; dedicated IPs), e.g. cafeteria@giagy.com.</p>

                <fieldset data-driver="brevo_api" style="border:1px solid var(--line);border-radius:12px;padding:12px">
                    <legend class="small" style="font-weight:700;padding:0 6px">Brevo API key</legend>
                    <label class="f">API key
                        <input class="i" type="password" name="brevo_api_key" autocomplete="off" placeholder="{{ $mail['has_api_key'] ? 'Saved ('.$mail['api_key_hint'].'). Leave blank to keep it.' : 'xkeysib-…' }}">
                    </label>
                    @error('brevo_api_key')<p class="ferr">{{ $message }}</p>@enderror
                    @if ($mail['has_api_key'])<label class="row small" style="margin-top:6px"><input type="checkbox" name="forget_brevo_api_key" value="1"> Remove the saved API key</label>@endif
                    <p class="muted small" style="margin:6px 0 0">In Brevo: your name (top right) → SMTP &amp; API → API keys → Generate a new API key. The key also lets this page show your plan's remaining emails.</p>
                </fieldset>

                <fieldset data-driver="brevo_smtp" style="border:1px solid var(--line);border-radius:12px;padding:12px">
                    <legend class="small" style="font-weight:700;padding:0 6px">Brevo SMTP relay</legend>
                    <p class="small" style="margin:0 0 8px">Server <b>smtp-relay.brevo.com</b>, port <b>587</b> (TLS).</p>
                    <div class="grid g2" style="gap:12px">
                        <label class="f">SMTP login<input class="i" name="brevo_smtp_login" value="{{ old('brevo_smtp_login', $mail['smtp_login']) }}" autocomplete="off" placeholder="e.g. 8a1b2c001@smtp-brevo.com"></label>
                        <label class="f">SMTP key<input class="i" type="password" name="brevo_smtp_key" autocomplete="off" placeholder="{{ $mail['has_smtp_key'] ? 'Saved. Leave blank to keep it.' : 'xsmtpsib-…' }}"></label>
                    </div>
                    @error('brevo_smtp_login')<p class="ferr">{{ $message }}</p>@enderror
                    @error('brevo_smtp_key')<p class="ferr">{{ $message }}</p>@enderror
                    @if ($mail['has_smtp_key'])<label class="row small" style="margin-top:6px"><input type="checkbox" name="forget_brevo_smtp_key" value="1"> Remove the saved SMTP key</label>@endif
                    <p class="muted small" style="margin:6px 0 0">In Brevo: SMTP &amp; API → SMTP tab → Generate a new SMTP key. To see plan usage here, also save an API key above.</p>
                </fieldset>
                <p class="muted small" style="margin:0">Keys are stored encrypted and never shown again.</p>
                <div class="row">
                    <button type="submit" class="btn pri">Save SMTP settings</button>
                </div>
            </form>

            <div class="grid" style="gap:16px">
                <div class="card">
                    <div class="row" style="justify-content:space-between"><h3>Brevo plan</h3>
                        @if ($mail['has_api_key'])<a class="btn btn--small" href="{{ route('settings.edit', ['tab' => 'smtp', 'refresh' => 1]) }}">Refresh</a>@endif
                    </div>
                    @if (! $brevo)
                        <p class="muted small">Save a Brevo API key to see emails sent and what's left on your plan.</p>
                    @elseif (! $brevo['ok'])
                        <p class="notice err" style="margin-top:8px">{{ $brevo['error'] }}</p>
                    @else
                        <p class="small muted" style="margin:4px 0 10px">{{ $brevo['company'] }} · {{ $brevo['email'] }}</p>
                        <div class="kpis" style="grid-template-columns:repeat(2,1fr);margin-bottom:10px">
                            <div class="kpi"><span>Sent today (Brevo)</span><b>{{ $brevo['sent_today'] ?? '—' }}</b></div>
                            <div class="kpi"><span>Sent this month (Brevo)</span><b>{{ $brevo['sent_month'] ?? '—' }}</b></div>
                        </div>
                        <table><tbody>
                            @foreach ($brevo['plans'] as $p)
                                <tr>
                                    <td><b>{{ ucfirst($p['type']) }}</b> <span class="small muted">{{ $p['creditsType'] === 'sendLimit' ? 'emails left' : ($p['creditsType'] ?? '') }}</span>
                                        @if ($p['endDate'] ?? null)<br><span class="small muted">until {{ \Illuminate\Support\Carbon::parse($p['endDate'])->format('j M Y') }}</span>@endif</td>
                                    <td class="num"><b>{{ $p['credits'] !== null ? number_format($p['credits']) : '—' }}</b></td>
                                </tr>
                            @endforeach
                        </tbody></table>
                        <p class="muted small" style="margin:8px 0 0">Updated every 5 minutes. On the free plan the emails-left number resets each day.</p>
                    @endif
                </div>
                <div class="card">
                    <h3>This app</h3>
                    <div class="kpis" style="grid-template-columns:repeat(2,1fr);margin:8px 0">
                        <div class="kpi"><span>Parent emails today</span><b>{{ $sentToday }}</b></div>
                        <div class="kpi"><span>This month</span><b>{{ $sentMonth }}</b></div>
                    </div>
                    <p class="small" style="margin:0 0 10px">Currently sending with: <b>{{ ['brevo' => 'Brevo API', 'smtp' => 'SMTP', 'log' => 'log only (not delivered)'][$mail['active_mailer']] ?? $mail['active_mailer'] }}</b></p>
                    <form method="POST" action="{{ route('settings.test-email') }}">
                        @csrf
                        <button type="submit" class="btn">Send a test email to {{ auth()->user()->email }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
@push('scripts')
<script>
(() => {
    const sel = document.getElementById('mailDriver'); if (!sel) return;
    const sync = () => document.querySelectorAll('[data-driver]').forEach(f => f.hidden = f.dataset.driver !== sel.value && !(sel.value === 'brevo_smtp' && f.dataset.driver === 'brevo_api'));
    sel.addEventListener('change', sync); sync();
})();
</script>
@endpush
