@extends('layouts.app')
@section('title', 'Overview')
@section('heading', 'Health clinic overview')
@section('subtitle', 'Keep allergy information current: it shows at the counter on every scan.')
@section('content')
    {{-- The health clinic never sees balances, transactions or statements. --}}
    <div class="kpis">
        <x-kpi label="Active students" :value="$stats['students']" tone="brandk" />
        <x-kpi label="With allergies" :value="$stats['with_allergies']" tone="alert" />
        <x-kpi label="Without barcode sticker" :value="$stats['needs_sticker']" />
    </div>
    <div class="card"><h3>Students with allergies</h3>
        @if ($allergies->isEmpty())
            <p class="muted">No allergies recorded yet.</p>
        @else
        <div class="scroll"><table class="stack">
            <thead><tr><th>Student</th><th>Class</th><th>Allergy</th></tr></thead>
            <tbody>
            @foreach ($allergies as $s)
                <tr><td data-l="Student">{{ $s->full_name }}</td><td data-l="Class">{{ $s->class_name }}</td><td data-l="Allergy"><span class="pill p-warn">{{ $s->allergies }}</span></td></tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
@endsection
