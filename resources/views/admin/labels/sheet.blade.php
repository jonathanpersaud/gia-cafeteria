<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Barcode labels · GIA Cafeteria</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #000; background: #e9eef0; }
        .toolbar { font-family: system-ui, sans-serif; background: #0D384C; color: #fff; padding: 12px 16px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; position: sticky; top: 0; }
        .toolbar button, .toolbar a { font: inherit; font-weight: 600; border: 0; border-radius: 8px; padding: 8px 14px; background: #fff; color: #0D384C; cursor: pointer; text-decoration: none; }
        .toolbar form { margin: 0; }
        .sheet { width: 210mm; height: 297mm; position: relative; background: #fff; margin: 12px auto; overflow: hidden; }
        .label { position: absolute; width: {{ $layout['w'] }}mm; height: {{ $layout['h'] }}mm; padding: 2.5mm 4mm; display: flex; flex-direction: column; justify-content: center; text-align: center; outline: 1px dashed #cfd8dc; }
        .label__name { font-size: {{ $layout['w'] > 90 ? '10.5pt' : '8.5pt' }}; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: .4mm; }
        .label__meta { font-size: 7.5pt; margin-top: .5mm; }
        .label svg { display: block; width: 100%; height: {{ round($layout['h'] * 0.42, 1) }}mm; margin: 0 0 .8mm; }
        .label__code { font-size: {{ $layout['w'] > 90 ? '12pt' : '10pt' }}; font-weight: 700; }
        .empty-note { font-family: system-ui, sans-serif; text-align: center; padding: 40px; }
        @media print {
            body { background: none; }
            .toolbar { display: none; }
            .sheet { margin: 0; page-break-after: always; }
            .label { outline: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>{{ $students->count() }} {{ \Illuminate\Support\Str::plural('student', $students->count()) }}, {{ $pages->count() }} {{ \Illuminate\Support\Str::plural('sheet', $pages->count()) }}</strong>
        <button type="button" onclick="window.print()">Print</button>
        @if ($students->isNotEmpty())
            <form method="POST" action="{{ route('labels.issued') }}">
                @csrf
                @foreach ($students as $s)<input type="hidden" name="ids[]" value="{{ $s->id }}">@endforeach
                <button type="submit">Mark these as issued</button>
            </form>
        @endif
        <span>Print at 100% scale on {{ $layout['name'] }}. Dashed lines don't print.</span>
    </div>

    @forelse ($pages as $page)
        <div class="sheet">
            @foreach ($page->values() as $i => $s)
                @php($col = $i % $layout['cols'])
                @php($row = intdiv($i, $layout['cols']))
                <div class="label" style="left: {{ $layout['left'] + $col * ($layout['w'] + $layout['gapX']) }}mm; top: {{ $layout['top'] + $row * ($layout['h'] + $layout['gapY']) }}mm;">
                    @if ($s)
                        {!! \App\Support\Code128::svg($s->student_code) !!}
                        <div class="label__code">{{ $s->student_code }}</div>
                        <div class="label__name">{{ $s->full_name }}@if ($s->class_name) · {{ $s->class_name }}@endif</div>
                        <div class="label__meta">Family {{ $s->family->code }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @empty
        <p class="empty-note">No students match. <a href="{{ route('labels.index') }}">Go back</a></p>
    @endforelse
</body>
</html>
