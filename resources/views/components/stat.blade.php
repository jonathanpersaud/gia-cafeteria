@props(['label', 'value', 'money' => false, 'tone' => null])
<div @class(['stat', "stat--{$tone}" => $tone])>
    <div class="stat__label">{{ $label }}</div>
    <div class="stat__value">{{ $money ? config('cafeteria.currency').number_format($value) : number_format($value) }}</div>
</div>
