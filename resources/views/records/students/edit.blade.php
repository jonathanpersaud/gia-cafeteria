@extends('layouts.app')
@section('title', 'Edit '.$student->full_name)
@section('content')
    <p><a href="{{ route('students.show', $student) }}">← {{ $student->full_name }}</a></p>

    <form method="POST" action="{{ route('students.update', $student) }}" class="panel form narrow">
        @csrf @method('PUT')
        <p class="muted small">Student ID {{ $student->student_code }} is printed on the barcode sticker and never changes.</p>
        <div class="form-row form-row--even">
            <label>First name
                <input type="text" name="first_name" value="{{ old('first_name', $student->first_name) }}" required maxlength="100">
            </label>
            <label>Last name
                <input type="text" name="last_name" value="{{ old('last_name', $student->last_name) }}" required maxlength="100">
            </label>
        </div>
        @error('first_name')<p class="error">{{ $message }}</p>@enderror
        @error('last_name')<p class="error">{{ $message }}</p>@enderror

        <div class="form-row form-row--even">
            <label>Class
                <input type="text" name="class_name" value="{{ old('class_name', $student->class_name) }}" maxlength="32">
            </label>
            <label>Status
                <select name="status">
                    @foreach (\App\Enums\StudentStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(old('status', $student->status->value) === $st->value)>{{ ucfirst($st->value) }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label>Family
            <select name="family_id">
                @foreach ($families as $f)
                    <option value="{{ $f->id }}" @selected((string) old('family_id', $student->family_id) === (string) $f->id)>{{ $f->code }} ({{ $f->surname }})</option>
                @endforeach
                @unless ($families->contains('id', $student->family_id))
                    <option value="{{ $student->family_id }}" selected>{{ $student->family->code }} (archived)</option>
                @endunless
            </select>
        </label>
        <p class="muted small">Moving a student to another family keeps their own balance and history.</p>
        @error('family_id')<p class="error">{{ $message }}</p>@enderror

        <label>Allergies
            <textarea name="allergies" rows="2" maxlength="1000">{{ old('allergies', $student->allergies) }}</textarea>
        </label>

        <input type="hidden" name="sticker_issued" value="0">
        <label class="checkbox"><input type="checkbox" name="sticker_issued" value="1" @checked(old('sticker_issued', $student->sticker_issued_at !== null))> Barcode sticker issued</label>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Save changes</button>
            <a href="{{ route('students.show', $student) }}" class="btn">Cancel</a>
        </div>
    </form>
@endsection
