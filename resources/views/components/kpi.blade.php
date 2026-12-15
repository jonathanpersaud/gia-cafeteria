@props(['label', 'value', 'money' => false, 'metric' => null, 'tone' => ''])
@php($shown = $money ? \App\Support\Money::format((int) $value) : number_format($value))
@if ($metric)
    <a data-modal class="kpi kbtn {{ $tone }}" href="{{ route('kpi', $metric) }}" aria-label="{{ $label }}: {{ $shown }}. View details"><span>{{ $label }}</span><b>{{ $shown }}</b><span class="more">View details →</span></a>
@else
    <div class="kpi {{ $tone }}"><span>{{ $label }}</span><b>{{ $shown }}</b></div>
@endif
