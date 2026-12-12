@extends('layouts.app')
@section('title', $family->code)
@section('content')
    <p><a href="{{ route('families.index') }}">← Families</a></p>
    @error('delete')<p class="notice notice--error">{{ $message }}</p>@enderror
    @if ($family->isArchived())<p class="notice">This family is archived.</p>@endif

    <div class="toolbar">
        <div>
            <strong>{{ $family->surname }} family</strong>
            @if ($money)<span class="muted">· combined balance</span> <strong @class(['is-negative' => $family->students->sum('balance') < 0])>@money((int) $family->students->sum('balance'))</strong>@endif
        </div>
        @if ($canManage)
            <div class="actions">
                <a data-modal href="{{ route('students.create', ['family' => $family->id]) }}" class="btn btn--primary">Add child</a>
                <a data-modal href="{{ route('families.edit', $family) }}" class="btn">Edit family</a>
                <form method="POST" action="{{ route('families.archive', $family) }}"
                      data-confirm="{{ $family->isArchived() ? 'Restore' : 'Archive' }} family {{ $family->code }}?"
                      data-confirm-text="{{ $family->isArchived() ? 'The family and its children show in lists again.' : 'The family is hidden from lists and its children cannot buy at the counter. History and balances are kept.' }}">
                    @csrf
                    <button type="submit" class="btn">{{ $family->isArchived() ? 'Restore' : 'Archive' }}</button>
                </form>
            </div>
        @endif
    </div>

    <div class="two-col">
        <section class="panel">
            <h2>Children</h2>
            @forelse ($family->students as $s)
                <a data-drawer href="{{ route('students.show', $s) }}" class="child-row">
                    @include('records.students._photo', ['student' => $s])
                    <span class="child-row__name"><strong>{{ $s->full_name }}</strong><br><span class="muted small">{{ $s->student_code }}@if ($s->class_name) · {{ $s->class_name }}@endif @if ($s->status->value !== 'active') · {{ ucfirst($s->status->value) }}@endif</span></span>
                    @if ($money)<span @class(['num', 'is-negative' => $s->balance < 0])>@money($s->balance)</span>@endif
                </a>
            @empty
                <p class="muted">No children yet.</p>
            @endforelse
        </section>

        <section class="panel">
            <h2>Guardians</h2>
            @forelse ($family->guardians as $g)
                <p><strong>{{ $g->name }}</strong>@if ($g->relationship) <span class="muted">({{ $g->relationship }})</span>@endif
                    @if ($g->is_primary)<span class="tag">Primary</span>@endif<br>
                    <span class="small">{{ $g->email ?: 'No email' }}@if ($g->phone) · {{ $g->phone }}@endif</span></p>
            @empty
                <p class="muted">No guardians. Emails can't be sent until one is added.</p>
            @endforelse
        </section>
    </div>

    @if ($money)
        <h2>Activity</h2>
        <form method="GET" action="{{ route('families.show', $family) }}" class="filters">
            <label>From <input type="date" name="from" value="{{ $from->toDateString() }}"></label>
            <label>To <input type="date" name="to" value="{{ $to->toDateString() }}"></label>
            <label>Child
                <select name="student">
                    <option value="">All</option>
                    @foreach ($family->students as $s)<option value="{{ $s->id }}" @selected(request('student') == $s->id)>{{ $s->first_name }}</option>@endforeach
                </select>
            </label>
            <label>Type
                <select name="type">
                    <option value="">All</option>
                    <option value="top_up" @selected(request('type') === 'top_up')>Top-ups</option>
                    <option value="sale" @selected(request('type') === 'sale')>Purchases and voids</option>
                    <option value="transfer" @selected(request('type') === 'transfer')>Transfers</option>
                </select>
            </label>
            <button type="submit" class="btn">Filter</button>
            <button type="submit" name="export" value="csv" class="btn">Download CSV</button>
        </form>
        <div class="panel table-wrap">
            <table class="table">
                <thead><tr><th>When</th><th>Child</th><th>Type</th><th>Detail</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
                <tbody>
                @forelse ($activity as $e)
                    <tr>
                        <td class="nowrap">{{ $e->created_at->timezone(config('app.timezone'))->format('j M, g:i a') }}</td>
                        <td>{{ $e->student?->first_name }}</td>
                        <td>{{ \Illuminate\Support\Str::headline($e->type->value) }}</td>
                        <td>{{ $e->item ?? $e->note }} <span class="muted small">{{ $e->reference }}</span></td>
                        <td @class(['num', 'is-negative' => $e->amount < 0])>@money($e->amount)</td>
                        <td @class(['num', 'is-negative' => $e->balance_after < 0])>@money($e->balance_after)</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No activity in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($canManage && $family->students->isEmpty())
        <details class="danger-zone">
            <summary>Delete this family</summary>
            <p class="small">Only possible while the family has no children on record.</p>
            <form method="POST" action="{{ route('families.destroy', $family) }}" data-danger
                  data-confirm="Delete family {{ $family->code }}?" data-confirm-text="This cannot be undone.">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn--danger">Delete {{ $family->code }}</button>
            </form>
        </details>
    @endif
@endsection
