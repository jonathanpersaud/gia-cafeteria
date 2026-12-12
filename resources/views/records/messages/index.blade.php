@extends('layouts.app')
@section('title', 'Parent messages')
@section('content')
    <p class="muted">Every email sent to parents from cafeteria@giagy.com. Parents don't sign in; open a message to read it or send it again.</p>
    @if ($failedCount > 0)
        <p class="notice notice--error">{{ $failedCount }} {{ \Illuminate\Support\Str::plural('email', $failedCount) }} could not be sent. <a href="{{ route('messages.index', ['status' => 'failed']) }}">Show them</a></p>
    @endif

    <form method="GET" action="{{ route('messages.index') }}" class="filters">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Child, family ID, email or TU-/TR- reference" aria-label="Search messages">
        <select name="type" aria-label="Type">
            <option value="">All types</option>
            @foreach (\App\Models\ParentMessage::LABELS as $value => $label)
                <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status">
            <option value="">Sent and not sent</option>
            <option value="failed" @selected(request('status') === 'failed')>Not sent</option>
        </select>
        <button type="submit" class="btn">Search</button>
        <a href="{{ route('messages.index') }}" class="small-link">Clear</a>
    </form>

    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>When</th><th>Type</th><th>Subject</th><th>To</th><th>Family</th><th>Reference</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr>
                    <td class="nowrap">{{ $m->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }}</td>
                    <td class="small">{{ \App\Models\ParentMessage::LABELS[$m->type] ?? $m->type }}</td>
                    <td><a data-drawer href="{{ route('messages.show', $m) }}">{{ $m->subject }}</a></td>
                    <td class="small">{{ $m->to_email }}</td>
                    <td>@if ($m->family)<span class="tag">{{ $m->family->code }}</span>@endif</td>
                    <td class="small nowrap">{{ $m->reference }}</td>
                    <td>@if ($m->sent_at)<span class="tag tag--green">{{ $m->resent_from_id ? 'Resent' : 'Sent' }}</span>@else<span class="tag tag--red">Not sent</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No messages match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $messages->links('records.pagination') }}
@endsection
