@extends('layouts.app')
@section('title', $student->full_name)
@section('heading', 'Student record')
@section('actions')
    @if ($role->canManageRecords())
        @php($withdrawn = $student->status->value === 'withdrawn')
        @php($archived = $student->status->value === 'archived')
        <a data-modal href="{{ route('students.create', ['family' => $student->family_id]) }}" class="btn pri">Add sibling</a>
        <a data-modal href="{{ route('students.edit', $student) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('students.withdraw', $student) }}" class="inline"
              data-confirm="{{ $withdrawn ? 'Reinstate' : 'Withdraw' }} {{ $student->full_name }}?"
              data-confirm-text="{{ $withdrawn ? 'They can buy at the counter again.' : 'For a student who has left GIA. They can no longer buy at the counter; their balance and history are kept for refunds and records.' }}">
            @csrf<button type="submit" class="btn">{{ $withdrawn ? 'Reinstate' : 'Withdraw' }}</button>
        </form>
        <form method="POST" action="{{ route('students.archive', $student) }}" class="inline"
              data-confirm="{{ $archived ? 'Restore' : 'Archive' }} {{ $student->full_name }}?"
              data-confirm-text="{{ $archived ? 'They will show in lists and can buy at the counter again.' : 'Archived students are hidden from lists and cannot buy at the counter. Their history and balance are kept, and you can restore them any time.' }}">
            @csrf<button type="submit" class="btn">{{ $archived ? 'Restore' : 'Archive' }}</button>
        </form>
        <form method="POST" action="{{ route('students.destroy', $student) }}" class="inline" data-danger
              data-confirm="Delete {{ $student->full_name }}?"
              data-confirm-text="Only for a record added by mistake. Deleting needs a zero balance; past sales stay in the history. This cannot be undone. To stop a student buying, withdraw or archive instead.">
            @csrf @method('DELETE')<button type="submit" class="btn danger">Delete</button>
        </form>
    @endif
@endsection
@section('content')
    @error('delete')<p class="notice notice--error">{{ $message }}</p>@enderror

    {{-- Photo, name, balance (matches the prototype's student panel) --}}
    <div class="stu" data-own-title>
        <div>
            @if ($student->photo_path)
                <img class="photo" src="{{ route('students.photo', $student) }}?v={{ $student->updated_at?->timestamp }}" alt="{{ $student->full_name }}" style="object-fit:cover">
            @else
                <div class="photo" style="background:{{ ['#0D384C', '#4D6173', '#5F8C1B', '#701D20'][crc32($student->student_code) % 4] }}" role="img" aria-label="No photo yet for {{ $student->full_name }}">{{ mb_substr($student->first_name, 0, 1) }}{{ mb_substr($student->last_name, 0, 1) }}</div>
            @endif
            @if ($role->canUploadPhotos())
                <form method="POST" action="{{ route('students.photo.store', $student) }}" enctype="multipart/form-data" class="grid" style="gap:6px;margin-top:8px;width:140px">
                    @csrf
                    <label class="btn" style="min-height:40px;padding:6px 10px;font-size:13.5px">{{ $student->photo_path ? 'Change photo' : 'Upload photo' }}
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                </form>
                @if ($student->photo_path)
                    <form method="POST" action="{{ route('students.photo.destroy', $student) }}" style="width:140px;text-align:center">
                        @csrf @method('DELETE')<button type="submit" class="link small">Remove photo</button>
                    </form>
                @endif
                @error('photo')<p class="ferr" style="width:140px">{{ $message }}</p>@enderror
            @endif
        </div>
        <div>
            <h2>{{ $student->full_name }}</h2>
            <p class="muted">{{ $student->student_code }}@if ($student->class_name) · {{ $student->class_name }}@endif · <a data-drawer href="{{ route('families.show', $student->family) }}">Family {{ $student->family->code }}</a>@unless ($student->sticker_issued_at) · No sticker yet @endunless</p>
            @if ($money)
                <div class="bal {{ $student->balance < 0 ? 'neg' : '' }}">@money($student->balance)</div>
            @endif
            @if ($student->status->value !== 'active')<span class="pill p-info">{{ ucfirst($student->status->value) }}</span>
            @elseif ($student->isOnHold())<span class="pill p-bad">On hold</span> <span class="small muted">{{ $student->hold_reason }}</span>
            @elseif ($money && $student->balance < 0)<span class="pill p-bad">Negative</span>
            @elseif ($money && $student->balance < $student->effectiveAlertLevel())<span class="pill p-warn">Low</span>
            @else<span class="pill p-good">OK</span>@endif
        </div>
    </div>

    {{-- Every student has a barcode --}}
    <div class="card" style="margin-top:14px">
        <div class="row" style="justify-content:space-between">
            <h3>Barcode label</h3>
            @if ($student->sticker_issued_at)<span class="pill p-good">Issued {{ $student->sticker_issued_at->format('j M Y') }}</span>@else<span class="pill p-warn">Not issued yet</span>@endif
        </div>
        <div class="row" style="margin-top:10px;align-items:center;gap:16px">
            <x-barcode-label :student="$student" style="background:#fff;color:#111;width:230px;flex:none" />
            <div style="flex:1 1 180px">
                <p class="small muted" style="margin:0 0 8px">Code 128 sticker for the back of the badge. Scanning it opens this student at the counter.</p>
                @if (Route::has('labels.sheet') && $role->value === 'super_admin')
                    <a class="btn pri" target="_blank" rel="noopener" href="{{ route('labels.sheet', ['layout' => 'L7160', 'which' => 'codes', 'codes' => $student->student_code]) }}">Print label</a>
                @endif
            </div>
        </div>
    </div>

    <div class="card" style="margin-top:14px">
        <h3>Allergies and medical notes</h3>
        @if ($role->canEditAllergies() || $role->canEditFoodPreference())
            <form method="POST" action="{{ route('students.notes', $student) }}">
                @csrf @method('PUT')
                @if ($role->canEditAllergies())
                    <label class="f" style="margin-top:8px">School-managed, shown at the counter
                        <textarea class="i" name="allergies" rows="2" maxlength="1000">{{ old('allergies', $student->allergies) }}</textarea>
                    </label>
                @else
                    <p>{{ $student->allergies ?: 'None recorded' }}</p>
                @endif
                <h3 style="margin-top:14px">Food preference (vendor note)</h3>
                @if ($role->canEditFoodPreference())
                    <textarea class="i" name="food_preference" rows="2" maxlength="1000" aria-label="Food preference" style="width:100%;margin-top:6px">{{ old('food_preference', $student->food_preference) }}</textarea>
                @else
                    <p>@if ($student->food_preference){{ $student->food_preference }}@else<span class="muted">None</span>@endif</p>
                @endif
                <button type="submit" class="btn pri" style="margin-top:8px">{{ $role->canEditAllergies() ? 'Save allergy' : 'Save note' }}</button>
            </form>
        @else
            <p>{{ $student->allergies ?: 'None recorded' }}</p>
            <h3 style="margin-top:14px">Food preference (vendor note)</h3>
            <p>@if ($student->food_preference){{ $student->food_preference }}@else<span class="muted">None</span>@endif</p>
        @endif
    </div>

    <div class="card" style="margin-top:14px">
        @php($siblings = $student->family->students->where('id', '!=', $student->id))
        <div class="row" style="justify-content:space-between">
            <h3>Family ID <a data-drawer href="{{ route('families.show', $student->family) }}">{{ $student->family->code }}</a></h3>
            <a data-drawer href="{{ route('families.show', $student->family) }}" class="btn">View family profile</a>
        </div>
        <p class="small muted">Siblings: @forelse ($siblings as $sib)<a data-drawer href="{{ route('students.show', $sib) }}">{{ $sib->full_name }}</a>@if (! $loop->last), @endif @empty none @endforelse</p>
        @foreach ($student->family->guardians as $g)
            <p style="margin:6px 0"><b>{{ $g->name }}</b>@if ($g->relationship) <span class="muted small">({{ $g->relationship }})</span>@endif<br>
                <span class="small">{{ $g->email }}@if ($g->phone) · {{ $g->phone }}@endif</span></p>
        @endforeach
    </div>

    @if ($money)
        <div class="card" style="margin-top:14px">
            <h3>Statement</h3>
            <div class="scroll"><table>
                <thead><tr><th>Date</th><th>Item</th><th>Reference</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
                <tbody>
                @forelse ($statement as $e)
                    <tr>
                        <td class="nowrap">{{ $e->created_at->timezone(config('app.timezone'))->format('j M g:i A') }}</td>
                        <td>{{ $e->item ?? \Illuminate\Support\Str::headline($e->type->value) }} @if ($e->user)<span class="muted small">by {{ $e->user->name }}</span>@endif</td>
                        <td class="small">{{ $e->reference }}</td>
                        <td class="num {{ $e->amount < 0 ? '' : 'posv' }}">{{ $e->amount > 0 ? '+' : '' }}@money($e->amount)</td>
                        <td class="num {{ $e->balance_after < 0 ? 'neg' : '' }}">@money($e->balance_after)</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No transactions yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    @endif
@endsection
