@props(['name', 'value' => null, 'required' => false, 'label' => 'Mobile / WhatsApp'])
@php
    // Country codes, Guyana first. The number is stored as one string, e.g. "+592 600 1234".
    $codes = [
        '+592' => 'Guyana +592', '+1' => 'USA / Canada +1', '+44' => 'United Kingdom +44', '+1868' => 'Trinidad & Tobago +1 868',
        '+1246' => 'Barbados +1 246', '+1876' => 'Jamaica +1 876', '+597' => 'Suriname +597', '+55' => 'Brazil +55',
        '+58' => 'Venezuela +58', '+91' => 'India +91', '+86' => 'China +86', '+234' => 'Nigeria +234',
    ];
    $digits = preg_replace('/\D/', '', (string) $value);
    $code = '+592';
    if ($digits !== '') {
        foreach (collect(array_keys($codes))->sortByDesc(fn ($c) => strlen($c)) as $c) {
            if (str_starts_with($digits, ltrim($c, '+'))) { $code = $c; $digits = substr($digits, strlen($c) - 1); break; }
        }
    }
@endphp
<div class="f phone" data-phone>
    <span>{{ $label }}</span>
    <div class="row" style="gap:8px;flex-wrap:nowrap">
        <select class="i" data-phone-code aria-label="Country code" style="width:auto;flex:none">
            @foreach ($codes as $c => $l)<option value="{{ $c }}" @selected($c === $code)>{{ $l }}</option>@endforeach
        </select>
        <input class="i" type="tel" inputmode="tel" data-phone-number value="{{ $digits }}" aria-label="{{ $label }} number" @required($required) autocomplete="tel-national">
    </div>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-phone-value>
</div>
