@props([
    'txn' => null,
    'customer' => null,
    'mode' => 'collection',
    'compact' => false,
])
@php
    $cust = $customer ?? $txn?->ledger?->customer ?? null;
    $hasEntryGps = $mode === 'collection' && $txn && $txn->hasCollectionLocation();
    $hasCustGps = $cust && $cust->hasLocation();

    if ($mode === 'customer') {
        $url = $hasCustGps ? $cust->navigation_url : null;
        $label = $hasCustGps ? 'Permanent Map' : null;
        $coords = $hasCustGps ? (number_format((float) $cust->latitude, 5) . ', ' . number_format((float) $cust->longitude, 5)) : null;
        $badgeCls = 'bg-teal-subtle text-teal-emphasis';
        $badgeStyle = 'background:#ccfbf1;color:#0f766e;border:1px solid #99f6e4;';
        $addressLine = \App\Services\TodayCollectionReportService::formatLocationText($cust?->address, $cust?->landmark);
    } elseif ($hasEntryGps) {
        $url = $txn->collection_location_url;
        $label = 'Collection GPS';
        $coords = $txn->collection_location_coords;
        $badgeCls = '';
        $badgeStyle = 'background:#dbeafe;color:#1d4ed8;border:1px solid #bfdbfe;';
        $addressLine = null;
    } elseif ($hasCustGps) {
        $url = $cust->navigation_url;
        $label = 'Cust Pin';
        $coords = number_format((float) $cust->latitude, 5) . ', ' . number_format((float) $cust->longitude, 5);
        $badgeCls = '';
        $badgeStyle = 'background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;';
        $addressLine = $cust?->landmark;
    } else {
        $url = null;
        $label = null;
        $coords = null;
        $badgeCls = '';
        $badgeStyle = '';
        $addressLine = \App\Services\TodayCollectionReportService::formatLocationText($cust?->address, $cust?->landmark);
    }
@endphp
@if($url)
    @if($compact)
        <a href="{{ $url }}" target="_blank" rel="external noopener" data-no-pjax
           onclick="event.stopPropagation()"
           class="badge text-decoration-none d-inline-flex align-items-center gap-1"
           style="font-size:.6rem;padding:.18rem .42rem;line-height:1.25;{{ $badgeStyle }}"
           title="Open {{ $label }} in Google Maps ({{ $coords }})">
            <i class="bi bi-geo-alt-fill"></i> {{ $label }}
        </a>
    @else
        <div class="d-flex flex-column gap-1">
            <a href="{{ $url }}" target="_blank" rel="external noopener" data-no-pjax
               onclick="event.stopPropagation()"
               class="badge text-decoration-none d-inline-flex align-items-center gap-1 align-self-start"
               style="font-size:.6rem;padding:.18rem .42rem;{{ $badgeStyle }}"
               title="Open {{ $label }} in Google Maps ({{ $coords }})">
                <i class="bi bi-geo-alt-fill"></i> {{ $label }}
            </a>
            @if($addressLine)
                <div class="small text-muted text-truncate" style="max-width:160px;font-size:.67rem" title="{{ $addressLine }}">{{ $addressLine }}</div>
            @endif
            @if($coords)
                <div class="text-muted tabular-nums" style="font-size:.62rem">{{ $coords }}</div>
            @endif
        </div>
    @endif
@elseif(!$compact && $addressLine)
    <div class="small text-muted text-truncate" style="max-width:160px;font-size:.67rem" title="{{ $addressLine }}">{{ $addressLine }}</div>
    <span class="text-muted" style="font-size:.6rem">No GPS</span>
@elseif(!$compact)
    <span class="small text-muted">—</span>
@endif
