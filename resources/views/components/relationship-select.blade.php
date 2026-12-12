@props(['name', 'value' => null])
@php
    $options = ['Mother', 'Father', 'Guardian', 'Other'];
    // Older records may hold free text (e.g. "Grandmother"); keep it selectable.
    if ($value && ! in_array($value, $options, true)) { array_splice($options, 3, 0, [$value]); }
@endphp
<select name="{{ $name }}" {{ $attributes }}>
    @foreach ($options as $o)
        <option value="{{ $o }}" @selected(($value ?: 'Mother') === $o)>{{ $o }}</option>
    @endforeach
</select>
