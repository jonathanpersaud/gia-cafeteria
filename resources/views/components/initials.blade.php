@props(['student', 'size' => ''])
@php
    $colours = ['#0D384C', '#4D6173', '#5F8C1B', '#701D20'];
    $bg = $colours[crc32($student->student_code) % 4];
@endphp
@if ($student->photo_path)
    <img class="photo {{ $size }}" src="{{ route('students.photo', $student) }}?v={{ $student->updated_at?->timestamp }}" alt="{{ $student->full_name }}" style="object-fit:cover">
@else
    <div class="photo {{ $size }}" style="background:{{ $bg }}" role="img" aria-label="No photo yet for {{ $student->full_name }}">{{ mb_substr($student->first_name, 0, 1) }}{{ mb_substr($student->last_name, 0, 1) }}</div>
@endif
