@extends('layouts.app')
@section('title', 'Holds')
@section('content')
    <p class="muted">A student on hold can't buy at the counter. The family is emailed when a hold is placed and when it's released.</p>

    <h2>On hold ({{ $held->count() }})</h2>
    <div class="panel table-wrap">
        <table class="table">
            <thead><tr><th>Student</th><th>Family</th><th class="num">Balance</th><th>Reason</th><th>Since</th><th></th></tr></thead>
            <tbody>
            @forelse ($held as $s)
                <tr>
                    <td><strong>{{ $s->full_name }}</strong> <span class="muted small">{{ $s->student_code }}</span></td>
                    <td><span class="tag">{{ $s->family->code }}</span></td>
                    <td @class(['num', 'is-negative' => $s->balance < 0])>@money($s->balance)</td>
                    <td>{{ $s->hold_reason }}</td>
                    <td class="nowrap">{{ $s->held_at->timezone(config('app.timezone'))->format('j M') }}</td>
                    <td class="actions-cell">
                        <form method="POST" action="{{ route('vendor.holds.destroy', $s) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn">Release</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No students are on hold.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2>Put a student on hold</h2>
    <x-student-search :action="route('vendor.holds.index')" :value="request('q')" />
    @if (request()->filled('q'))
        <div class="panel">
            @forelse ($results as $s)
                <form method="POST" action="{{ route('vendor.holds.store', $s) }}" class="row-form" novalidate
                      data-confirm="Put {{ $s->full_name }} on hold?" data-confirm-text="They can't buy at the counter until a manager releases the hold. The family is emailed now and again when it's released.">
                    @csrf
                    <div class="row-form__who"><strong>{{ $s->full_name }}</strong> <span class="tag">{{ $s->family->code }}</span>
                        <span @class(['muted', 'is-negative' => $s->balance < 0])>@money($s->balance)</span></div>
                    <label class="confirm-only">Reason<input type="text" name="reason" required maxlength="255" placeholder="e.g. Balance owed for 2 weeks"></label>
                    <button type="submit" class="btn btn--primary">Put on hold</button>
                </form>
            @empty
                <p class="muted">No active students match "{{ request('q') }}" (or they're already on hold).</p>
            @endforelse
            @error('reason')<p class="error">{{ $message }}</p>@enderror
        </div>
    @endif
@endsection
