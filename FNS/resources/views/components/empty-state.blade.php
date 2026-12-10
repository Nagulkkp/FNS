@props([
    'icon'     => 'inbox',
    'title'    => 'No records found',
    'subtitle' => null,
    'ctaUrl'   => null,
    'ctaLabel' => null,
    'tone'     => 'indigo', // indigo | emerald | rose | slate
])
<div {{ $attributes->merge(['class' => 'empty-state-box text-center py-5 px-3']) }}>
    <div class="empty-state-box__icon empty-state-box__icon--{{ $tone }} mx-auto mb-3">
        <x-lucide :name="$icon" size="26" />
    </div>
    <h6 class="fw-bold text-slate-900 mb-1">{{ $title }}</h6>
    @if($subtitle)
        <p class="small text-muted mb-3 mx-auto" style="max-width:320px">{{ $subtitle }}</p>
    @endif
    @if($ctaUrl && $ctaLabel)
        <a href="{{ $ctaUrl }}" class="btn btn-brand btn-sm px-3">
            {{ $ctaLabel }}
        </a>
    @elseif(trim($slot) !== '')
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
