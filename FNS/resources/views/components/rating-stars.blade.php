@props([
    'rating',                // array from CustomerRatingService::for()/byIds()
    'size' => 'sm',          // sm | md
    'showPercent' => true,
    'showPopover' => true,   // clickable detail breakdown popover
    'bare' => false,         // render plain coloured stars, no pill box
])
@php
    $rating = $rating ?? ['rated' => false, 'stars' => 0, 'percent' => null, 'label' => 'Unrated', 'color' => 'muted'];
    $stars   = (float) ($rating['stars'] ?? 0);
    $percent = $rating['percent'] ?? null;
    $label   = $rating['label'] ?? 'Unrated';
    $color   = $rating['color'] ?? 'muted';
    $full    = (int) floor($stars);
    $half    = ($stars - $full) >= 0.5;
    $empty   = 5 - $full - ($half ? 1 : 0);
    $boxClass = $bare
        ? 'rating-pill rating-pill--bare rating-ink-'.$color
        : 'rating-pill badge-soft badge-soft--'.$color.($showPopover ? ' rating-pop is-clickable' : '');
@endphp
<span {{ $attributes->merge(['class' => $boxClass.' rating-pill--'.$size]) }}
      @if($showPopover) role="button" tabindex="0" data-bs-toggle="popover" @endif>
    <span class="rating-stars text-nowrap">
        @for($i=0;$i<$full;$i++)<i class="bi bi-star-fill"></i>@endfor
        @if($half)<i class="bi bi-star-half"></i>@endif
        @for($i=0;$i<$empty;$i++)<i class="bi bi-star"></i>@endfor
    </span>
    @if($showPercent && $percent !== null)
        <span class="rating-pct fw-semibold">{{ $percent }}%</span>
    @elseif($percent === null)
        <span class="rating-pct">N/A</span>
    @endif

    @if($showPopover)
        <span class="rating-pop-tpl d-none">
            <div class="rating-pop-body">
                <div class="rating-pop-head">
                    <strong>{{ $label }}</strong>
                    @if($percent !== null)<span class="text-muted">· {{ $percent }}%</span>@endif
                </div>
                <ul class="rating-pop-stats">
                    <li><span>Completed loans</span><b>{{ $rating['completed_loans'] ?? 0 }}</b></li>
                    <li><span>Active loans</span><b>{{ $rating['active_loans'] ?? 0 }}</b></li>
                    <li><span>Avg repayment</span><b>{{ isset($rating['avg_repayment_days']) && $rating['avg_repayment_days'] !== null ? $rating['avg_repayment_days'].' days' : '—' }}</b></li>
                    <li><span>On-time</span><b>{{ isset($rating['on_time_pct']) && $rating['on_time_pct'] !== null ? $rating['on_time_pct'].'%' : '—' }}</b></li>
                    <li><span>Delayed</span><b>{{ $rating['delayed_count'] ?? 0 }}</b></li>
                    <li><span>Outstanding</span><b>{{ money($rating['outstanding'] ?? 0) }}</b></li>
                    <li><span>Recommended limit</span><b>{{ money($rating['recommended_limit'] ?? 0) }}</b></li>
                </ul>
                @if(!empty($rating['reasons']))
                    <div class="rating-pop-reasons">
                        @foreach($rating['reasons'] as $r)
                            <div><i class="bi bi-dot"></i>{{ $r }}</div>
                        @endforeach
                    </div>
                @endif
            </div>
        </span>
    @endif
</span>
