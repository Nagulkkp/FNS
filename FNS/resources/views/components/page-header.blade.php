@props([
    'title'    => '',
    'subtitle' => null,
    'icon'     => null,   // bootstrap-icons class, e.g. 'bi-speedometer2'
    'showBack' => true,
])
@php
    $slotHtml = trim((string) $slot);
    $hasCustomBack = str_contains($slotHtml, 'data-smart-back') || str_contains($slotHtml, 'bi-arrow-left');
    $shouldRenderAutoBack = $showBack && ! $hasCustomBack && ! request()->routeIs('dashboard');
    $autoBackFallback = route('dashboard');
    $autoBackHref = $shouldRenderAutoBack ? safe_return_url($autoBackFallback) : null;
@endphp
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
    @if($slotHtml !== '' || $shouldRenderAutoBack)
        <div class="page-header__actions">
            @if($shouldRenderAutoBack)
                <a href="{{ $autoBackHref }}"
                   class="btn btn-soft btn-sm"
                   data-smart-back
                   data-fallback-url="{{ $autoBackFallback }}">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            @endif
            {{ $slot }}
        </div>
    @endif
</div>
