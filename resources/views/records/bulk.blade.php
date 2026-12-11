@extends('layouts.app')
@section('title', 'Bulk upload')
@section('content')
    @if ($canImportStudents)
        <section class="panel section">
            <h2>Students from a spreadsheet</h2>
            @if ($plan === null)
                <p class="muted">Save the class list from Excel as <strong>CSV</strong> with these columns. Leave <code>family_code</code> blank for a new family and one is made from the surname; children with the same surname and guardian email go into the same new family. Put an existing family ID to add a child to that family.</p>
                <p class="small"><code>{{ implode(', ', \App\Services\StudentImport::COLUMNS) }}</code></p>
                <form method="POST" action="{{ route('bulk.preview') }}" enctype="multipart/form-data" class="inline-form">
                    @csrf
                    <input type="file" name="csv" accept=".csv,text/csv" required aria-label="CSV file">
                    <button type="submit" class="btn btn--primary">Check file</button>
                    <a href="{{ route('bulk.template') }}" class="btn">Download template</a>
                </form>
                @error('csv')<p class="error">{{ $message }}</p>@enderror
                <p class="muted small">Nothing is saved until you've checked the preview.</p>
            @else
                @php($ok = collect($plan)->where('errors', []))
                @php($bad = count($plan) - $ok->count())
                <p>
                    <strong>{{ $ok->count() }}</strong> of {{ count($plan) }} rows are ready,
                    making <strong>{{ $ok->where('new_family', true)->pluck('family_code')->unique()->count() }}</strong> new families.
                    @if ($bad)<span class="is-negative">{{ $bad }} {{ \Illuminate\Support\Str::plural('row', $bad) }} with problems will be skipped; fix them in the spreadsheet and upload those rows again.</span>@endif
                </p>
                <div class="form-actions">
                    <form method="POST" action="{{ route('bulk.import') }}">
                        @csrf
                        <button type="submit" class="btn btn--primary" @disabled($ok->isEmpty())>Add {{ $ok->count() }} students</button>
                    </form>
                    <form method="POST" action="{{ route('bulk.cancel') }}">
                        @csrf
                        <button type="submit" class="btn">Start again</button>
                    </form>
                </div>
                <div class="table-wrap table-wrap--tall">
                    <table class="table">
                        <thead><tr><th>Line</th><th>Student</th><th>Class</th><th>Family</th><th>Guardian</th><th>Check</th></tr></thead>
                        <tbody>
                        @foreach ($plan as $p)
                            <tr @class(['is-failure' => $p['errors']])>
                                <td>{{ $p['line'] }}</td>
                                <td>{{ $p['row']['first_name'] }} {{ $p['row']['last_name'] }}</td>
                                <td>{{ $p['row']['class'] }}</td>
                                <td>@if ($p['family_code'])<span class="tag">{{ $p['family_code'] }}</span> <span class="muted small">{{ $p['new_family'] ? 'new' : 'existing' }}</span>@endif</td>
                                <td class="small">{{ $p['row']['guardian_name'] }} {{ $p['row']['guardian_email'] }}</td>
                                <td class="small">@if ($p['errors']){{ implode(' ', $p['errors']) }}@else<span class="tag tag--green">OK</span>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <section class="panel section">
        <h2>Photos</h2>
        <p class="muted">Name each picture with the student ID, for example <code>GIA-1017.jpg</code>. Select several pictures at once, or upload one ZIP of them. Each one is cropped to a passport-style photo and replaces any earlier photo.</p>
        <form method="POST" action="{{ route('bulk.photos') }}" enctype="multipart/form-data" class="inline-form">
            @csrf
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp,.zip" required aria-label="Photos or ZIP">
            <button type="submit" class="btn btn--primary">Upload photos</button>
        </form>
        @error('photos')<p class="error">{{ $message }}</p>@enderror
        @error('photos.*')<p class="error">{{ $message }}</p>@enderror
        <p class="muted small">Browsers send at most {{ ini_get('max_file_uploads') }} separate files at once; use a ZIP for a whole class.</p>
        @if ($r = session('photo_result'))
            <p class="notice">{{ $r['saved'] }} {{ \Illuminate\Support\Str::plural('photo', $r['saved']) }} saved.</p>
            @if ($r['unmatched'])<p class="notice notice--error">No student with these IDs: {{ implode(', ', $r['unmatched']) }}</p>@endif
            @if ($r['unreadable'])<p class="notice notice--error">Not readable as pictures: {{ implode(', ', $r['unreadable']) }}</p>@endif
        @endif
    </section>
@endsection
