{{--
    Shared party avatar with hover card.
    Props: $party (Customer|Supplier), $bg (hex, optional), $size ('sm'|'', optional)
--}}
@php
    $partyName  = party_name($party);
    $initial    = $partyName !== '—' ? strtoupper(substr($partyName, 0, 1)) : '?';
    $sz         = $size ?? 'sm';
    $phone      = $party?->phone ?? null;
    $code       = $party?->customer_code ?? $party?->supplier_code ?? null;
    $area       = $party?->area ?? null;
    $balance    = isset($party->current_balance) ? (float) $party->current_balance : null;
    $status     = $party?->status ?? null;

    $balColor = '#6b7280'; $balLabel = 'Settled'; $balDisplay = '';
    if ($balance !== null) {
        $balColor   = $balance > 0 ? '#16a34a' : ($balance < 0 ? '#dc2626' : '#6b7280');
        $balLabel   = $balance > 0 ? "You'll Get" : ($balance < 0 ? "You'll Give" : 'Settled');
        $balDisplay = money($balance);
    }
@endphp

<div class="avatar avatar-{{ $sz }} party-avatar-pop"
     style="background:{{ $bg ?? 'var(--brand)' }};cursor:pointer"
     tabindex="0"
     role="button"
     aria-label="{{ $partyName }}"
     data-name="{{ $partyName }}"
     data-code="{{ $code ?? '' }}"
     data-phone="{{ ($phone && $phone !== '0000000000') ? $phone : '' }}"
     data-area="{{ $area ? $area->code.($area->name ? ' · '.$area->name : '') : '' }}"
     data-balance="{{ $balance !== null ? $balDisplay : '' }}"
     data-balance-color="{{ $balance !== null ? $balColor : '' }}"
     data-balance-type="{{ $balance !== null ? $balLabel : '' }}"
     data-status="{{ $status ?? '' }}">{{ $initial }}</div>
