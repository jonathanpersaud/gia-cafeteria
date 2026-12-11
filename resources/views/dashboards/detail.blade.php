@extends('layouts.app')
@section('title', $title)
@section('subtitle')
    {{ $rows->count() }} {{ $kind === 'entries' ? Str::plural('transaction', $rows->count()) : Str::plural('student', $rows->count()) }}
    @if ($metric !== 'hold') · total @money($total)@endif
@endsection
@section('actions')<a class="btn" href="{{ route($back) }}">← Back to dashboard</a>@endsection
@section('content')
    <div class="card">
        @if ($rows->isEmpty())
            <p class="muted">Nothing to show.</p>
        @elseif ($kind === 'students')
            <div class="scroll"><table class="stack">
                <thead><tr><th>Student</th><th>Class</th><th>Family</th><th>Status</th><th class="num">Balance</th></tr></thead>
                <tbody>
                @foreach ($rows as $s)
                    <tr>
                        <td data-l="Student"><b>{{ $s->full_name }}</b> <span class="muted small">{{ $s->student_code }}</span></td>
                        <td data-l="Class">{{ $s->class_name }}</td>
                        <td data-l="Family">{{ $s->family?->code }}</td>
                        <td data-l="Status">@if ($s->isOnHold())<span class="pill p-bad">On hold</span> <span class="small muted">{{ $s->hold_reason }}</span>@else<span class="pill p-good">Active</span>@endif</td>
                        <td class="num {{ $s->balance < 0 ? 'neg' : '' }}" data-l="Balance">@money($s->balance)</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @else
            <div class="scroll"><table class="stack">
                <thead><tr><th>Time</th><th>Student</th><th>Family</th><th>Activity</th><th class="num">Amount</th></tr></thead>
                <tbody>
                @foreach ($rows as $e)
                    <tr>
                        <td data-l="Time">{{ $e->created_at->format('g:i A') }}</td>
                        <td data-l="Student">{{ $e->student?->full_name }}</td>
                        <td data-l="Family">{{ $e->student?->family?->code }}</td>
                        <td data-l="Activity">{{ $e->activityLabel() }}</td>
                        <td class="num {{ $e->amount > 0 ? 'posv' : '' }}" data-l="Amount">@money(abs($e->amount))</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endsection
