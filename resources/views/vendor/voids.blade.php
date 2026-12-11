@extends('layouts.app')
@section('title', 'Voids')
@section('content')
    @error('void')<p class="notice notice--error">{{ $message }}</p>@enderror

    <h2>Waiting for you ({{ $pending->count() }})</h2>
    <div class="panel">
        @forelse ($pending as $v)
            <div class="request">
                <div class="request__main">
                    <strong>{{ $v->entry->student->full_name }}</strong>
                    <span class="tag">{{ $v->entry->student->family->code }}</span>
                    <div class="muted small">{{ $v->entry->item }} · @money(-$v->entry->amount) · rung up {{ $v->entry->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }} by {{ $v->requester?->name }}</div>
                    <div>Reason: {{ $v->reason }}</div>
                </div>
                <div class="request__actions">
                    <form method="POST" action="{{ route('vendor.voids.approve', $v) }}">
                        @csrf
                        <button type="submit" class="btn btn--primary">Approve and refund</button>
                    </form>
                    <form method="POST" action="{{ route('vendor.voids.reject', $v) }}" class="inline-form">
                        @csrf
                        <input type="text" name="decision_note" placeholder="Why not? (optional)" maxlength="255" aria-label="Reason for rejecting">
                        <button type="submit" class="btn">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="muted">No void requests waiting.</p>
        @endforelse
    </div>

    <h2>Recently decided</h2>
    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>Student</th><th>Item</th><th class="num">Amount</th><th>Requested by</th><th>Decision</th></tr></thead>
            <tbody>
            @forelse ($recent as $v)
                <tr>
                    <td>{{ $v->entry->student->full_name }}</td>
                    <td>{{ $v->entry->item }}</td>
                    <td class="num">@money(-$v->entry->amount)</td>
                    <td>{{ $v->requester?->name }}<div class="muted small">{{ $v->reason }}</div></td>
                    <td><span @class(['tag', 'tag--green' => $v->status === 'approved', 'tag--red' => $v->status === 'rejected'])>{{ ucfirst($v->status) }}</span>
                        <div class="muted small">{{ $v->decider?->name }}, {{ $v->decided_at?->timezone(config('app.timezone'))->format('j M, g:i a') }}{{ $v->decision_note ? ' · '.$v->decision_note : '' }}</div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
