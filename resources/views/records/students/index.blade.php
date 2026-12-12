@extends('layouts.app')
@section('title', auth()->user()->role->value === 'health_clinic' ? 'Students & allergies' : 'Students')
@section('subtitle'){{ $students->total() }} {{ Str::plural('student', $students->total()) }} shown @endsection
@section('actions')
    @if (auth()->user()->role->canManageRecords())
        <a data-modal href="{{ route('students.create') }}" class="btn pri">Add student</a>
        <a href="{{ route('bulk.index') }}" class="btn">Bulk upload</a>
    @endif
@endsection
@section('content')
    <div class="card">
        <form method="GET" action="{{ route('students.index') }}" id="stuFilter">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="row" style="align-items:flex-end;gap:12px">
                <label class="f" style="flex:1">Search
                    <input class="i" type="search" name="q" value="{{ request('q') }}" placeholder="Name, student ID or family ID" aria-label="Search students">
                </label>
                <label class="f" style="width:200px">Class
                    <select class="i" name="class" onchange="this.form.submit()">
                        <option value="">All</option>
                        @foreach ($classes as $c)
                            <option value="{{ $c }}" @selected(request('class') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </form>
        @php
            $tabs = ['active' => 'Active'] + ($money ? ['on_hold' => 'On hold', 'negative' => 'Negative'] : []) + ['withdrawn' => 'Withdrawn', 'archived' => 'Archived', 'all' => 'All'];
        @endphp
        <div class="chips" style="margin:12px 0 4px">
            @foreach ($tabs as $key => $label)
                <a class="chip" href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}" aria-pressed="{{ $status === $key ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </div>
        <div class="scroll"><table class="stack">
            <thead><tr>
                <th>Student</th><th>ID</th><th>Class</th><th>Family ID</th><th>Allergy</th>
                @if ($money)<th class="num">Balance</th>@endif
                <th>Status</th>
            </tr></thead>
            <tbody>
            @forelse ($students as $s)
                <tr data-href="{{ route('students.show', $s) }}" style="cursor:pointer">
                    <td data-l="Student"><a data-drawer href="{{ route('students.show', $s) }}" class="who2" style="text-decoration:none;color:inherit"><x-av :student="$s" />{{ $s->full_name }}</a></td>
                    <td data-l="ID">{{ $s->student_code }}</td>
                    <td data-l="Class">{{ $s->class_name ?? '—' }}</td>
                    <td data-l="Family ID"><a data-drawer href="{{ route('families.show', $s->family) }}" class="tag">{{ $s->family->code }}</a></td>
                    <td data-l="Allergy">@if ($s->allergies)<span class="pill p-warn">{{ Str::limit($s->allergies, 24) }}</span>@endif</td>
                    @if ($money)<td class="num {{ $s->balance < 0 ? 'neg' : '' }}" data-l="Balance">@money($s->balance)</td>@endif
                    <td data-l="Status">
                        @if ($s->isOnHold())<span class="pill p-bad">On hold</span>
                        @elseif ($s->status->value !== 'active')<span class="pill p-info">{{ ucfirst($s->status->value) }}</span>
                        @elseif ($money && $s->balance < 0)<span class="pill p-bad">Negative</span>
                        @elseif ($money && $s->balance < $s->effectiveAlertLevel())<span class="pill p-warn">Low</span>
                        @else<span class="pill p-good">OK</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No students match.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
    {{ $students->links('records.pagination') }}
@endsection
