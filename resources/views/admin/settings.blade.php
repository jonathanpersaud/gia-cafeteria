@extends('layouts.app')
@section('title', 'Settings')
@section('content')
    <form method="POST" action="{{ route('settings.update') }}" class="panel form narrow">
        @csrf @method('PUT')
        <h2>Balances</h2>
        <label>Low-balance alert level (G$)
            <input type="number" name="low_balance_alert" value="{{ old('low_balance_alert', config('cafeteria.low_balance_alert')) }}" min="0" step="1" required inputmode="numeric">
        </label>
        <p class="muted small">Parents get an email when a child's balance drops below this. A family or student can have its own level.</p>
        @error('low_balance_alert')<p class="error">{{ $message }}</p>@enderror

        <h2>Email</h2>
        <div class="form-row form-row--even">
            <label>Emails allowed per day
                <input type="number" name="mail_daily_limit" value="{{ old('mail_daily_limit', config('cafeteria.mail_daily_limit')) }}" min="1" step="1" required inputmode="numeric">
            </label>
            <label>Kept for receipts and alerts
                <input type="number" name="mail_reserve" value="{{ old('mail_reserve', config('cafeteria.mail_reserve')) }}" min="0" step="1" required inputmode="numeric">
            </label>
        </div>
        @error('mail_daily_limit')<p class="error">{{ $message }}</p>@enderror
        @error('mail_reserve')<p class="error">{{ $message }}</p>@enderror
        <p class="muted small">Match the daily limit to the cafeteria@giagy.com mailbox's sending limit. Weekly summaries only use what's left after the reserve.</p>

        <input type="hidden" name="weekly_summaries" value="0">
        <label class="checkbox"><input type="checkbox" name="weekly_summaries" value="1" @checked(old('weekly_summaries', config('cafeteria.weekly_summaries')))> Send each family a weekly summary</label>
        <p class="muted small">
            Summaries for the week of {{ $weekStart->format('j M') }} go out from 6:30 am each day, families in surname order, until all are sent.
            Still to send: <strong>{{ $pending }}</strong> families. Emails available for summaries today: <strong>{{ $budget }}</strong>.
        </p>

        <div class="form-actions"><button type="submit" class="btn btn--primary">Save settings</button></div>
    </form>
@endsection
