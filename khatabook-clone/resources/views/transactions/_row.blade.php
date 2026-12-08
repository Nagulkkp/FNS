@php
    $party      = $txn->ledger->customer ?? $txn->ledger->supplier;
    $area       = $txn->ledger->customer?->area ?? null;
    $isGiven    = $txn->transaction_type === 'credit';
    $avatarBg   = $isGiven ? '#dc2626' : '#16a34a';
    $typeIcon   = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
    $typeColor  = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };

    // Balance performance signal
    $balance = isset($party->current_balance) ? (float)$party->current_balance : null;
    $hasMissing = $party?->has_missing_amount ?? false;
    if ($hasMissing) {
        $signalClass = 'txn-signal-overdue'; $signalIcon = 'bi-exclamation-triangle-fill'; $signalText = 'Missing';
    } elseif ($balance === null) {
        $signalClass = ''; $signalIcon = ''; $signalText = '';
    } elseif ($balance > 0) {
        $signalClass = 'txn-signal-pending'; $signalIcon = 'bi-clock-fill'; $signalText = money($balance);
    } elseif ($balance < 0) {
        $signalClass = 'txn-signal-negative'; $signalIcon = 'bi-arrow-return-left'; $signalText = money(abs($balance));
    } else {
        $signalClass = 'txn-signal-settled'; $signalIcon = 'bi-check-circle-fill'; $signalText = 'Settled';
    }
@endphp
<tr @class(['table-warning-subtle' => ! $txn->is_active])>
    {{-- Party: avatar + name + date/txn --}}
    <td>
        <div class="d-flex align-items-center gap-2">
            @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    @if($area)
                        <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                    @endif
                    <span class="fw-semibold text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                    @unless($txn->is_active)
                        <span class="badge-soft badge-soft--muted" style="font-size:.6rem">Inactive</span>
                    @endunless
                </div>
                <div style="font-size:.7rem;color:#9ca3af;line-height:1.4">
                    {{ $txn->transaction_date->format('d M Y') }} · {{ $txn->transaction_no }}
                </div>
                @if($txn->ledger->is_loan)
                    @php $entryLoanBal = $loanBalanceMap[$txn->id] ?? $txn->ledger->remaining; @endphp
                    <div style="font-size:.68rem;line-height:1.4">
                        <span class="text-muted">Loan bal:</span>
                        <span class="fw-semibold {{ $entryLoanBal <= 0.009 ? 'text-credit' : 'text-debit' }}">{{ money($entryLoanBal) }}</span>
                    </div>
                @endif
            </div>
        </div>
    </td>

    {{-- Signals: type + method icons + balance badge --}}
    <td class="text-center">
        <div class="txn-insight justify-content-center">
            <i class="bi {{ $typeIcon }} {{ $typeColor }}" style="font-size:1.05em"
               title="{{ ucfirst($txn->transaction_type) }}"></i>
            <i class="bi {{ $methodIcon }} text-muted" style="font-size:.9em"
               title="{{ ucfirst($txn->payment_method) }}"></i>
            @if($signalText)
                <span class="txn-signal {{ $signalClass }}">
                    <i class="bi {{ $signalIcon }}" style="font-size:.65rem"></i>
                    {{ $signalText }}
                </span>
            @endif
        </div>
    </td>

    <td class="text-end fw-semibold text-danger">
        {{ $isGiven ? money($txn->amount) : '—' }}
    </td>
    <td class="text-end fw-semibold text-success">
        {{ !$isGiven ? money($txn->amount) : '—' }}
    </td>
    <td>
        @include('transactions._row-actions', ['txn' => $txn])
    </td>
</tr>
