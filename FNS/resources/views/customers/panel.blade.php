{{--
  Customer detail panel — loaded via AJAX into the right column of customers/index.
  Also usable standalone (fallback redirect goes to customers.show).
--}}
@php
    $bal = $customer->current_balance;
@endphp

<div style="display:flex;flex-direction:column;height:100%">

    {{-- ── Header ── --}}
    <div class="panel-header" style="display:flex;align-items:center;gap:.875rem;padding:1rem 1.25rem;background:#fff;border-bottom:1px solid #e2e8f0;flex-shrink:0">
        <span class="avatar" style="width:46px;height:46px;font-size:1.15rem;background:{{ $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280') }}">
            {{ strtoupper(substr(party_name($customer), 0, 1)) }}
        </span>
        <div class="flex-grow-1 min-w-0">
            <h6 class="fw-bold mb-0 text-truncate" style="font-size:.95rem">{{ party_name($customer) }}</h6>
            @if($customer->phone && $customer->phone !== '0000000000')
                <span class="small text-muted"><i class="bi bi-telephone me-1"></i>{{ $customer->phone }}</span>
            @endif
            @if($customer->area)
                <span class="area-badge ms-1" style="font-size:.65rem">{{ $customer->area->code }}</span>
            @endif
            @if($customer->has_missing_amount)
                <span class="badge bg-warning text-dark ms-1" style="font-size:.65rem"><i class="bi bi-exclamation-triangle-fill"></i> Nill</span>
            @endif
        </div>
        <div class="d-flex gap-1">
            @if($customer->latitude && $customer->longitude)
                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
                   target="_blank" rel="external noopener" data-no-pjax
                   class="btn btn-outline-primary btn-sm py-0 px-2 d-flex align-items-center gap-1"
                   style="font-size:.72rem"
                   data-bs-toggle="tooltip" title="Navigate via Google Maps">
                    <i class="bi bi-cursor-fill"></i> Navigate
                </a>
            @endif
            <button type="button" class="btn-icon btn-icon-view"
                    onclick="window.collapseToList && collapseToList()" title="Back to List">
                <i class="bi bi-arrow-left"></i>
            </button>
            <button type="button" class="btn-icon btn-icon-view" onclick="toggleExpandPanel(this)" data-bs-toggle="tooltip" title="Expand Panel">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
            <a href="{{ route('customers.show', $customer) }}" class="btn-icon btn-icon-view" data-bs-toggle="tooltip" title="Full Profile">
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <a href="{{ route('customers.edit', $customer) }}" class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit">
                <i class="bi bi-pencil"></i>
            </a>
        </div>
    </div>

    {{-- ── Net balance ── --}}
    <div style="padding:.75rem 1.25rem;background:#fff;border-bottom:1px solid #e2e8f0;flex-shrink:0">
        <div class="small text-muted text-uppercase" style="font-size:.65rem;letter-spacing:.06em;font-weight:700">Net Balance</div>
        @if($bal > 0)
            <div class="fw-bold text-success" style="font-size:1.05rem">
                You'll Get: {{ money($bal) }}
                <i class="bi bi-arrow-up-right text-success ms-1" style="font-size:.85rem"></i>
            </div>
        @elseif($bal < 0)
            <div class="fw-bold text-danger" style="font-size:1.05rem">
                You'll Give: {{ money(abs($bal)) }}
                <i class="bi bi-arrow-down-left text-danger ms-1" style="font-size:.85rem"></i>
            </div>
        @else
            <div class="fw-bold text-muted" style="font-size:1.05rem">Settled — ₹0</div>
        @endif
        @if($customer->referred_by)
            <div class="small text-muted mt-1"><i class="bi bi-person-check text-success"></i> Referred by {{ $customer->referred_by }}</div>
        @endif
        @php $latestPanelPayment = $transactions->firstWhere('transaction_type', 'payment'); @endphp
        <div class="mt-2">
            <x-customer-actions-bar
                :customer="$customer"
                :paid-amount="$latestPanelPayment ? (float) $latestPanelPayment->amount : null"
                :paid-at="$latestPanelPayment?->collected_at ?? $latestPanelPayment?->created_at"
                :remaining-balance="$bal"
                compact />
        </div>
        @if(($activeLoans ?? collect())->isNotEmpty())
            <div class="d-flex flex-wrap gap-1 mt-2">
                @foreach($activeLoans as $al)
                    <a href="{{ route('loans.show', $al) }}" class="badge-soft badge-soft--blue text-decoration-none" style="font-size:.68rem">
                        <i class="bi bi-cash-stack"></i> {{ $al->ledger_no }} · {{ money($al->balance_amount) }} left
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ── Entry headers ── --}}
    <div style="display:grid;grid-template-columns:1fr 90px 90px;gap:.5rem;padding:.5rem 1.25rem;background:#f8fafc;border-bottom:1px solid #e2e8f0;flex-shrink:0">
        <div class="text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">Entries</div>
        <div class="text-end text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">You Gave</div>
        <div class="text-end text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">You Got</div>
    </div>

    {{-- ── Transaction list ── --}}
    <div style="flex:1;overflow-y:auto;background:#fff">
        @forelse($transactions as $txn)
            @php
                $entryBal = $balanceMap[$txn->id] ?? null;
                $isCredit  = $txn->transaction_type === 'credit';
                $isPayment = $txn->transaction_type === 'payment';
            @endphp
            <div style="display:grid;grid-template-columns:1fr 90px 90px;gap:.5rem;align-items:start;padding:.8rem 1.25rem;border-bottom:1px solid #f1f5f9">
                {{-- Entry info --}}
                <div>
                    <div style="font-size:.78rem;font-weight:600;color:#1f2937">
                        {{ $txn->transaction_date instanceof \Carbon\Carbon
                            ? $txn->transaction_date->format('d M Y')
                            : \Carbon\Carbon::parse($txn->transaction_date)->format('d M Y') }}
                        <span class="text-muted fw-normal" style="font-size:.7rem">
                            &bull; {{ ($txn->collected_at ?? $txn->created_at)->format('h:i A') }}
                        </span>
                        @if($txn->transaction_type === 'payment' && $txn->punctuality)
                            <x-punctuality-badge :punctuality="$txn->punctuality" class="ms-1" />
                        @endif
                    </div>
                    @if($entryBal !== null)
                        <div style="font-size:.7rem;color:#9ca3af;margin-top:.1rem">
                            Balance:
                            @if($entryBal > 0)
                                <span class="text-success">{{ money($entryBal) }}</span>
                            @elseif($entryBal < 0)
                                <span class="text-danger">{{ money(abs($entryBal)) }}</span>
                            @else
                                <span class="text-muted">Settled</span>
                            @endif
                        </div>
                    @endif
                    @if($txn->note)
                        <div style="font-size:.73rem;color:#4b5563;margin-top:.1rem;font-style:italic;word-break:break-word">
                            {{ Str::limit($txn->note, 80) }}
                        </div>
                    @endif
                    {{-- Edit / toggle / delete entry --}}
                    <div class="d-flex gap-1 mt-1">
                        <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => route('customers.index', ['customer_id' => $customer->id])]) }}"
                           class="btn btn-outline-secondary btn-sm py-0 px-1" title="Edit entry">
                            <i class="bi bi-pencil" style="font-size:.7rem"></i>
                        </a>
                        <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline m-0"
                              onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="redirect_to" value="{{ route('customers.index', ['customer_id' => $customer->id]) }}">
                            <button type="submit" class="btn btn-outline-warning btn-sm py-0 px-1" title="Mark inactive">
                                <i class="bi bi-pause-circle" style="font-size:.7rem"></i>
                            </button>
                        </form>
                        <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline m-0"
                              onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Balances will be recalculated. Cannot be undone.')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="redirect_to" value="{{ route('customers.index', ['customer_id' => $customer->id]) }}">
                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-1" title="Delete entry">
                                <i class="bi bi-trash3" style="font-size:.7rem"></i>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- You Gave (credit) --}}
                <div style="text-align:right;font-size:.82rem;font-weight:600;color:#dc2626">
                    @if($isCredit){{ money($txn->amount) }}@else<span class="text-muted">-</span>@endif
                </div>

                {{-- You Got (payment / debit) --}}
                <div style="text-align:right;font-size:.82rem;font-weight:600;color:#16a34a">
                    @if($isPayment || $txn->transaction_type === 'debit'){{ money($txn->amount) }}@else<span class="text-muted">-</span>@endif
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bi bi-receipt" style="font-size:2rem;opacity:.3"></i>
                <p class="mt-2 small">No transactions yet.</p>
            </div>
        @endforelse
    </div>

    {{-- ── Action buttons ── --}}
    <div style="display:flex;gap:.75rem;padding:.875rem 1.25rem;background:#fff;border-top:1px solid #e2e8f0;flex-shrink:0">
        <a href="{{ route('transactions.create', ['type' => 'credit', 'customer_id' => $customer->id, 'redirect_to' => route('customers.index', ['customer_id' => $customer->id])]) }}"
           class="btn flex-fill btn-sm fw-semibold"
           style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:.5rem">
            <i class="bi bi-arrow-up me-1"></i> You Gave ₹
        </a>
        <a href="{{ route('transactions.create', ['type' => 'payment', 'customer_id' => $customer->id, 'ledger_id' => ($activeLoans ?? collect())->count() === 1 ? $activeLoans->first()->id : null, 'redirect_to' => route('customers.index', ['customer_id' => $customer->id])]) }}"
           class="btn flex-fill btn-sm fw-semibold"
           style="background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;border-radius:.5rem">
            <i class="bi bi-arrow-down me-1"></i> You Got ₹
        </a>
        <a href="{{ route('loans.create', ['customer_id' => $customer->id]) }}"
           class="btn flex-fill btn-sm fw-semibold"
           style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:.5rem">
            <i class="bi bi-cash-stack me-1"></i> New Loan
        </a>
    </div>

</div>
