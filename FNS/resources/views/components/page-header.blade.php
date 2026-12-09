@props([
    'title'    => '',
    'subtitle' => null,
    'icon'     => null,   // bootstrap-icons class, e.g. 'bi-speedometer2'
])
<div {{ $attributes->merge(['class' => 'page-header']) }}>
    <div class="page-header__titles">
        <h1 class="page-header__title">
            @if($icon)<i class="bi {{ $icon }}"></i>@endif
            {{ $title }}
        </h1>
        @if($subtitle)
            <p class="page-header__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if(! $slot->isEmpty())
        <div class="page-header__actions">{{ $slot }}</div>
    @endif
</div>
