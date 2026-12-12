@extends('layouts.app')
@section('title', $student->full_name)
@section('content')
    <p><a href="{{ route('students.index') }}">← Students</a></p>
    @error('delete')<p class="notice notice--error">{{ $message }}</p>@enderror

    <div class="profile panel">
        @include('records.students._photo', ['size' => 'lg'])
        <div class="profile__main">
            <p class="profile__meta">
                <span class="tag">{{ $student->student_code }}</span>
                <a data-drawer class="tag" href="{{ route('families.show', $student->family) }}">{{ $student->family->code }}</a>
                @if ($student->class_name)<span class="tag">{{ $student->class_name }}</span>@endif
                @if ($student->isOnHold())<span class="tag tag--red">On hold</span>@endif
                @if ($student->status->value !== 'active')<span class="tag">{{ ucfirst($student->status->value) }}</span>@endif
                @unless ($student->sticker_issued_at)<span class="tag tag--red">No sticker yet</span>@endunless
            </p>
            @if ($money)
                <p class="balance @if ($student->balance < 0) is-negative @endif">@money($student->balance)</p>
                @if ($student->isOnHold())<p class="muted small">Hold reason: {{ $student->hold_reason }}</p>@endif
            @endif
        </div>
        @if ($role->canManageRecords())
            <div class="profile__actions">
                <a data-modal href="{{ route('students.edit', $student) }}" class="btn">Edit</a>
                <form method="POST" action="{{ route('students.archive', $student) }}"
                      data-confirm="{{ $student->status->value === 'archived' ? 'Restore' : 'Archive' }} {{ $student->full_name }}?"
                      data-confirm-text="{{ $student->status->value === 'archived' ? 'They will show in lists and can buy at the counter again.' : 'Archived students are hidden from lists and cannot buy at the counter. Their history and balance are kept, and you can restore them any time.' }}">
                    @csrf
                    <button type="submit" class="btn">{{ $student->status->value === 'archived' ? 'Restore' : 'Archive' }}</button>
                </form>
                <form method="POST" action="{{ route('students.destroy', $student) }}" data-danger
                      data-confirm="Delete {{ $student->full_name }}?"
                      data-confirm-text="Only for a record added by mistake. Deleting needs a zero balance; past sales stay in the history. This cannot be undone. To stop a student buying, archive instead.">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn danger">Delete</button>
                </form>
            </div>
        @endif
    </div>

    <div class="two-col">
        <section class="panel">
            <h2>Allergies and food notes</h2>
            @if ($role->canEditAllergies() || $role->canEditFoodPreference())
                <form method="POST" action="{{ route('students.notes', $student) }}" class="form">
                    @csrf @method('PUT')
                    @if ($role->canEditAllergies())
                        <label>Allergies <span class="muted small">(shown in red at the counter)</span>
                            <textarea name="allergies" rows="2" maxlength="1000">{{ old('allergies', $student->allergies) }}</textarea>
                        </label>
                    @else
                        <p><strong>Allergies:</strong> {{ $student->allergies ?: 'None recorded' }}</p>
                    @endif
                    @if ($role->canEditFoodPreference())
                        <label>Food preferences <span class="muted small">(not medical)</span>
                            <textarea name="food_preference" rows="2" maxlength="1000">{{ old('food_preference', $student->food_preference) }}</textarea>
                        </label>
                    @else
                        <p><strong>Food preferences:</strong> {{ $student->food_preference ?: 'None recorded' }}</p>
                    @endif
                    <div><button type="submit" class="btn btn--primary">Save notes</button></div>
                </form>
            @else
                <p><strong>Allergies:</strong> {{ $student->allergies ?: 'None recorded' }}</p>
                <p><strong>Food preferences:</strong> {{ $student->food_preference ?: 'None recorded' }}</p>
            @endif
        </section>

        <section class="panel">
            <h2>Family</h2>
            @foreach ($student->family->guardians as $g)
                <p><strong>{{ $g->name }}</strong>@if ($g->relationship) <span class="muted">({{ $g->relationship }})</span>@endif
                    @if ($g->is_primary)<span class="tag">Primary</span>@endif<br>
                    <span class="small">{{ $g->email }}@if ($g->phone) · {{ $g->phone }}@endif</span></p>
            @endforeach
            @php($siblings = $student->family->students->where('id', '!=', $student->id))
            @if ($siblings->isNotEmpty())
                <p class="small"><strong>Siblings:</strong>
                    @foreach ($siblings as $sib)<a data-drawer href="{{ route('students.show', $sib) }}">{{ $sib->first_name }}</a>@if (! $loop->last), @endif @endforeach
                </p>
            @endif

            @if ($role->canUploadPhotos())
                <h3>Photo</h3>
                <form method="POST" action="{{ route('students.photo.store', $student) }}" enctype="multipart/form-data" class="inline-form">
                    @csrf
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-label="Photo">
                    <button type="submit" class="btn">{{ $student->photo_path ? 'Replace photo' : 'Upload photo' }}</button>
                </form>
                @error('photo')<p class="error">{{ $message }}</p>@enderror
                @if ($student->photo_path)
                    <form method="POST" action="{{ route('students.photo.destroy', $student) }}" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="link">Remove photo</button>
                    </form>
                @endif
                <p class="muted small">Cropped to a passport-style 320 × 360 picture. Shown on the counter screen to confirm who is buying.</p>
            @endif
        </section>
    </div>

    @if ($money)
        <h2>Statement <span class="muted small">(last 100)</span></h2>
        <div class="panel table-wrap">
            <table class="table">
                <thead><tr><th>When</th><th>Type</th><th>Detail</th><th>Reference</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead>
                <tbody>
                @forelse ($statement as $e)
                    <tr>
                        <td class="nowrap">{{ $e->created_at->timezone(config('app.timezone'))->format('j M Y, g:i a') }}</td>
                        <td>{{ \Illuminate\Support\Str::headline($e->type->value) }}</td>
                        <td>{{ $e->item ?? $e->note }} @if ($e->user)<span class="muted small">by {{ $e->user->name }}</span>@endif</td>
                        <td class="small">{{ $e->reference }}</td>
                        <td @class(['num', 'is-negative' => $e->amount < 0])>@money($e->amount)</td>
                        <td @class(['num', 'is-negative' => $e->balance_after < 0])>@money($e->balance_after)</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No transactions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

@endsection
