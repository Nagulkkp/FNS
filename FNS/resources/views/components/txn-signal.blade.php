@props([
    'txn',
    'entryBalance' => null,
])
@php
    $party      = $txn->ledger?->customer ?? $txn->ledger?->supplier;
    $hasMissing = $party?->has_missing_amount ?? false;

    if (! $txn->is_active) {
        $signalClass = 'txn-signal-settled';
        $signalIcon  = 'bi-pause-circle';
        $signalText  = 'Inactive';
        $signalStyle = 'background:#f1f5f9;color:#64748b';
    } else {
        $balance = $entryBalance !== null
            ? (float) $entryBalance
            : ($txn->ledger?->is_loan
                ? (float) $txn->ledger->remaining
                : (isset($party->current_balance) ? (float) $party->current_balance : null));
        $signalStyle = '';

        if ($balance === null) {
            $signalClass = '';
            $signalIcon  = '';
            $signalText  = '';
        } elseif (abs($balance) <= 0.009) {
            $signalClass = 'txn-signal-settled';
            $signalIcon  = 'bi-check-circle-fill';
            $signalText  = 'Settled';
        } elseif ($hasMissing && $balance > 0.009) {
            $signalClass = 'txn-signal-overdue';
            $signalIcon  = 'bi-exclamation-triangle-fill';
            $signalText  = 'Missing';
        } elseif ($balance > 0.009) {
            $signalClass = 'txn-signal-pending';
            $signalIcon  = 'bi-clock-fill';
            $signalText  = money($balance);
        } else {
            $signalClass = 'txn-signal-negative';
            $signalIcon  = 'bi-arrow-return-left';
            $signalText  = money(abs($balance));
        }
    }
@endphp
@if($signalText)
    <span {{ $attributes->merge(['class' => 'txn-signal ' . $signalClass]) }} @if($signalStyle) style="{{ $signalStyle }}" @endif>
        <i class="bi {{ $signalIcon }}" style="font-size:.65rem"></i>
        {{ $signalText }}
    </span>
@endif
