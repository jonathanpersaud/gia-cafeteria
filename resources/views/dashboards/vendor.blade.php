@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', auth()->user()->vendor?->name ?? 'Vendor')
@section('subtitle', 'Today at a glance')
@section('content')
    <div class="kpis">
        <x-kpi label="Sales today" :value="$stats['sales']" money metric="sales" tone="brandk" />
        <x-kpi label="Top-ups today" :value="$stats['topups']" money metric="topups" />
        <x-kpi label="Prepaid held" :value="$stats['held']" money metric="held" />
        <x-kpi label="Owed (negative)" :value="$stats['owed']" money metric="owed" tone="alert" />
        <x-kpi label="On hold" :value="$stats['hold']" metric="hold" :tone="$stats['hold'] ? 'alert' : ''" />
        <x-kpi label="Below alert level" :value="$stats['low']" metric="low" />
    </div>
    <div class="grid g2">
        <div class="card"><h3>Top-ups by method</h3>
            <table><tbody>
                @foreach ($methods as $label => $total)
                    <tr><td>{{ $label }}</td><td class="num">@money($total)</td></tr>
                @endforeach
            </tbody></table>
            <div class="row" style="margin-top:12px">
                <a class="btn pri" href="{{ route('vendor.top-ups.create') }}"><x-icon name="topup" />New top-up</a>
            </div>
        </div>
        <div class="card"><h3>Follow up</h3>
            @forelse ($attention as $s)
                <p class="row" style="justify-content:space-between;margin:6px 0"><span>{{ $s->full_name }} @if ($s->isOnHold())<span class="pill p-bad">On hold</span>@endif</span><b class="{{ $s->balance < 0 ? 'neg' : '' }}">@money($s->balance)</b></p>
            @empty
                <p class="muted">Nobody is negative or on hold.</p>
            @endforelse
        </div>
    </div>
    <x-activity :entries="$activity" />
@endsection
