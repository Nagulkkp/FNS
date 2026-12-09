@extends('layouts.app')
@section('title', 'Customer Profile')

@section('content')
    <x-page-header title="Customer Profile" :subtitle="$customer->customer_code" icon="bi-person-circle">
        @if($customer->latitude && $customer->longitude)
            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
               target="_blank" rel="external noopener" data-no-pjax
               class="btn btn-primary btn-sm">
                <i class="bi bi-cursor-fill me-1"></i> Navigate
            </a>
        @endif
        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <a href="{{ route('customers.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Customers
        </a>
    </x-page-header>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <span class="avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem;">{{ strtoupper(substr(party_name($customer),0,1)) }}</span>
                    <h5 class="fw-bold mb-0">{{ party_name($customer) }}</h5>
                    <p class="text-muted small mb-2">{{ $customer->customer_code }}</p>
                    <div class="d-flex justify-content-center gap-2 flex-wrap mb-1">
                        @if($customer->area)
                            <span class="badge-soft badge-soft--blue"><i class="bi bi-map"></i> {{ $customer->area->code }}{{ $customer->area->name ? ' — '.$customer->area->name : '' }}</span>
                        @endif
                        @if($customer->has_missing_amount)
                            <span class="badge-soft badge-soft--warning"><i class="bi bi-exclamation-triangle-fill"></i> Nill / Missing Amount</span>
                        @endif
                    </div>
                    <span class="badge-soft {{ $customer->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">{{ ucfirst($customer->status) }}</span>
                    @if($customer->is_hidden)
                        <span class="badge-soft badge-soft--muted"><i class="bi bi-eye-slash"></i> Hidden</span>
                    @endif

                    <hr>
                    <div class="text-start small">
                        <p class="mb-1"><i class="bi bi-telephone"></i> {{ $customer->phone }}</p>
                        <p class="mb-1"><i class="bi bi-envelope"></i> {{ $customer->email ?? '—' }}</p>
                        @if($customer->referred_by)
                            <p class="mb-1"><i class="bi bi-person-check text-success"></i> Ref: <strong>{{ $customer->referred_by }}</strong></p>
                        @endif
                        <p class="mb-1"><i class="bi bi-geo-alt"></i> {{ $customer->address ?? '—' }}</p>
                        @if($customer->landmark)
                            <p class="mb-1"><i class="bi bi-signpost-split text-primary"></i> Landmark: <strong>{{ $customer->landmark }}</strong></p>
                        @endif
                        @if($customer->latitude && $customer->longitude)
                            <p class="mb-0 mt-2 d-flex align-items-center gap-2 flex-wrap">
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
                                   target="_blank" rel="external noopener" data-no-pjax
                                   class="btn btn-primary btn-sm">
                                    <i class="bi bi-cursor-fill me-1"></i> Navigate
                                </a>
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-soft btn-sm" title="Change Permanent Location">
                                    <i class="bi bi-geo-alt"></i> Edit Pin
                                </a>
                                <span class="text-muted" style="font-size:.72rem">
                                    {{ number_format((float) $customer->latitude, 5) }}, {{ number_format((float) $customer->longitude, 5) }}
                                </span>
                            </p>
                        @else
                            <p class="mb-0 mt-2">
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-geo-alt me-1"></i> Add Permanent Location
                                </a>
                            </p>
                        @endif
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Opening</span><span>{{ money($customer->opening_balance) }}</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold">
                        <span>Current Balance</span>
                        <span class="{{ $currentBalance > 0 ? 'text-debit' : 'text-credit' }}">{{ money($currentBalance) }}</span>
                    </div>

                    <hr>
                    {{-- Customer rating & recommended credit limit --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Rating</span>
                        <x-rating-stars :rating="$rating" size="md" />
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Recommended Limit</span>
                        <span class="fw-bold text-brand">{{ money($rating['recommended_limit']) }}</span>
                    </div>
                    <div class="text-muted mt-1" style="font-size:.72rem;">
                        <i class="bi bi-info-circle"></i> Tap the rating for the full breakdown.
                    </div>

                    <hr>
                    @php
                        $latestPayment = $transactions->firstWhere('transaction_type', 'payment');
                    @endphp
                    <div class="mb-3 d-flex justify-content-center">
                        <x-customer-actions-bar
                            :customer="$customer"
                            :paid-amount="$latestPayment ? (float) $latestPayment->amount : null"
                            :paid-at="$latestPayment?->collected_at ?? $latestPayment?->created_at"
                            :remaining-balance="$currentBalance" />
                    </div>
                    @php
                        $rawCustPhone = $customer->phone ? preg_replace('/\D+/', '', $customer->phone) : '';
                        $hasCustPhone = $rawCustPhone && $rawCustPhone !== '0000000000' && strlen($rawCustPhone) >= 7;
                        $waCustPhone  = strlen($rawCustPhone) === 10 ? '91' . $rawCustPhone : $rawCustPhone;
                        $waCustText   = rawurlencode("Hello {$customer->name}, your current outstanding balance is " . money($currentBalance) . ". Thank you — " . app_setting('company_name', 'FNS'));
                        $singleActiveLoan = $loans->where('status', 'active')->count() === 1 ? $loans->where('status', 'active')->first() : null;
                    @endphp
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="{{ route('transactions.create', ['type' => 'credit', 'customer_id' => $customer->id, 'redirect_to' => route('customers.show', $customer)]) }}"
                           class="btn btn-outline-danger btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Add Credit (You Gave)">
                            <i class="bi bi-arrow-up-circle"></i>
                        </a>
                        <a href="{{ route('transactions.create', ['type' => 'payment', 'customer_id' => $customer->id, 'ledger_id' => $singleActiveLoan?->id, 'redirect_to' => route('customers.show', $customer)]) }}"
                           class="btn btn-outline-success btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Record Payment (You Got)">
                            <i class="bi bi-arrow-down-circle"></i>
                        </a>
                        <a href="{{ route('loans.create', ['customer_id' => $customer->id]) }}"
                           class="btn btn-outline-primary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="New Loan">
                            <i class="bi bi-cash-stack"></i>
                        </a>
                        <a href="{{ route('reminders.create', ['customer_id' => $customer->id]) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Send Reminder">
                            <i class="bi bi-bell"></i>
                        </a>
                        @if($hasCustPhone && $currentBalance > 0.009)
                            <a href="https://wa.me/{{ $waCustPhone }}?text={{ $waCustText }}"
                               target="_blank" rel="external" data-no-pjax
                               class="btn btn-outline-success btn-sm p-0 d-flex align-items-center justify-content-center"
                               style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                               data-bs-toggle="tooltip" title="WhatsApp Balance Reminder">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        @endif
                        <a href="{{ route('customers.edit', $customer) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Edit Profile">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="{{ route('customers.inactive-transactions', $customer) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center position-relative"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Inactive Transactions{{ $inactiveCount > 0 ? ' ('.$inactiveCount.')' : '' }}">
                            <i class="bi bi-archive"></i>
                            @if($inactiveCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size:.5rem;padding:.15em .3em">{{ $inactiveCount }}</span>
                            @endif
                        </a>
                        <form action="{{ route('customers.toggle-status', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('PATCH')
                            <button type="button"
                                    class="btn {{ $customer->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }} btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="{{ $customer->status === 'active' ? 'Mark Inactive' : 'Activate Customer' }}"
                                    data-confirm="{{ $customer->status === 'active' ? 'Mark this customer inactive? They will be hidden from the default list.' : 'Reactivate this customer?' }}"
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi {{ $customer->status === 'active' ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                            </button>
                        </form>
                        <form action="{{ route('customers.toggle-hidden', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('PATCH')
                            <button type="button"
                                    class="btn {{ $customer->is_hidden ? 'btn-outline-success' : 'btn-outline-secondary' }} btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="{{ $customer->is_hidden ? 'Unhide Customer' : 'Hide Customer' }}"
                                    data-confirm="{{ $customer->is_hidden ? 'Make this customer visible in the default list again?' : 'Hide this customer from the default list? They stay accessible via the Hidden filter.' }}"
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi {{ $customer->is_hidden ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                            </button>
                        </form>
                        <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('DELETE')
                            <button type="button"
                                    class="btn btn-outline-danger btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="Delete Customer"
                                    data-confirm="Delete {{ addslashes(party_name($customer)) }}? This permanently removes the customer and all their data. Cannot be undone."
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            {{-- Loan accounts with repayment performance --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-2"><i class="bi bi-cash-stack me-1"></i> Loans</h6>
                    @if($loans->isNotEmpty())
                    <div class="summary-grid summary-grid--sm mb-3">
                        <x-summary-tile
                            :value="money($loanSummary['total_lent'])"
                            label="Total Lent"
                            tone="blue"
                            icon="bi-cash-stack"
                            hint="Principal (or loan amount)" />
                        <x-summary-tile
                            :value="money($loanSummary['total_collected'])"
                            label="Collected"
                            tone="success"
                            icon="bi-cash-coin"
                            hint="Payments received" />
                        <x-summary-tile
                            :value="money($loanSummary['total_outstanding'])"
                            label="Outstanding"
                            :tone="$loanSummary['total_outstanding'] > 0.009 ? 'danger' : 'muted'"
                            icon="bi-wallet2"
                            hint="Still to collect" />
                        <x-summary-tile
                            :value="money(abs($loanSummary['profit']))"
                            label="{{ $loanSummary['profit'] >= 0 ? 'Profit' : 'Loss' }}"
                            :tone="$loanSummary['profit'] >= 0 ? 'success' : 'danger'"
                            icon="{{ $loanSummary['profit'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' }}"
                            hint="Collected − principal" />
                    </div>
                    @endif
                    <div class="table-responsive table-sticky">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Loan #</th>
                                    <th>Start</th>
                                    <th class="text-end">Loan Amount</th>
                                    <th class="text-end">Collected</th>
                                    <th class="text-end">Remaining</th>
                                    <th>Due</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loans as $loan)
                                    @php
                                        $loanColor = $loan->status === 'completed' ? 'success' : ($loan->isOverdue() ? 'danger' : ($loan->status === 'inactive' ? 'muted' : 'blue'));
                                        $pl = $plMap->get($loan->ledger_no);
                                    @endphp
                                    <tr>
                                        <td class="small">
                                            <a href="{{ route('loans.show', $loan) }}" class="fw-semibold text-decoration-none">{{ $loan->ledger_no }}</a>
                                        </td>
                                        <td class="small">{{ optional($loan->start_date)->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end">{{ money($loan->loan_amount) }}</td>
                                        <td class="text-end text-credit">{{ money($loan->collected) }}</td>
                                        <td class="text-end loan-remaining {{ $loan->remaining <= 0.009 ? 'is-zero' : '' }}">{{ money($loan->remaining) }}</td>
                                        <td class="small">{{ optional($loan->due_date)->format('d M Y') ?? '—' }}</td>
                                        <td>
                                            <span class="badge-soft badge-soft--{{ $loanColor }}">{{ $loan->status_label }}</span>
                                            @if($pl)
                                                <div class="mt-1" style="font-size:.68rem;line-height:1.3;white-space:nowrap">
                                                    @if($pl['on_time'])
                                                        <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> On-time</span>
                                                    @else
                                                        <span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle-fill"></i> Delayed</span>
                                                    @endif
                                                    @if($pl['days'] !== null)
                                                        <span class="text-muted" title="Last payment: {{ $pl['last_payment'] }}"> · {{ $pl['days'] }}d</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-end">
                                                <a href="{{ route('loans.show', $loan) }}"
                                                   class="btn btn-outline-primary btn-sm p-0 d-flex align-items-center justify-content-center"
                                                   style="width:1.9rem;height:1.9rem;border-radius:.4rem"
                                                   data-bs-toggle="tooltip" title="Loan Details & Collect">
                                                    <i class="bi bi-eye" style="font-size:.75rem"></i>
                                                </a>
                                                <a href="{{ route('loans.edit', $loan) }}"
                                                   class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                                                   style="width:1.9rem;height:1.9rem;border-radius:.4rem"
                                                   data-bs-toggle="tooltip" title="Edit Loan">
                                                    <i class="bi bi-pencil" style="font-size:.75rem"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-3">No loans yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($rating['rated'] && $rating['avg_repayment_days'] !== null)
                        <div class="text-muted mt-2 mb-0" style="font-size:.72rem">
                            <i class="bi bi-bar-chart-line me-1"></i>
                            Avg repayment: <strong class="{{ $rating['avg_repayment_days'] > $refDays ? 'text-danger' : 'text-success' }}">{{ $rating['avg_repayment_days'] }}d</strong>
                            &nbsp;·&nbsp; On-time: <strong>{{ $rating['on_time_pct'] }}%</strong>
                            &nbsp;·&nbsp; <span title="Days = loan start → last payment transaction date"><i class="bi bi-info-circle"></i> days = start → last payment</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    {{-- ── Ledger history header + loan filter tabs ── --}}
                    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                        <h6 class="fw-bold mb-0 me-1">Ledger History</h6>
                        @if($loans->isNotEmpty())
                            <div class="d-flex gap-1 flex-wrap" id="loan-filter-tabs">
                                @foreach($loans as $loan)
                                    <button
                                        class="btn btn-sm loan-tab"
                                        data-loan-id="{{ $loan->id }}"
                                        title="{{ optional($loan->start_date)->format('d M Y') }}{{ $loan->due_date ? ' – '.optional($loan->due_date)->format('d M Y') : '' }}"
                                        style="font-size:.72rem;padding:.2rem .6rem;line-height:1.4"
                                    >{{ $loan->ledger_no }}</button>
                                @endforeach
                                <button
                                    class="btn btn-sm loan-tab"
                                    data-loan-id="all"
                                    style="font-size:.72rem;padding:.2rem .6rem;line-height:1.4"
                                >All History</button>
                            </div>
                        @endif
                    </div>

                    @if(($appSetting->mobile_layout ?? 'app') === 'app')
                        {{-- Mobile App Card Layout --}}
                        <div class="d-lg-none">
                            <div class="customer-card-list rounded-2 overflow-hidden border" id="card-list-mobile">
                                @forelse($transactions as $txn)
                                    <div class="d-flex align-items-start gap-3 px-3 py-3 border-bottom customer-card-item bg-white txn-row"
                                         data-loan-id="{{ $txn->ledger_id }}">
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span>
                                                <span class="small text-muted">{{ $txn->transaction_no }}</span>
                                                <div class="ms-auto d-flex gap-1 flex-shrink-0">
                                                    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => route('customers.show', $customer)]) }}"
                                                       class="btn btn-outline-secondary btn-sm py-0 px-2" title="Edit">
                                                        <i class="bi bi-pencil" style="font-size:.75rem"></i>
                                                    </a>
                                                    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                        <button class="btn btn-outline-warning btn-sm py-0 px-2" title="Mark inactive">
                                                            <i class="bi bi-pause-circle" style="font-size:.75rem"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Cannot be undone.')">
                                                        @csrf @method('DELETE')
                                                        <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                        <button class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete">
                                                            <i class="bi bi-trash3" style="font-size:.75rem"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                            <div class="small text-muted">{{ $txn->transaction_date->format('d M Y') }} · {{ ($txn->collected_at ?? $txn->created_at)->format('h:i A') }} · <span class="text-uppercase">{{ $txn->payment_method }}</span></div>
                                            @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                                <div class="mt-1"><x-punctuality-badge :punctuality="$txn->punctuality" /></div>
                                            @endif
                                            @if($txn->note)
                                                <div class="small text-truncate mt-1">{{ $txn->note }}</div>
                                            @endif
                                        </div>
                                        <div class="fw-semibold text-nowrap">{{ money($txn->amount) }}</div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-4 bg-white">No transactions yet.</div>
                                @endforelse
                            </div>
                            <div class="text-center mt-2" id="show-more-mobile-wrap" style="display:none">
                                <button class="btn btn-sm btn-outline-secondary" id="show-more-mobile-btn">
                                    <i class="bi bi-chevron-down me-1" id="mobile-chevron"></i><span id="mobile-btn-label">Show More</span>&nbsp;<span id="mobile-hidden-count" class="text-muted fw-normal"></span>
                                </button>
                            </div>
                        </div>

                        {{-- Desktop Table --}}
                        <div class="d-none d-lg-block">
                            <div class="table-responsive table-sticky">
                                <table class="table table-hover align-middle mb-0" data-sortable>
                                    <thead class="table-light">
                                        <tr>
                                            <th data-col="0">Date <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="1">Txn No <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="2">Type <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="3">Note <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="4" class="text-end">Amount <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="5">Entered <span class="sort-icon text-muted small"></span></th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="txn-table-body">
                                        @forelse($transactions as $txn)
                                            <tr class="txn-row" data-loan-id="{{ $txn->ledger_id }}">
                                                <td class="small" data-sort-val="{{ $txn->transaction_date->format('Y-m-d') }}">{{ $txn->transaction_date->format('d M Y') }}</td>
                                                <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span>
                                                    @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                                        <div class="mt-1"><x-punctuality-badge :punctuality="$txn->punctuality" /></div>
                                                    @endif
                                                </td>
                                                <td class="small">{{ $txn->note ?? '—' }}</td>
                                                <td class="text-end fw-semibold" data-sort-val="{{ $txn->amount }}">{{ money($txn->amount) }}</td>
                                                <td class="small text-muted" data-sort-val="{{ ($txn->collected_at ?? $txn->created_at)->timestamp }}">{{ ($txn->collected_at ?? $txn->created_at)->format('h:i A') }}</td>
                                                <td class="text-end">
                                                    <div class="d-flex gap-1 justify-content-end">
                                                        <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => route('customers.show', $customer)]) }}"
                                                           class="btn btn-outline-secondary btn-sm" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline"
                                                              onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                                                            @csrf @method('PATCH')
                                                            <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                            <button class="btn btn-outline-warning btn-sm" title="Mark inactive">
                                                                <i class="bi bi-pause-circle"></i>
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline"
                                                              onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Cannot be undone.')">
                                                            @csrf @method('DELETE')
                                                            <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                            <button class="btn btn-outline-danger btn-sm" title="Delete">
                                                                <i class="bi bi-trash3"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted py-4">No transactions yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-2" id="show-more-table-wrap" style="display:none">
                                <button class="btn btn-sm btn-outline-secondary" id="show-more-table-btn">
                                    <i class="bi bi-chevron-down me-1" id="table-chevron"></i><span id="table-btn-label">Show More</span>&nbsp;<span id="table-hidden-count" class="text-muted fw-normal"></span>
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive table-sticky">
                            <table class="table table-hover align-middle mb-0" data-sortable>
                                <thead class="table-light">
                                    <tr>
                                        <th data-col="0">Date <span class="sort-icon text-muted small"></span></th>
                                        <th data-col="1">Txn No <span class="sort-icon text-muted small"></span></th>
                                        <th data-col="2">Type <span class="sort-icon text-muted small"></span></th>
                                        <th data-col="3">Note <span class="sort-icon text-muted small"></span></th>
                                        <th data-col="4" class="text-end">Amount <span class="sort-icon text-muted small"></span></th>
                                        <th data-col="5">Entered <span class="sort-icon text-muted small"></span></th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="txn-table-body">
                                    @forelse($transactions as $txn)
                                        <tr class="txn-row" data-loan-id="{{ $txn->ledger_id }}">
                                            <td class="small" data-sort-val="{{ $txn->transaction_date->format('Y-m-d') }}">{{ $txn->transaction_date->format('d M Y') }}</td>
                                            <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                            <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                            <td class="small">{{ $txn->note ?? '—' }}</td>
                                            <td class="text-end fw-semibold" data-sort-val="{{ $txn->amount }}">{{ money($txn->amount) }}</td>
                                            <td class="small text-muted" data-sort-val="{{ $txn->created_at->timestamp }}">{{ $txn->created_at->diffForHumans() }}</td>
                                            <td class="text-end">
                                                <div class="d-flex gap-1 justify-content-end">
                                                    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => route('customers.show', $customer)]) }}"
                                                       class="btn btn-outline-secondary btn-sm" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                        <button class="btn btn-outline-warning btn-sm" title="Mark inactive">
                                                            <i class="bi bi-pause-circle"></i>
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline"
                                                          onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Cannot be undone.')">
                                                        @csrf @method('DELETE')
                                                        <input type="hidden" name="redirect_to" value="{{ route('customers.show', $customer) }}">
                                                        <button class="btn btn-outline-danger btn-sm" title="Delete">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted py-4">No transactions yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-2" id="show-more-table-wrap" style="display:none">
                            <button class="btn btn-sm btn-outline-secondary" id="show-more-table-btn">
                                <i class="bi bi-chevron-down me-1" id="table-chevron"></i><span id="table-btn-label">Show More</span>&nbsp;<span id="table-hidden-count" class="text-muted fw-normal"></span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <script>
            (function () {
                const LIMIT = 15;
                const defaultLoanId = '{{ $defaultLoanId }}';
                let activeTab = defaultLoanId;
                let tableExpanded = false;
                let mobileExpanded = false;

                function applyToList(tbodyId, cardListId, loanId, tblExp, mobExp) {
                    applyFilter(tbodyId,   loanId, tblExp, 'show-more-table-wrap',  'table-hidden-count',  'table-btn-label',  'table-chevron');
                    applyFilter(cardListId, loanId, mobExp, 'show-more-mobile-wrap', 'mobile-hidden-count', 'mobile-btn-label', 'mobile-chevron');
                }

                function applyFilter(containerId, loanId, expanded, wrapId, countId, labelId, chevronId) {
                    const container = document.getElementById(containerId);
                    if (!container) return;
                    const rows = container.querySelectorAll('.txn-row');
                    let visible = 0, hidden = 0;
                    rows.forEach(function (row) {
                        const match = loanId === 'all' || row.dataset.loanId === loanId;
                        if (match) {
                            if (expanded || visible < LIMIT) {
                                row.style.display = '';
                                visible++;
                            } else {
                                row.style.display = 'none';
                                hidden++;
                            }
                        } else {
                            row.style.display = 'none';
                        }
                    });
                    const wrap = document.getElementById(wrapId);
                    if (!wrap) return;
                    if (hidden > 0 || expanded) {
                        wrap.style.display = '';
                        const lbl = document.getElementById(labelId);
                        const cnt = document.getElementById(countId);
                        const chv = document.getElementById(chevronId);
                        if (expanded) {
                            if (lbl) lbl.textContent = 'Show Less';
                            if (cnt) cnt.textContent = '';
                            if (chv) { chv.classList.remove('bi-chevron-down'); chv.classList.add('bi-chevron-up'); }
                        } else {
                            if (lbl) lbl.textContent = 'Show More';
                            if (cnt) cnt.textContent = '(' + hidden + ' more)';
                            if (chv) { chv.classList.remove('bi-chevron-up'); chv.classList.add('bi-chevron-down'); }
                        }
                    } else {
                        wrap.style.display = 'none';
                    }
                }

                function setActiveTabs(loanId) {
                    document.querySelectorAll('.loan-tab').forEach(function (btn) {
                        const active = btn.dataset.loanId === loanId;
                        btn.classList.toggle('btn-primary',          active);
                        btn.classList.toggle('btn-outline-secondary', !active);
                    });
                }

                function go(loanId, tblExp, mobExp) {
                    activeTab = loanId;
                    tableExpanded = tblExp;
                    mobileExpanded = mobExp;
                    applyToList('txn-table-body', 'card-list-mobile', loanId, tblExp, mobExp);
                    setActiveTabs(loanId);
                }

                // Tab clicks
                var tabs = document.getElementById('loan-filter-tabs');
                if (tabs) {
                    tabs.addEventListener('click', function (e) {
                        var btn = e.target.closest('.loan-tab');
                        if (btn) go(btn.dataset.loanId, false, false);
                    });
                }

                // Show more/less — table
                var tblBtn = document.getElementById('show-more-table-btn');
                if (tblBtn) {
                    tblBtn.addEventListener('click', function () {
                        go(activeTab, !tableExpanded, mobileExpanded);
                    });
                }

                // Show more/less — mobile
                var mobBtn = document.getElementById('show-more-mobile-btn');
                if (mobBtn) {
                    mobBtn.addEventListener('click', function () {
                        go(activeTab, tableExpanded, !mobileExpanded);
                    });
                }

                // Initialise on load
                go(defaultLoanId, false, false);
            })();
            </script>
        </div>
    </div>
@endsection
