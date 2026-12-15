@extends('layouts.app')
@section('title', 'Transactions')
@section('content')
    <form method="GET" action="{{ route('transactions.index') }}" class="filters">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Student, family ID or TU-/TR- reference" aria-label="Search">
        <label>From <input type="date" name="from" value="{{ $from->toDateString() }}"></label>
        <label>To <input type="date" name="to" value="{{ $to->toDateString() }}"></label>
        <select name="type" aria-label="Type">
            <option value="">All types</option>
            @foreach (\App\Enums\LedgerType::cases() as $t)
                <option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ \Illuminate\Support\Str::headline($t->value) }}</option>
            @endforeach
        </select>
        @if ($vendors->count() > 1)
            <select name="vendor" aria-label="Vendor">
                <option value="">All vendors</option>
                @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected((string) request('vendor') === (string) $v->id)>{{ $v->name }}</option>@endforeach
            </select>
        @endif
        <button type="submit" class="btn">Filter</button>
        <button type="submit" name="export" value="csv" class="btn">Download CSV</button>
    </form>

    <div class="stats">
        <x-kpi label="Top-ups" :value="$totals['top_up']['total'] ?? 0" money tone="" />
        <x-kpi label="Sales (after voids)" :value="-(($totals['sale']['total'] ?? 0) + ($totals['void']['total'] ?? 0))" money tone="brandk" />
        <x-kpi label="Purchases" :value="$totals['sale']['count'] ?? 0" />
        <x-kpi label="Voids" :value="$totals['void']['count'] ?? 0" />
    </div>

    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>When</th><th>Student</th><th>Type</th><th>Detail</th><th>Reference</th><th>By</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
            <tbody>
            @forelse ($entries as $e)
                <tr>
                    <td class="nowrap">{{ $e->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }}</td>
                    <td>@if ($e->student && ! $e->student->trashed())<a data-drawer href="{{ route('students.show', $e->student) }}">{{ $e->student->full_name }}</a>@else{{ $e->student?->full_name }}@endif
                        <span class="muted small">{{ $e->student?->family?->code }}</span></td>
                    <td>{{ \Illuminate\Support\Str::headline($e->type->value) }}</td>
                    <td>{{ $e->item ?? $e->note }}@if ($e->method) <span class="muted small">{{ $e->method->label() }}</span>@endif</td>
                    <td class="small nowrap">{{ $e->reference }}</td>
                    <td class="small">{{ $e->user?->name }}</td>
                    <td @class(['num', 'is-negative' => $e->amount < 0])>@money($e->amount)</td>
                    <td @class(['num', 'is-negative' => $e->balance_after < 0])>@money($e->balance_after)</td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">No transactions match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $entries->links('records.pagination') }}
@endsection
