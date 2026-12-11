@extends('layouts.app')
@section('title', 'Students')
@section('content')
    @php($canManage = auth()->user()->role->canManageRecords())
    <div class="toolbar">
        <form method="GET" action="{{ route('students.index') }}" class="filters">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, student ID or family ID" aria-label="Search students">
            <label>Show
                <select name="status" onchange="this.form.submit()">
                    <option value="active" @selected($status === 'active')>Active</option>
                    @if ($money)
                        <option value="on_hold" @selected($status === 'on_hold')>On hold</option>
                        <option value="negative" @selected($status === 'negative')>Negative balance</option>
                    @endif
                    <option value="withdrawn" @selected($status === 'withdrawn')>Withdrawn</option>
                    <option value="archived" @selected($status === 'archived')>Archived</option>
                    <option value="all" @selected($status === 'all')>All</option>
                </select>
            </label>
            <label>Class
                <select name="class" onchange="this.form.submit()">
                    <option value="">All classes</option>
                    @foreach ($classes as $c)
                        <option value="{{ $c }}" @selected(request('class') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn">Search</button>
        </form>
        @if ($canManage)
            <a href="{{ route('students.create') }}" class="btn btn--primary">Add student</a>
        @endif
    </div>

    <div class="panel table-wrap">
        <table class="table">
            <thead><tr>
                <th>Student</th><th>Family</th><th>Class</th><th>Allergies</th>
                @if ($money)<th class="num">Balance</th>@endif
                <th>Status</th>
            </tr></thead>
            <tbody>
            @forelse ($students as $s)
                <tr>
                    <td><a href="{{ route('students.show', $s) }}"><strong>{{ $s->full_name }}</strong></a> <span class="muted small">{{ $s->student_code }}</span></td>
                    <td><a href="{{ route('families.show', $s->family) }}" class="tag">{{ $s->family->code }}</a></td>
                    <td>{{ $s->class_name ?? '—' }}</td>
                    <td>@if ($s->allergies)<span class="tag tag--red">{{ \Illuminate\Support\Str::limit($s->allergies, 30) }}</span>@else<span class="muted">None</span>@endif</td>
                    @if ($money)<td @class(['num', 'is-negative' => $s->balance < 0])>@money($s->balance)</td>@endif
                    <td>
                        @if ($s->isOnHold())<span class="tag tag--red">On hold</span>
                        @elseif ($s->status->value !== 'active')<span class="tag">{{ ucfirst($s->status->value) }}</span>
                        @else<span class="tag tag--green">Active</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $money ? 6 : 5 }}" class="muted">No students match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $students->links('records.pagination') }}
@endsection
