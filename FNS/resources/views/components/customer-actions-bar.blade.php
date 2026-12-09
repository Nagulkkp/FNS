@props([
    'customer',
    'paidAmount' => null,
    'paidAt' => null,
    'remainingBalance' => null,
    'compact' => false,
])
@php
    $rawPhone = $customer?->phone ? preg_replace('/\D+/', '', $customer->phone) : '';
    $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
    $waPhone  = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;

    $remaining = $remainingBalance !== null ? (float) $remainingBalance : (float) ($customer->current_balance ?? 0);

    $resolvedPaid = $paidAmount;
    if ($resolvedPaid === null && ($customer->last_txn_type ?? null) === 'payment' && ($customer->last_txn_amount ?? 0) > 0) {
        $resolvedPaid = (float) $customer->last_txn_amount;
    }

    $resolvedAt = $paidAt ?? ($customer->last_txn_at ?? null);
    $dateStr = $resolvedAt
        ? \Carbon\Carbon::parse($resolvedAt)->format('d M Y, h:i A')
        : now()->format('d M Y, h:i A');

    $company = app_setting('company_name', 'FNS');
    $custName = $customer->name ?? 'Customer';

    if ($resolvedPaid !== null && (float) $resolvedPaid > 0) {
        $waMsg = "Hello {$custName}, payment receipt: Paid " . money($resolvedPaid) . " on {$dateStr}. Remaining balance: " . money($remaining) . ". Thank you — {$company}";
    } else {
        $waMsg = "Hello {$custName}, account update ({$dateStr}): Remaining balance is " . money($remaining) . ". Thank you — {$company}";
    }
    $waUrl = $hasPhone ? ('https://wa.me/' . $waPhone . '?text=' . rawurlencode($waMsg)) : null;

    $hasLoc = $customer && $customer->latitude !== null && $customer->longitude !== null;
    $navUrl = $hasLoc ? ('https://www.google.com/maps/dir/?api=1&destination=' . $customer->latitude . ',' . $customer->longitude) : null;
    $btnSizeClass = $compact ? 'btn-sm py-1 px-2' : 'btn-sm py-1 px-3';
@endphp

@if($hasPhone || $hasLoc)
<div {{ $attributes->merge(['class' => 'cust-action-bar']) }} onclick="event.stopPropagation()">
    @if($hasPhone)
        <a href="tel:{{ $rawPhone }}"
           rel="external" data-no-pjax
           class="btn btn-outline-secondary {{ $btnSizeClass }} cust-action-btn"
           title="Call {{ party_name($customer) }}">
            <i class="bi bi-telephone-fill"></i>
            <span>Call</span>
        </a>
    @endif

    @if($hasLoc)
        <a href="{{ $navUrl }}"
           target="_blank" rel="external noopener" data-no-pjax
           class="btn btn-outline-primary {{ $btnSizeClass }} cust-action-btn"
           title="Navigate via Google Maps">
            <i class="bi bi-cursor-fill"></i>
            <span>Navigate</span>
        </a>
    @endif

    @if($waUrl)
        <a href="{{ $waUrl }}"
           target="_blank" rel="external noopener" data-no-pjax
           class="btn btn-outline-success {{ $btnSizeClass }} cust-action-btn"
           title="Send WhatsApp Receipt">
            <i class="bi bi-whatsapp"></i>
            <span>WhatsApp</span>
        </a>
    @endif
</div>
@endif
