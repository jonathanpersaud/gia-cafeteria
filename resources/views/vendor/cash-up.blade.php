@extends('layouts.app')
@section('title', 'Cash-up')
@section('content')
    <form method="GET" class="filters">
        <label>Day <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now(config('app.timezone'))->toDateString() }}"></label>
        <button type="submit" class="btn">Show</button>
    </form>

    <div class="stats">
        <x-stat label="Cash expected in the drawer" :value="$totals['expected_cash']" money tone="navy" />
        <x-stat label="Sales ({{ $totals['sales_count'] }})" :value="$totals['sales']" money />
        <x-stat label="Voided" :value="$totals['voids']" money />
    </div>

    <div class="panel table-wrap">
        <h2>Top-ups by method</h2>
        <table class="table">
            @foreach (\App\Enums\PaymentMethod::cases() as $m)
                <tr><td>{{ $m->label() }}</td><td class="num">@money($totals['top_ups_'.$m->value])</td></tr>
            @endforeach
        </table>
    </div>

    @if ($closed)
        <div class="panel">
            <h2>Day closed</h2>
            <p>Counted @money($closed->counted_cash) against @money($closed->expected_cash) expected:
                <strong @class(['is-negative' => $closed->difference !== 0])>{{ $closed->difference === 0 ? 'exact' : \App\Support\Money::format($closed->difference) }}</strong>.</p>
            @if ($closed->reason)<p>Reason: {{ $closed->reason }}</p>@endif
            <p class="muted small">Closed by {{ $closed->closer?->name }}, {{ $closed->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }}</p>
        </div>
    @else
        <form method="POST" action="{{ route('vendor.cash-up.store', ['date' => $date->toDateString()]) }}" class="panel form narrow">
            @csrf
            <h2>Close the day</h2>
            <label>Cash counted in the drawer (G$)
                <input type="number" name="counted_cash" min="0" step="1" inputmode="numeric" required value="{{ old('counted_cash') }}">
            </label>
            @error('counted_cash')<p class="error">{{ $message }}</p>@enderror
            <label>Reason for any difference
                <input type="text" name="reason" maxlength="255" value="{{ old('reason') }}" placeholder="Only needed if the count doesn't match">
            </label>
            @error('reason')<p class="error">{{ $message }}</p>@enderror
            <button type="submit" class="btn btn--primary">Close day</button>
        </form>
    @endif

    @if ($history->isNotEmpty())
        <h2>Recent days</h2>
        <div class="panel table-wrap">
            <table class="table">
                <thead><tr><th>Day</th><th class="num">Expected</th><th class="num">Counted</th><th class="num">Difference</th><th>Closed by</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr>
                        <td><a href="{{ route('vendor.cash-up.show', ['date' => $h->business_date->toDateString()]) }}">{{ $h->business_date->format('D j M') }}</a></td>
                        <td class="num">@money($h->expected_cash)</td>
                        <td class="num">@money($h->counted_cash)</td>
                        <td @class(['num', 'is-negative' => $h->difference !== 0])>@money($h->difference)</td>
                        <td>{{ $h->closer?->name }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
