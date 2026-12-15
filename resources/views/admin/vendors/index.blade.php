@extends('layouts.app')
@section('title', 'Vendors')
@section('subtitle'){{ $vendors->where('is_active', true)->count() }} active {{ Str::plural('vendor', $vendors->where('is_active', true)->count()) }} running the cafeteria @endsection
@section('actions')<a data-modal href="{{ route('admin.vendors.create') }}" class="btn pri">Add vendor</a>@endsection
@section('content')
    @forelse ($vendors as $v)
        <div class="card" style="margin-bottom:16px">
            <div class="row" style="justify-content:space-between;align-items:flex-start">
                <div>
                    <h3 style="font-size:20px">{{ $v->name }} @unless ($v->is_active)<span class="pill p-bad">Inactive</span>@endunless</h3>
                    <p class="muted small" style="margin:2px 0 0">Started {{ $v->started_on?->format('j F Y') ?? '—' }}@if ($v->started_on) · {{ $v->started_on->diffForHumans(['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}@endif</p>
                </div>
                <div class="row">
                    @if ($v->is_active)<a data-modal href="{{ route('admin.users.create', ['vendor' => $v->id]) }}" class="btn pri">Add user</a>@endif
                    <a data-modal href="{{ route('admin.vendors.edit', $v) }}" class="btn">Edit</a>
                </div>
            </div>
            <div class="grid g2" style="margin-top:14px">
                <dl class="meta" style="margin:0">
                    <dt>Contact person</dt><dd>{{ $v->contact_name ?: '—' }}</dd>
                    <dt>Phone</dt><dd>{{ $v->contact_phone ?: '—' }}</dd>
                    <dt>Email</dt><dd>@if ($v->contact_email)<a href="mailto:{{ $v->contact_email }}">{{ $v->contact_email }}</a>@else — @endif</dd>
                    <dt>Address</dt><dd>{{ $v->address ?: '—' }}</dd>
                </dl>
                <div class="kpis" style="grid-template-columns:repeat(3,1fr);margin:0">
                    <a class="kpi" href="{{ route('admin.users.index', ['vendor' => $v->id, 'role' => 'vendor_manager']) }}"><span>Managers</span><b>{{ $v->managers_count }}</b></a>
                    <a class="kpi" href="{{ route('admin.users.index', ['vendor' => $v->id, 'role' => 'counter_staff']) }}"><span>Counter staff</span><b>{{ $v->counter_staff_count }}</b></a>
                    <div class="kpi"><span>Counters</span><b>{{ $v->counters_count }}</b></div>
                </div>
            </div>
        </div>
    @empty
        <div class="card"><p class="muted">No vendors yet. Add one before adding vendor managers or counter staff.</p></div>
    @endforelse
@endsection
