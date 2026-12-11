@extends('layouts.app')
@section('title', 'Access log')
@section('content')
    <p class="muted">Sign-ins, failed attempts, password changes and staff account changes. Times are Guyana time.
        Failed sign-ins today: <strong @class(['is-negative' => $failedToday > 0])>{{ $failedToday }}</strong></p>

    <form method="GET" class="filters">
        <select name="group" aria-label="Type">
            <option value="">All access events</option>
            @foreach (['sign_ins' => 'Sign-ins and sign-outs', 'failed' => 'Failed attempts', 'passwords' => 'Passwords', 'users' => 'Staff changes'] as $value => $label)
                <option value="{{ $value }}" @selected(request('group') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="user" aria-label="Person">
            <option value="">Everyone</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((string) request('user') === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
        <label>From <input type="date" name="from" value="{{ request('from') }}"></label>
        <label>To <input type="date" name="to" value="{{ request('to') }}"></label>
        <button type="submit" class="btn">Filter</button>
        <a href="{{ route('admin.access-log') }}" class="small-link">Clear</a>
    </form>

    <div class="panel">
        <table class="table">
            <thead><tr><th>When</th><th>Event</th><th>Account</th><th>Done by</th><th>IP address</th><th>Details</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                @php($subject = $log->subject_type === (new \App\Models\User)->getMorphClass() ? $subjects->get($log->subject_id) : null)
                <tr @class(['is-failure' => $log->isFailure()])>
                    <td class="nowrap">{{ $log->created_at->timezone(config('app.timezone'))->format('j M Y, g:i a') }}</td>
                    <td>{{ $log->label() }}</td>
                    <td>{{ $subject?->name ?? ($log->changes['email'] ?? '—') }}</td>
                    <td>{{ $log->user?->name ?? '—' }}</td>
                    <td class="nowrap">{{ $log->ip_address ?? '—' }}</td>
                    <td class="muted small">
                        @if (! empty($log->changes) && ! isset($log->changes['email']))
                            @foreach (($log->changes['after'] ?? $log->changes) as $field => $value)
                                {{ $field }}: {{ is_bool($value) ? ($value ? 'yes' : 'no') : (is_array($value) ? json_encode($value) : $value) }}@if (! $loop->last), @endif
                            @endforeach
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Nothing matches these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $logs->links('pagination::simple-default') }}
    </div>
@endsection
