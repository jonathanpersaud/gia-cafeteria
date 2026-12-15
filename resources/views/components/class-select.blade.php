@props(['name' => 'class_name', 'value' => null])
@php
    $classes = config('cafeteria.classes');
    if ($value && ! in_array($value, $classes, true)) { $classes[] = $value; } // keep an older free-text class
@endphp
<select name="{{ $name }}" {{ $attributes->merge(['class' => 'i']) }}>
    <option value="">Choose class…</option>
    @foreach ($classes as $c)<option value="{{ $c }}" @selected($value === $c)>{{ $c }}</option>@endforeach
</select>
