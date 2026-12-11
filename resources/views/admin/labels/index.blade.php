@extends('layouts.app')
@section('title', 'Barcode labels')
@section('content')
    <p class="muted">Code 128 stickers with the student ID, for Avery A4 label sheets. The sheet opens in a new tab; print it at <strong>100% scale</strong> (not "fit to page"), or choose Save as PDF.</p>

    <form method="GET" action="{{ route('labels.sheet') }}" target="_blank" class="panel form narrow" id="labels-form">
        <label>Label sheet
            <select name="layout">
                @foreach ($layouts as $key => $l)<option value="{{ $key }}">{{ $l['name'] }}</option>@endforeach
            </select>
        </label>

        <fieldset class="fieldset">
            <legend>Which students</legend>
            <label class="checkbox"><input type="radio" name="which" value="no_sticker" checked> Students without a sticker yet ({{ $noSticker }})</label>
            <label class="checkbox"><input type="radio" name="which" value="class"> One class</label>
            <select name="class" aria-label="Class" data-for="class">
                @foreach ($classes as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
            </select>
            <label class="checkbox"><input type="radio" name="which" value="codes"> These student IDs</label>
            <textarea name="codes" rows="2" placeholder="GIA-1017, GIA-1018" aria-label="Student IDs" data-for="codes"></textarea>
            <label class="checkbox"><input type="radio" name="which" value="all"> All active students</label>
        </fieldset>

        <div class="form-row form-row--even">
            <label>Skip labels already used on the sheet
                <input type="number" name="skip" value="0" min="0" max="100" inputmode="numeric">
            </label>
            <label>Copies of each label
                <input type="number" name="copies" value="1" min="1" max="5" inputmode="numeric">
            </label>
        </div>

        <div class="form-actions"><button type="submit" class="btn btn--primary">Open printable sheet</button></div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('labels-form');
            const sync = () => {
                const which = form.querySelector('[name=which]:checked').value;
                form.querySelectorAll('[data-for]').forEach(el => { el.hidden = el.dataset.for !== which; });
            };
            form.querySelectorAll('[name=which]').forEach(r => r.addEventListener('change', sync));
            sync();
        })();
    </script>
@endsection
