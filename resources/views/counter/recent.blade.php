@extends('layouts.app')
@section('title', "Today's sales")
@section('content')
    @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
    @error('void')<p class="notice notice--error">{{ $message }}</p>@enderror
    @error('reason')<p class="notice notice--error">{{ $message }}</p>@enderror
    <p class="muted">Rang up the wrong thing? Ask for a void. The manager approves it and the money goes back to the student.</p>
    <div class="panel">
        @forelse ($sales as $sale)
            <div class="request">
                <div class="request__main">
                    <strong>{{ $sale->student->full_name }}</strong> · {{ $sale->item }} · @money(-$sale->amount)
                    <div class="muted small">{{ $sale->created_at->timezone(config('app.timezone'))->format('g:i a') }}</div>
                </div>
                <div class="request__actions">
                    @if ($sale->voidRequest)
                        <span @class(['tag', 'tag--green' => $sale->voidRequest->status === 'approved', 'tag--red' => $sale->voidRequest->status === 'rejected'])>
                            Void {{ $sale->voidRequest->status }}</span>
                    @else
                        <form method="POST" action="{{ route('counter.void-request', $sale) }}" class="inline-form" novalidate
                              data-confirm="Request a void" data-confirm-text="{{ $sale->item }} · @money(abs($sale->amount)) for {{ $sale->student->full_name }}. The vendor manager approves or rejects it.">
                            @csrf
                            <label class="confirm-only">Reason<input type="text" name="reason" required maxlength="255" placeholder="Why? e.g. rang up twice"></label>
                            <button type="submit" class="btn">Request void</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="muted">No sales yet today.</p>
        @endforelse
    </div>
@endsection
