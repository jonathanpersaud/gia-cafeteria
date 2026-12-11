{{-- $student, optional $size ('lg') --}}
@if ($student->photo_path)
    <img src="{{ route('students.photo', $student) }}?v={{ $student->updated_at?->timestamp }}" alt="Photo of {{ $student->full_name }}" @class(['photo', 'photo--lg' => ($size ?? null) === 'lg'])>
@else
    <span @class(['avatar', 'avatar--lg' => ($size ?? null) === 'lg']) aria-hidden="true">{{ $student->initials() }}</span>
@endif
