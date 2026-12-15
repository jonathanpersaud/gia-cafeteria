@props(['student'])
{{-- The sticker as printed: barcode, student ID, name · class, family. Same on screen and on the A4 sheets. --}}
<div {{ $attributes->merge(['class' => 'lbl']) }}>
    {!! \App\Support\Code128::svg($student->student_code) !!}
    <b class="lbl-code">{{ $student->student_code }}</b><br>
    <span class="lbl-name">{{ $student->full_name }}@if ($student->class_name) · {{ $student->class_name }}@endif</span><br>
    <span class="lbl-fam">Family {{ $student->family->code }}</span>
</div>
