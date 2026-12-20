@php
    $party      = $txn->ledger->customer ?? $txn->ledger->supplier;
    $area       = $txn->ledger->customer?->area ?? null;
    $landmark   = $txn->ledger->customer?->landmark ?? null;
    $isGiven    = $txn->transaction_type === 'credit';
    $avatarBg   = $isGiven ? '#dc2626' : '#16a34a';
    $typeIcon   = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
    $typeColor  = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
    $methodPill = match($txn->payment_method) { 'upi' => 'badge-soft--brand', 'bank' => 'badge-soft--blue', default => 'badge-soft--muted' };
    $entryBal   = $loanBalanceMap[$txn->id] ?? null;
    $entryTs    = ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'));
    $timeLabel  = $entryTs?->format('d M Y, h:i A') ?? '—';
@endphp
<tr @class(['table-warning-subtle' => ! $txn->is_active])>
    {{-- Party: avatar + name + date/txn --}}
    <td>
        <div class="d-flex align-items-center gap-2">
            @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
            <div class="min-w-0">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    @if($txn->ledger->customer_id)
                        <a href="{{ route('customers.show', $txn->ledger->customer_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                    @elseif($txn->ledger->supplier_id)
                        <a href="{{ route('suppliers.show', $txn->ledger->supplier_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                        <span class="badge" style="background:#ede9fe;color:#6d28d9;font-size:.58rem;padding:.1rem .35rem">Supplier</span>
                    @else
                        <span class="fw-semibold text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                    @endif
                    @unless($txn->is_active)
                        <span class="badge-soft badge-soft--muted" style="font-size:.6rem">Inactive</span>
                    @endunless
                </div>
                <div class="tabular-nums" style="font-size:.7rem;color:#9ca3af;line-height:1.35">
                    {{ $txn->transaction_date->format('d M Y') }}
                    @if($txn->ledger->is_loan)
                        &middot; {{ ucfirst($txn->ledger->collection_type ?? 'loan') }}
                    @endif
                    @if($txn->transaction_type === 'payment' && $txn->punctuality)
                        <x-punctuality-badge :punctuality="$txn->punctuality" class="ms-1" />
                    @endif
                </div>
                @if($txn->ledger->is_loan)
                    @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
                    <div class="tabular-nums" style="font-size:.68rem;line-height:1.4">
                        <span class="text-muted">Loan bal:</span>
                        <span class="fw-semibold {{ $entryLoanBal <= 0.009 ? 'text-credit' : 'text-debit' }}">{{ money($entryLoanBal) }}</span>
                    </div>
                @endif
            </div>
        </div>
    </td>

    {{-- Area / Route --}}
    <td>
        @if($area)
            <span class="area-badge" style="font-size:.64rem;padding:.12rem .4rem" title="{{ $area->name ? $area->code . ' — ' . $area->name : $area->code }}">{{ $area->code }}</span>
        @else
            <span class="small text-muted">—</span>
        @endif
        @if($landmark)
            <div class="small text-muted text-truncate mt-1" style="font-size:.7rem" title="{{ $landmark }}">{{ $landmark }}</div>
        @endif
    </td>

    {{-- Location (Collection GPS or Customer Pin fallback) --}}
    <td>
        <x-location-cell :txn="$txn" mode="collection" />
    </td>

    {{-- Mode & Time --}}
    <td>
        <span class="badge-soft {{ $methodPill }} text-uppercase" style="font-size:.62rem">
            <i class="bi {{ $methodIcon }}"></i> {{ strtoupper($txn->payment_method ?? 'cash') }}
        </span>
        <div class="small text-muted tabular-nums mt-1" style="font-size:.7rem">{{ $timeLabel }}</div>
    </td>

    {{-- Ref & Notes --}}
    <td>
        <div class="small fw-medium text-slate-700 tabular-nums text-truncate">{{ $txn->transaction_no }}</div>
        @if($txn->note)
            <div class="small text-muted text-truncate" style="max-width:180px;font-size:.7rem" title="{{ $txn->note }}">{{ $txn->note }}</div>
        @elseif($txn->ledger?->ledger_no)
            <div class="small text-muted tabular-nums text-truncate" style="font-size:.69rem">{{ $txn->ledger->ledger_no }}</div>
        @endif
        @if($isGiven && $txn->ledger?->is_loan && ((float)($txn->ledger->principal_amount ?? 0) > 0 || (float)($txn->ledger->discount_amount ?? 0) > 0 || (float)($txn->ledger->referral_bonus ?? 0) > 0))
            <div class="d-flex flex-wrap gap-1 mt-1" style="font-size:.6rem">
                @if((float)($txn->ledger->principal_amount ?? 0) > 0)
                    <span class="badge-soft badge-soft--muted">Prin {{ money($txn->ledger->principal_amount) }}</span>
                @endif
                @if((float)($txn->ledger->discount_amount ?? 0) > 0)
                    <span class="badge-soft badge-soft--warning">Disc {{ money($txn->ledger->discount_amount) }}</span>
                @endif
                @if((float)($txn->ledger->referral_bonus ?? 0) > 0)
                    <span class="badge-soft badge-soft--blue">
                        Ref {{ money($txn->ledger->referral_bonus) }}
                        @if($txn->ledger->referrerCustomer)
                            → <a href="{{ route('customers.show', $txn->ledger->referrerCustomer) }}" class="text-decoration-none">{{ party_name($txn->ledger->referrerCustomer) }}</a>
                        @endif
                    </span>
                @endif
            </div>
        @endif
    </td>

    {{-- Signals --}}
    <td class="text-center">
        <div class="txn-insight justify-content-center">
            <i class="bi {{ $typeIcon }} {{ $typeColor }}" style="font-size:1.05em"
               title="{{ ucfirst($txn->transaction_type) }}"></i>
            <x-txn-signal :txn="$txn" :entry-balance="$entryBal" />
        </div>
    </td>

    <td class="text-end fw-semibold tabular-nums text-nowrap {{ $txn->ledger?->ledger_type === 'supplier' ? '' : 'text-danger' }}" @if($txn->ledger?->ledger_type === 'supplier' && $isGiven) style="color:#6d28d9" @endif>
        @if($isGiven)
            <div>{{ money($txn->amount) }}</div>
            @if($txn->ledger?->ledger_type === 'supplier')
                <div style="font-size:.58rem;text-transform:uppercase;letter-spacing:.03em;color:#6d28d9">Supp Return</div>
            @endif
        @else
            —
        @endif
    </td>
    <td class="text-end fw-semibold text-success tabular-nums text-nowrap pe-3">
        {{ !$isGiven ? money($txn->amount) : '—' }}
    </td>
    <td>
        @include('transactions._row-actions', ['txn' => $txn])
    </td>
</tr>
