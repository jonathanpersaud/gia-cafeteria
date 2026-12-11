@extends('layouts.app')
@section('title', 'Top-ups')
@section('content')
    @if (! $student)
        <x-student-search :action="route('vendor.top-ups.create')" :value="request('q')" />

        @if (request()->filled('q'))
            <div class="panel list">
                @forelse ($results as $r)
                    <a class="list__row" href="{{ route('vendor.top-ups.create', ['student' => $r->id]) }}">
                        <span><strong>{{ $r->full_name }}</strong> <span class="muted">{{ $r->student_code }} · {{ $r->class_name }}</span></span>
                        <span class="tag">{{ $r->family->code }}</span>
                        <span @class(['amount', 'is-negative' => $r->balance < 0])>@money($r->balance)</span>
                    </a>
                @empty
                    <p class="muted">No active students match "{{ request('q') }}".</p>
                @endforelse
            </div>
        @endif
    @else
        <p><a href="{{ route('vendor.top-ups.create') }}">← Find another student</a></p>

        <form method="POST" action="{{ route('vendor.top-ups.store') }}" class="panel form">
            @csrf
            <h2>{{ $student->family->code }} <span class="muted">· {{ $student->family->guardians->pluck('name')->implode(', ') }}</span></h2>
            <p class="muted">Enter an amount for one child, or split the payment across siblings.</p>

            @error('amounts')<p class="error">{{ $message }}</p>@enderror

            <table class="table">
                <thead><tr><th>Child</th><th>Class</th><th class="num">Balance</th><th class="num">Top-up (G$)</th></tr></thead>
                <tbody>
                @foreach ($student->family->students as $child)
                    <tr @class(['is-selected' => $child->is($student)])>
                        <td><strong>{{ $child->full_name }}</strong> <span class="muted">{{ $child->student_code }}</span>
                            @if ($child->isOnHold())<span class="tag tag--red">On hold</span>@endif</td>
                        <td>{{ $child->class_name }}</td>
                        <td @class(['num', 'is-negative' => $child->balance < 0])>@money($child->balance)</td>
                        <td class="num">
                            <input type="number" name="amounts[{{ $child->id }}]" min="0" step="1" inputmode="numeric"
                                   value="{{ old("amounts.{$child->id}") }}" aria-label="Top-up for {{ $child->first_name }}" class="input-amount">
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <div class="form-row">
                <label>Payment method
                    <select name="method" required>
                        @foreach ($methods as $m)
                            <option value="{{ $m->value }}" @selected(old('method') === $m->value)>{{ $m->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Note (optional)
                    <input type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="e.g. bank ref or who paid">
                </label>
            </div>

            <button type="submit" class="btn btn--primary">Record top-up</button>
        </form>
    @endif
@endsection
