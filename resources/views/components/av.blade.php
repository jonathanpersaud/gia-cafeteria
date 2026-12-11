@props(['student'])
@php($bg = ['#0D384C', '#4D6173', '#5F8C1B', '#701D20'][crc32($student->student_code) % 4])
<span class="av" style="background:{{ $bg }}">{{ mb_substr($student->first_name, 0, 1) }}{{ mb_substr($student->last_name, 0, 1) }}</span>
