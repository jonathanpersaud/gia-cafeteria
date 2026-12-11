@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'School overview')
@section('subtitle', 'All vendors')
@section('content')
    <div class="kpis">
        <x-kpi label="Prepaid balances held" :value="$stats['held']" money metric="held" tone="brandk" />
        <x-kpi label="Owed by parents (negative)" :value="$stats['owed']" money metric="owed" tone="alert" />
        <x-kpi label="Sales today" :value="$stats['sales']" money metric="sales" />
        <x-kpi label="Top-ups today" :value="$stats['topups']" money metric="topups" />
        <x-kpi label="Students on hold" :value="$stats['hold']" metric="hold" :tone="$stats['hold'] ? 'alert' : ''" />
        <x-kpi label="Below alert level" :value="$stats['low']" metric="low" />
    </div>
    <div class="grid g2">
        <div class="card"><h3>Sales this week</h3><p class="muted small">Weekdays, all counters</p>
            @php($max = max(1, $week->max() ?? 0))
            <div class="bars">
                @forelse ($week as $day => $total)
                    <div class="bar"><span>{{ $day }}</span><div class="track"><div class="fill" style="width:{{ round($total / $max * 100, 1) }}%"></div></div><span class="num">@money($total)</span></div>
                @empty
                    <p class="muted">No school days yet this week.</p>
                @endforelse
            </div>
        </div>
        <div class="card"><h3>Day status</h3>
            <p><span class="pill p-warn">Open</span> Today's cash-up has not been closed yet.</p>
            <h3 style="margin-top:14px">Needs attention</h3>
            @if ($attention->isEmpty())
                <p class="muted">Nobody is negative or on hold.</p>
            @else
                <ul>
                    @foreach ($attention as $s)
                        <li>{{ $s->full_name }} · @money($s->balance) @if ($s->isOnHold())<span class="pill p-bad">On hold</span>@endif</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
    <x-activity :entries="$activity" />
@endsection
