@php
    $party      = $txn->ledger->customer ?? $txn->ledger->supplier;
    $area       = $txn->ledger->customer?->area ?? null;
    $isGiven    = $txn->transaction_type === 'credit';
    $avatarBg   = $isGiven ? '#dc2626' : '#16a34a';
    $typeIcon   = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
    $typeColor  = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };

    $entryBal   = $loanBalanceMap[$txn->id] ?? null;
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
                    @if($txn->ledger->customer_id)
                        <a href="{{ route('customers.show', $txn->ledger->customer_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                    @elseif($txn->ledger->supplier_id)
                        <a href="{{ route('suppliers.show', $txn->ledger->supplier_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                    @else
                        <span class="fw-semibold text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                    @endif
                    @unless($txn->is_active)
                        <span class="badge-soft badge-soft--muted" style="font-size:.6rem">Inactive</span>
                    @endunless
                </div>
                <div style="font-size:.7rem;color:#9ca3af;line-height:1.4">
                    {{ $txn->transaction_date->format('d M Y') }}
                    @if($txn->transaction_type === 'payment' && ($txn->collected_at || $txn->created_at))
                        · {{ ($txn->collected_at ?? $txn->created_at)->format('h:i A') }}
                    @endif
                    · {{ $txn->transaction_no }}
                </div>
                @if($txn->transaction_type === 'payment' && $txn->punctuality)
                    <div class="mt-1">
                        <x-punctuality-badge :punctuality="$txn->punctuality" />
                    </div>
                @endif
                @if($txn->ledger->is_loan)
                    @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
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
            <x-txn-signal :txn="$txn" :entry-balance="$entryBal" />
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
