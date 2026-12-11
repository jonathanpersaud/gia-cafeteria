@extends('layouts.app')
@section('title', 'Audit log')
@section('content')
    <p class="muted">Changes to students, families, money and settings. Sign-ins and password events are in the <a href="{{ route('admin.access-log') }}">access log</a>.</p>
    <form method="GET" action="{{ route('audit-log') }}" class="filters">
        <select name="area" aria-label="Area">
            <option value="">Everything</option>
            @foreach (['students' => 'Students, photos, labels', 'families' => 'Families', 'money' => 'Voids, transfers, cash-ups', 'messages' => 'Parent messages', 'settings' => 'Settings, vendors, quick-sale'] as $value => $label)
                <option value="{{ $value }}" @selected(request('area') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="user" aria-label="Person">
            <option value="">Everyone</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected((string) request('user') === (string) $u->id)>{{ $u->name }}</option>@endforeach
        </select>
        <label>From <input type="date" name="from" value="{{ request('from') }}"></label>
        <label>To <input type="date" name="to" value="{{ request('to') }}"></label>
        <button type="submit" class="btn">Filter</button>
        <a href="{{ route('audit-log') }}" class="small-link">Clear</a>
    </form>

    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>When</th><th>What</th><th>Record</th><th>Done by</th><th>Details</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="nowrap">{{ $log->created_at->timezone(config('app.timezone'))->format('j M Y, g:i a') }}</td>
                    <td>{{ $log->label() }}</td>
                    <td class="small">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                    <td>{{ $log->user?->name ?? 'System' }}</td>
                    <td class="muted small details-cell">
                        @foreach (($log->changes ?? []) as $field => $value)
                            <span>{{ \Illuminate\Support\Str::headline($field) }}: {{ is_array($value) ? collect($value)->map(fn ($v, $k) => (is_string($k) ? $k.' ' : '').(is_array($v) ? json_encode($v) : (is_bool($v) ? ($v ? 'yes' : 'no') : $v)))->implode(', ') : (is_bool($value) ? ($value ? 'yes' : 'no') : $value) }}</span>@if (! $loop->last)<br>@endif
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Nothing matches these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('records.pagination') }}
@endsection
