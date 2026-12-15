@extends('layouts.app')
@section('title', $message->subject)
@section('content')
    <p><a href="{{ route('messages.index') }}">← Parent messages</a></p>

    <div class="two-col two-col--wide">
        <section class="panel">
            <dl class="meta">
                <dt>To</dt><dd>{{ $message->to_email }}</dd>
                <dt>Type</dt><dd>{{ \App\Models\ParentMessage::LABELS[$message->type] ?? $message->type }}</dd>
                <dt>Created</dt><dd>{{ $message->created_at->timezone(config('app.timezone'))->format('j M Y, g:i a') }}</dd>
                <dt>Status</dt><dd>@if ($message->sent_at)<span class="tag tag--green">Sent</span>@else<span class="tag tag--red">Not sent</span>@endif</dd>
                @if ($message->family)<dt>Family</dt><dd><a data-drawer href="{{ route('families.show', $message->family) }}" class="tag">{{ $message->family->code }}</a></dd>@endif
                @if ($students->isNotEmpty())<dt>About</dt><dd>{{ $students->pluck('full_name')->implode(', ') }}</dd>@endif
                @if ($message->reference)<dt>Reference</dt><dd>{{ $message->reference }}</dd>@endif
            </dl>
            <div class="email-body">@foreach (explode("\n\n", $message->body) as $para)<p>{{ $para }}</p>@endforeach</div>
        </section>

        <section class="panel">
            <h2>Send again</h2>
            <form method="POST" action="{{ route('messages.resend', $message) }}" class="form">
                @csrf
                <label>To
                    <input type="email" name="to_email" value="{{ old('to_email', $message->to_email) }}" maxlength="255" required>
                </label>
                @error('to_email')<p class="error">{{ $message }}</p>@enderror
                <p class="muted small">Change the address if the parent gave you a corrected one. Also update it on the family page so future emails go there.</p>
                <div><button type="submit" class="btn btn--primary">Send again</button></div>
            </form>

            @if ($history->isNotEmpty())
                <h3>Other copies</h3>
                <ul class="plain-list">
                    @foreach ($history as $h)
                        <li><a href="{{ route('messages.show', $h) }}">{{ $h->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }}</a> to {{ $h->to_email }} · {{ $h->sent_at ? 'sent' : 'not sent' }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
