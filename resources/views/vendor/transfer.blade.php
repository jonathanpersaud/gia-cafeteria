@extends('layouts.app')
@section('title', 'Sibling transfer')
@section('content')
    <p class="muted">Move money from one child to a sibling, only when a parent asks. The parent gets an email with a TR- reference.</p>

    @if (! $family)
        <x-student-search :action="route('vendor.transfer.create')" :value="request('q')" placeholder="Find the family: child's name, student ID or family ID" />
        @if (request()->filled('q'))
            <div class="panel list">
                @forelse ($results as $r)
                    <a class="list__row" href="{{ route('vendor.transfer.create', ['family' => $r->family_id]) }}">
                        <span><strong>{{ $r->family->code }}</strong> <span class="muted">{{ $r->family->surname }} family</span></span>
                        <span></span><span class="muted">Choose →</span>
                    </a>
                @empty
                    <p class="muted">No families match "{{ request('q') }}".</p>
                @endforelse
            </div>
        @endif
    @else
        <p><a href="{{ route('vendor.transfer.create') }}">← Find another family</a></p>
        <form method="POST" action="{{ route('vendor.transfer.store') }}" class="panel form narrow">
            @csrf
            <h2>{{ $family->code }} <span class="muted">· {{ $family->guardians->pluck('name')->implode(', ') }}</span></h2>
            @if ($family->students->count() < 2)
                <p class="notice">This family has only one active child, so there's no one to transfer to.</p>
            @else
                <div class="form-row">
                    <label>From
                        <select name="from" required>
                            @foreach ($family->students as $c)
                                <option value="{{ $c->id }}" @selected(old('from') == $c->id)>{{ $c->first_name }} (@money($c->balance))</option>
                            @endforeach
                        </select>
                    </label>
                    <label>To
                        <select name="to" required>
                            @foreach ($family->students as $c)
                                <option value="{{ $c->id }}" @selected(old('to', $family->students[1]->id) == $c->id)>{{ $c->first_name }} (@money($c->balance))</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @error('from')<p class="error">{{ $message }}</p>@enderror
                <label>Amount (G$)
                    <input type="number" name="amount" min="1" step="1" inputmode="numeric" required value="{{ old('amount') }}">
                </label>
                @error('amount')<p class="error">{{ $message }}</p>@enderror
                <label>Parent's request
                    <input type="text" name="parent_request" maxlength="255" required value="{{ old('parent_request') }}" placeholder="e.g. Email from Mrs Persaud, 11 Dec">
                </label>
                @error('parent_request')<p class="error">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn--primary">Move money</button>
            @endif
        </form>
    @endif
@endsection
