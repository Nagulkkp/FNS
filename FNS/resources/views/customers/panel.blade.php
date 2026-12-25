{{--
  Customer detail panel — loaded via AJAX into the right column of customers/index.
  Also usable standalone (fallback redirect goes to customers.show).
--}}
@php
    $bal                = $customer->current_balance;
    $panelEntryCount    = $panelEntryCount ?? $transactions->count();
    $panelTotalGiven    = $panelTotalGiven ?? (float) $transactions->where('transaction_type', 'credit')->sum('amount');
    $panelTotalGot      = $panelTotalGot ?? (float) $transactions->whereIn('transaction_type', ['payment', 'debit'])->sum('amount');
    $latestPanelPayment = $transactions->firstWhere('transaction_type', 'payment');
@endphp

<div style="display:flex;flex-direction:column;height:100%">

    {{-- ── Header ── --}}
    <div class="panel-header" style="display:flex;align-items:center;gap:.875rem;padding:.9rem 1.25rem;background:#fff;border-bottom:1px solid #e2e8f0;flex-shrink:0">
        <span class="avatar flex-shrink-0" style="width:44px;height:44px;font-size:1.1rem;background:{{ $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280') }}">
            {{ strtoupper(substr(party_name($customer), 0, 1)) }}
        </span>
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex align-items-center gap-1 flex-wrap">
                <h6 class="fw-bold mb-0 text-truncate" style="font-size:.96rem">{{ party_name($customer) }}</h6>
                <button type="button"
                        class="area-badge border-0 {{ $customer->area ? '' : 'opacity-75' }}"
                        style="font-size:.62rem;cursor:pointer"
                        data-change-area
                        data-cust-id="{{ $customer->id }}"
                        data-cust-name="{{ party_name($customer) }}"
                        data-cust-area-id="{{ $customer->area_id ?? '' }}"
                        title="{{ $customer->area ? ($customer->area->name ? $customer->area->code . ' — ' . $customer->area->name : $customer->area->code) . ' · Click to change area' : 'Click to assign area' }}">{{ $customer->area?->code ?? '+ Area' }}</button>
                @if($customer->has_missing_amount)
                    <span class="badge bg-warning text-dark" style="font-size:.62rem"><i class="bi bi-exclamation-triangle-fill"></i> Nill</span>
                @endif
                @if(!empty($collectabilityInfo['meta']))
                    <button type="button"
                            class="{{ $collectabilityInfo['meta']['soft_class'] }} border-0"
                            style="font-size:.64rem;cursor:pointer"
                            data-change-flag
                            data-cust-id="{{ $customer->id }}"
                            data-cust-name="{{ party_name($customer) }}"
                            data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                            title="Trust Flag ({{ $collectabilityInfo['is_manual'] ? 'Manual' : 'Auto' }}){{ !empty($collectabilityInfo['profitable_trusted']) ? ' · Collected exceeds total cash out (Net Profit > 0)' : '' }} — click to change">
                        {{ $collectabilityInfo['meta']['label'] }}
                        @if(!empty($collectabilityInfo['profitable_trusted']))
                            · Extra Collected
                        @endif
                        @if(($collectabilityInfo['days_unpaid'] ?? null) !== null && $bal > 0.009)
                            · {{ $collectabilityInfo['days_unpaid'] }}d unpaid
                        @endif
                    </button>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap mt-1 small text-muted" style="font-size:.73rem">
                @if($customer->phone && $customer->phone !== '0000000000')
                    <span class="tabular-nums"><i class="bi bi-telephone me-1"></i>{{ $customer->phone }}</span>
                @endif
                @if($customer->customer_code)
                    <span class="tabular-nums opacity-75">{{ $customer->customer_code }}</span>
                @endif
                @if($customer->landmark)
                    <span class="text-truncate" style="max-width:220px"><i class="bi bi-signpost-split me-1"></i>{{ $customer->landmark }}</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-1 flex-shrink-0">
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

    {{-- ── Balanced 2-Column Net Balance & Quick Actions Strip ── --}}
    <div class="cust-panel-net-bar">
        <div class="min-w-0">
            <div class="small text-muted text-uppercase" style="font-size:.64rem;letter-spacing:.06em;font-weight:700">Net Balance</div>
            @if($bal > 0)
                <div class="fw-bold text-success tabular-nums" style="font-size:1.08rem">
                    You'll Get: {{ money($bal) }}
                    <i class="bi bi-arrow-up-right text-success ms-1" style="font-size:.85rem"></i>
                </div>
            @elseif($bal < 0)
                <div class="fw-bold text-danger tabular-nums" style="font-size:1.08rem">
                    You'll Give: {{ money(abs($bal)) }}
                    <i class="bi bi-arrow-down-left text-danger ms-1" style="font-size:.85rem"></i>
                </div>
            @else
                <div class="fw-bold text-muted tabular-nums" style="font-size:1.08rem">Settled — ₹0</div>
            @endif

            <div class="d-flex align-items-center gap-2 flex-wrap mt-1 tabular-nums" style="font-size:.71rem;color:#64748b">
                <span><strong>{{ $panelEntryCount }}</strong> entries</span>
                @if($panelTotalGiven > 0)
                    <span class="opacity-50">&bull;</span>
                    <span class="text-danger">Given {{ money($panelTotalGiven) }}</span>
                @endif
                @if($panelTotalGot > 0)
                    <span class="opacity-50">&bull;</span>
                    <span class="text-success">Got {{ money($panelTotalGot) }}</span>
                @endif
                @if($customer->referred_by)
                    <span class="opacity-50">&bull;</span>
                    <span><i class="bi bi-person-check text-success"></i> Ref: {{ $customer->referred_by }}</span>
                @endif
            </div>
        </div>

        <div class="cust-panel-net-right">
            <x-customer-actions-bar
                :customer="$customer"
                :paid-amount="$latestPanelPayment ? (float) $latestPanelPayment->amount : null"
                :paid-at="$latestPanelPayment?->collected_at ?? $latestPanelPayment?->created_at"
                :remaining-balance="$bal"
                compact />
            @if(($activeLoans ?? collect())->isNotEmpty())
                <div class="d-flex flex-wrap justify-content-end gap-1">
                    @foreach($activeLoans as $al)
                        <a href="{{ route('loans.show', $al) }}" class="badge-soft badge-soft--blue text-decoration-none tabular-nums" style="font-size:.67rem">
                            <i class="bi bi-cash-stack"></i> {{ $al->ledger_no }} · {{ money($al->balance_amount) }} left
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ── Entry Column Headers ── --}}
    <div class="cust-panel-grid cust-panel-grid--head">
        <div class="text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">Entry &amp; Balance</div>
        <div class="cust-panel-col-ref text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">Mode &amp; Ref / Note</div>
        <div class="text-end text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">You Gave</div>
        <div class="text-end text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">You Got</div>
        <div class="text-end text-uppercase fw-bold text-muted" style="font-size:.62rem;letter-spacing:.07em">Actions</div>
    </div>

    {{-- ── Transaction list ── --}}
    <div style="flex:1;overflow-y:auto;background:#fff">
        @forelse($transactions as $txn)
            @php
                $entryBal   = $balanceMap[$txn->id] ?? null;
                $isCredit   = $txn->transaction_type === 'credit';
                $isPayment  = $txn->transaction_type === 'payment';
                $methodKey  = strtolower($txn->payment_method ?? 'cash');
                $methodIcon = match($methodKey) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                $methodTone = match($methodKey) { 'upi' => 'badge-soft--brand', 'bank' => 'badge-soft--blue', default => 'badge-soft--muted' };
                $dateStr    = $txn->transaction_date instanceof \Carbon\Carbon
                    ? $txn->transaction_date->format('d M Y')
                    : \Carbon\Carbon::parse($txn->transaction_date)->format('d M Y');
                $timeStr    = ($txn->collected_at ?? $txn->created_at)?->format('h:i A') ?? '—';
            @endphp
            <div class="cust-panel-grid cust-panel-grid--row">
                {{-- Col 1: Date/Time + Punctuality + Running Balance --}}
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-1 flex-wrap tabular-nums" style="font-size:.78rem;font-weight:600;color:#1f2937">
                        <span>{{ $dateStr }}</span>
                        <span class="text-muted fw-normal" style="font-size:.7rem">&bull; {{ $timeStr }}</span>
                        @if($isPayment && $txn->punctuality)
                            <x-punctuality-badge :punctuality="$txn->punctuality" class="ms-1" />
                        @endif
                    </div>
                    @if($entryBal !== null)
                        <div class="tabular-nums" style="font-size:.7rem;color:#64748b;margin-top:.12rem">
                            Balance:
                            @if($entryBal > 0)
                                <span class="text-success fw-semibold">{{ money($entryBal) }}</span>
                            @elseif($entryBal < 0)
                                <span class="text-danger fw-semibold">{{ money(abs($entryBal)) }}</span>
                            @else
                                <span class="text-muted fw-semibold">Settled</span>
                            @endif
                        </div>
                    @endif
                    {{-- Compact inline Ref/Mode on narrower split panes (< 1200px) --}}
                    <div class="cust-panel-inline-ref align-items-center gap-1 flex-wrap mt-1 tabular-nums" style="font-size:.69rem;color:#64748b">
                        <span class="badge-soft {{ $methodTone }} text-uppercase" style="font-size:.58rem;padding:.08rem .32rem">{{ strtoupper($methodKey) }}</span>
                        <span>{{ $txn->transaction_no }}</span>
                        @if($txn->note)
                            <span class="text-muted text-truncate" style="max-width:160px">&middot; {{ $txn->note }}</span>
                        @endif
                    </div>
                </div>

                {{-- Col 2: Mode & Ref / Note (>= 1200px, fills center cleanly) --}}
                <div class="cust-panel-col-ref">
                    <div class="d-flex align-items-center gap-1 flex-nowrap min-w-0">
                        <span class="badge-soft {{ $methodTone }} text-uppercase flex-shrink-0" style="font-size:.6rem;padding:.1rem .38rem">
                            <i class="bi {{ $methodIcon }}"></i> {{ strtoupper($methodKey) }}
                        </span>
                        <span class="small fw-medium text-slate-700 tabular-nums text-truncate" style="font-size:.73rem">{{ $txn->transaction_no }}</span>
                    </div>
                    @if($txn->note)
                        <div class="small text-muted text-truncate mt-1" style="font-size:.7rem" title="{{ $txn->note }}">{{ $txn->note }}</div>
                    @elseif($txn->ledger?->ledger_no)
                        <div class="small text-muted tabular-nums text-truncate mt-1" style="font-size:.69rem">
                            {{ $txn->ledger->ledger_no }}
                            @if($txn->ledger->is_loan && $txn->ledger->collection_type)
                                &middot; {{ ucfirst($txn->ledger->collection_type) }}
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Col 3: You Gave (credit) --}}
                <div class="text-end tabular-nums fw-semibold text-danger text-nowrap" style="font-size:.82rem">
                    @if($isCredit){{ money($txn->amount) }}@else<span class="text-muted fw-normal">-</span>@endif
                </div>

                {{-- Col 4: You Got (payment / debit) --}}
                <div class="text-end tabular-nums fw-semibold text-success text-nowrap" style="font-size:.82rem">
                    @if($isPayment || $txn->transaction_type === 'debit'){{ money($txn->amount) }}@else<span class="text-muted fw-normal">-</span>@endif
                </div>

                {{-- Col 5: Actions aligned inline on the right --}}
                <div class="d-flex gap-1 justify-content-end">
                    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => route('customers.index', ['customer_id' => $customer->id])]) }}"
                       class="btn-pill btn-pill--compact-icon btn-pill--blue" title="Edit entry">
                        <i class="bi bi-pencil" style="font-size:.72rem"></i>
                    </a>
                    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                          onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                        @csrf @method('PATCH')
                        <input type="hidden" name="redirect_to" value="{{ route('customers.index', ['customer_id' => $customer->id]) }}">
                        <button type="submit" class="btn-pill btn-pill--compact-icon btn-pill--amber" title="Mark inactive">
                            <i class="bi bi-pause-circle" style="font-size:.72rem"></i>
                        </button>
                    </form>
                    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                          onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Balances will be recalculated. Cannot be undone.')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="redirect_to" value="{{ route('customers.index', ['customer_id' => $customer->id]) }}">
                        <button type="submit" class="btn-pill btn-pill--compact-icon btn-pill--red" title="Delete entry">
                            <i class="bi bi-trash3" style="font-size:.72rem"></i>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bi bi-receipt" style="font-size:2rem;opacity:.3"></i>
                <p class="mt-2 small">No transactions yet.</p>
            </div>
        @endforelse
        @if($panelEntryCount > $transactions->count())
            <div class="text-center py-3 px-2 border-top bg-light">
                <span class="small text-muted">Showing latest {{ $transactions->count() }} of {{ $panelEntryCount }} entries.</span>
                <a href="{{ route('customers.show', $customer) }}" class="small fw-semibold ms-1 text-decoration-none">
                    View Full Profile <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        @endif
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
