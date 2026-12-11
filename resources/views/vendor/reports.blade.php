@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    <form method="GET" class="filters">
        <label>From <input type="date" name="from" value="{{ $from->toDateString() }}"></label>
        <label>To <input type="date" name="to" value="{{ $to->toDateString() }}"></label>
        <button type="submit" class="btn">Show</button>
        <a class="btn" href="{{ request()->fullUrlWithQuery(['export' => 'csv', 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">Export CSV</a>
    </form>

    <div class="stats">
        <x-stat label="Sales (after voids)" :value="$salesTotal" money tone="navy" />
        <x-stat label="Top-ups" :value="$topUpTotal" money tone="green" />
    </div>

    <div class="two-col">
        <div class="panel table-wrap">
            <h2>By item</h2>
            <table class="table">
                <thead><tr><th>Item</th><th class="num">Sold</th><th class="num">Total</th></tr></thead>
                <tbody>
                @forelse ($byItem as $item => $row)
                    <tr><td>{{ $item }}</td><td class="num">{{ $row['count'] }}</td><td class="num">@money($row['total'])</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">No sales in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel table-wrap">
            <h2>Top-ups by method</h2>
            <table class="table">
                @forelse ($byMethod as $method => $total)
                    <tr><td>{{ $method }}</td><td class="num">@money($total)</td></tr>
                @empty
                    <tr><td class="muted">No top-ups in this period.</td></tr>
                @endforelse
            </table>
        </div>
    </div>

    <div class="panel table-wrap">
        <h2>By day</h2>
        <table class="table">
            <thead><tr><th>Day</th><th class="num">Sales</th><th class="num">Transactions</th><th class="num">Top-ups</th></tr></thead>
            <tbody>
            @forelse ($byDay as $day => $row)
                <tr><td>{{ \Carbon\Carbon::parse($day)->format('D j M') }}</td><td class="num">@money($row['sales'])</td>
                    <td class="num">{{ $row['transactions'] }}</td><td class="num">@money($row['top_ups'])</td></tr>
            @empty
                <tr><td colspan="4" class="muted">Nothing in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
