@extends('layouts.app')
@section('title', $family->exists ? 'Edit '.$family->code : 'Add family')
@section('content')
    <p><a href="{{ $family->exists ? route('families.show', $family) : route('families.index') }}">← {{ $family->exists ? $family->code : 'Families' }}</a></p>

    <form method="POST" action="{{ $family->exists ? route('families.update', $family) : route('families.store') }}" class="panel form narrow" id="family-form">
        @csrf
        @if ($family->exists) @method('PUT') @endif

        <div class="form-row form-row--even">
            <label>Surname
                <input type="text" name="surname" id="surname" value="{{ old('surname', $family->surname) }}" required maxlength="100" autofocus>
            </label>
            <label>Family ID
                <input type="text" name="code" id="code" value="{{ old('code', $family->code) }}" required maxlength="64" placeholder="SURNAME-F##" autocapitalize="characters">
            </label>
        </div>
        @error('surname')<p class="error">{{ $message }}</p>@enderror
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <p class="muted small">Format FAMILYNAME-F##. The number is never reused, so two Thomas families get different codes.@if ($family->exists) Changing it does not affect student stickers.@endif</p>

        @for ($i = 0; $i < \App\Http\Controllers\Records\FamilyController::MAX_GUARDIANS; $i++)
            @php($g = $guardians[$i] ?? null)
            <fieldset class="fieldset">
                <legend>{{ $i === 0 ? 'Primary guardian' : 'Second guardian (optional)' }}</legend>
                <div class="form-row form-row--even">
                    <label>Name
                        <input type="text" name="guardians[{{ $i }}][name]" value="{{ old("guardians.$i.name", $g?->name) }}" maxlength="255" @required($i === 0)>
                    </label>
                    <label>Relationship
                        <input type="text" name="guardians[{{ $i }}][relationship]" value="{{ old("guardians.$i.relationship", $g?->relationship) }}" maxlength="64" placeholder="Mother, Father, Guardian…">
                    </label>
                </div>
                @error("guardians.$i.name")<p class="error">{{ $message }}</p>@enderror
                <div class="form-row form-row--even">
                    <label>Email
                        <input type="email" name="guardians[{{ $i }}][email]" value="{{ old("guardians.$i.email", $g?->email) }}" maxlength="255" @required($i === 0)>
                    </label>
                    <label>Phone
                        <input type="tel" name="guardians[{{ $i }}][phone]" value="{{ old("guardians.$i.phone", $g?->phone) }}" placeholder="+592 600 1234">
                    </label>
                </div>
                @error("guardians.$i.email")<p class="error">{{ $message }}</p>@enderror
                @error("guardians.$i.phone")<p class="error">{{ $message }}</p>@enderror
            </fieldset>
        @endfor

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">{{ $family->exists ? 'Save changes' : 'Add family' }}</button>
            <a href="{{ $family->exists ? route('families.show', $family) : route('families.index') }}" class="btn">Cancel</a>
        </div>
    </form>

    @unless ($family->exists)
        <script>
            (function () {
                const surname = document.getElementById('surname'), code = document.getElementById('code');
                let touched = code.value !== '';
                code.addEventListener('input', () => { touched = true; code.value = code.value.toUpperCase(); });
                surname.addEventListener('change', () => {
                    if (touched || !surname.value.trim()) return;
                    fetch(@js(route('families.suggest-code')) + '?surname=' + encodeURIComponent(surname.value.trim()), { headers: { Accept: 'application/json' } })
                        .then(r => r.json()).then(d => { if (!touched) code.value = d.code; }).catch(() => {});
                });
            })();
        </script>
    @endunless
@endsection
