@extends('layouts.app')
@section('title', 'Add student')
@section('content')
    <p><a href="{{ $family ? route('families.show', $family) : route('students.index') }}">← {{ $family ? $family->code : 'Students' }}</a></p>

    @php($mode = old('family_mode', $family || $families->isNotEmpty() ? 'existing' : 'new'))
    <form method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="panel form narrow" id="student-form">
        @csrf
        <h2>Student</h2>
        <div class="form-row form-row--even">
            <label>First name
                <input type="text" name="first_name" value="{{ old('first_name') }}" required maxlength="100" autofocus>
            </label>
            <label>Last name
                <input type="text" name="last_name" id="last_name" value="{{ old('last_name', $family?->surname) }}" required maxlength="100">
            </label>
        </div>
        @error('first_name')<p class="error">{{ $message }}</p>@enderror
        @error('last_name')<p class="error">{{ $message }}</p>@enderror

        <div class="form-row form-row--even">
            <label>Class <span class="muted small">(optional)</span>
                <input type="text" name="class_name" value="{{ old('class_name') }}" maxlength="32" placeholder="e.g. Grade 4B">
            </label>
            <label>Photo <span class="muted small">(optional)</span>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            </label>
        </div>
        @error('photo')<p class="error">{{ $message }}</p>@enderror

        <label>Allergies <span class="muted small">(optional; shown in red at the counter)</span>
            <textarea name="allergies" rows="2" maxlength="1000">{{ old('allergies') }}</textarea>
        </label>

        <h2>Family</h2>
        <fieldset class="segmented">
            <legend class="sr-only">Family</legend>
            <label><input type="radio" name="family_mode" value="existing" @checked($mode === 'existing') @disabled($families->isEmpty())> Existing family</label>
            <label><input type="radio" name="family_mode" value="new" @checked($mode === 'new')> New family</label>
        </fieldset>

        <div data-mode="existing">
            <label>Family
                <select name="family_id">
                    <option value="">Choose…</option>
                    @foreach ($families as $f)
                        <option value="{{ $f->id }}" @selected((string) old('family_id', $family?->id) === (string) $f->id)>{{ $f->code }} ({{ $f->surname }})</option>
                    @endforeach
                </select>
            </label>
            @error('family_id')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div data-mode="new">
            <label>Family ID
                <input type="text" name="family_code" id="family_code" value="{{ old('family_code') }}" maxlength="64" placeholder="SURNAME-F##" autocapitalize="characters">
            </label>
            <p class="muted small">Suggested from the last name. Change it only if GIA already uses another code for this family.</p>
            @error('family_code')<p class="error">{{ $message }}</p>@enderror
            <div class="form-row form-row--even">
                <label>Guardian name
                    <input type="text" name="guardian_name" value="{{ old('guardian_name') }}" maxlength="255">
                </label>
                <label>Relationship <span class="muted small">(optional)</span>
                    <input type="text" name="guardian_relationship" value="{{ old('guardian_relationship') }}" maxlength="64" placeholder="Mother, Father, Guardian…">
                </label>
            </div>
            @error('guardian_name')<p class="error">{{ $message }}</p>@enderror
            <div class="form-row form-row--even">
                <label>Guardian email
                    <input type="email" name="guardian_email" value="{{ old('guardian_email') }}" maxlength="255">
                </label>
                <label>Phone <span class="muted small">(optional)</span>
                    <input type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" placeholder="+592 600 1234">
                </label>
            </div>
            @error('guardian_email')<p class="error">{{ $message }}</p>@enderror
            @error('guardian_phone')<p class="error">{{ $message }}</p>@enderror
            <p class="muted small">Add a second guardian afterwards from the family page.</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Add student</button>
            <a href="{{ route('students.index') }}" class="btn">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('student-form');
            const sync = () => {
                const mode = form.querySelector('[name=family_mode]:checked')?.value || 'new';
                form.querySelectorAll('[data-mode]').forEach(el => { el.hidden = el.dataset.mode !== mode; });
            };
            form.querySelectorAll('[name=family_mode]').forEach(r => r.addEventListener('change', sync));
            sync();

            // Suggest the next family ID from the last name until the user types their own.
            const last = document.getElementById('last_name'), code = document.getElementById('family_code');
            let touched = code.value !== '';
            code.addEventListener('input', () => { touched = true; code.value = code.value.toUpperCase(); });
            const suggest = () => {
                if (touched || !last.value.trim()) return;
                fetch(@js(route('families.suggest-code')) + '?surname=' + encodeURIComponent(last.value.trim()), { headers: { Accept: 'application/json' } })
                    .then(r => r.json()).then(d => { if (!touched) code.value = d.code; }).catch(() => {});
            };
            last.addEventListener('change', suggest);
            form.querySelectorAll('[name=family_mode]').forEach(r => r.addEventListener('change', suggest));
        })();
    </script>
@endsection
