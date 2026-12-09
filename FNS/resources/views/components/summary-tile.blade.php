@props([
    'value'  => null,
    'label'  => '',
    'tone'   => 'muted',   // muted | success | danger | warning | blue | violet | brand
    'icon'   => null,      // bootstrap-icons class, e.g. 'bi-people'
    'hint'   => null,
    'href'   => null,
])
@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'summary-tile summary-tile--'.$tone.' text-decoration-none d-block']) }}>
    @if($icon)
        <i class="bi {{ $icon }} summary-tile__icon"></i>
    @endif
    <div class="summary-tile__value">{{ $value }}</div>
    <div class="summary-tile__label">{{ $label }}</div>
    @if($hint)
        <div class="summary-tile__hint">{{ $hint }}</div>
    @endif
</a>
@else
<div {{ $attributes->merge(['class' => 'summary-tile summary-tile--'.$tone]) }}>
    @if($icon)
        <i class="bi {{ $icon }} summary-tile__icon"></i>
    @endif
    <div class="summary-tile__value">{{ $value }}</div>
    <div class="summary-tile__label">{{ $label }}</div>
    @if($hint)
        <div class="summary-tile__hint">{{ $hint }}</div>
    @endif
</div>
@endif
