@props([
    'value'    => null,
    'label'    => '',
    'tone'     => 'muted',   // muted | success | danger | warning | blue | violet | brand
    'icon'     => null,      // bootstrap-icons class, e.g. 'bi-people'
    'hint'     => null,
    'progress' => null,      // optional 0-100 percentage mini-bar
    'href'     => null,
])
@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'summary-tile summary-tile--'.$tone.' text-decoration-none d-block']) }}>
    @if($icon)
        <i class="bi {{ $icon }} summary-tile__icon"></i>
    @endif
    <div class="summary-tile__value tabular-nums">{{ $value }}</div>
    <div class="summary-tile__label">{{ $label }}</div>
    @if($hint)
        <div class="summary-tile__hint tabular-nums">{{ $hint }}</div>
    @endif
    @if(!is_null($progress))
        <div class="mini-progress"><div class="mini-progress__fill" style="width:{{ max(0, min(100, (int) $progress)) }}%"></div></div>
    @endif
</a>
@else
<div {{ $attributes->merge(['class' => 'summary-tile summary-tile--'.$tone]) }}>
    @if($icon)
        <i class="bi {{ $icon }} summary-tile__icon"></i>
    @endif
    <div class="summary-tile__value tabular-nums">{{ $value }}</div>
    <div class="summary-tile__label">{{ $label }}</div>
    @if($hint)
        <div class="summary-tile__hint tabular-nums">{{ $hint }}</div>
    @endif
    @if(!is_null($progress))
        <div class="mini-progress"><div class="mini-progress__fill" style="width:{{ max(0, min(100, (int) $progress)) }}%"></div></div>
    @endif
</div>
@endif
