@extends('layouts.app')
@section('title', 'Families')
@section('content')
    <div class="toolbar">
        <form method="GET" action="{{ route('families.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Family ID, surname, guardian or email" aria-label="Search families">
            <label>Show
                <select name="show" onchange="this.form.submit()">
                    <option value="">Current</option>
                    <option value="archived" @selected($archived)>Archived</option>
                </select>
            </label>
            <button type="submit" class="btn">Search</button>
        </form>
        @if ($canManage)
            <a data-modal href="{{ route('families.create') }}" class="btn btn--primary">Add family</a>
        @endif
    </div>

    <div class="panel table-wrap">
        <table class="table">
            <thead><tr>
                <th>Family ID</th><th>Primary guardian</th><th class="num">Children</th>
                @if ($money)<th class="num">Combined balance</th>@endif
            </tr></thead>
            <tbody>
            @forelse ($families as $f)
                @php($g = $f->guardians->first())
                <tr data-href="{{ route('families.show', $f) }}" style="cursor:pointer">
                    <td><a data-drawer href="{{ route('families.show', $f) }}"><strong>{{ $f->code }}</strong></a></td>
                    <td>@if ($g){{ $g->name }} <span class="muted small">{{ $g->email }}</span>@else<span class="muted">No guardian</span>@endif</td>
                    <td class="num">{{ $f->students_count }}</td>
                    @if ($money)<td @class(['num', 'is-negative' => $f->balance_total < 0])>@money((int) $f->balance_total)</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ $money ? 4 : 3 }}" class="muted">No families match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $families->links('records.pagination') }}
@endsection
