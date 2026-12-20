@extends('layouts.app')
@section('title', 'Transactions')

@section('content')

<x-page-header title="Transactions" subtitle="All credit, debit and payment entries" icon="bi-receipt" class="mb-2">
    <a href="{{ route('transactions.create') }}" class="btn btn-brand btn-sm">
        <i class="bi bi-plus-lg me-1"></i> New Entry
    </a>
</x-page-header>

@php
    $activeSecondaryCount = collect([
        request('area_id'),
        request('method'),
        request('from'),
        request('to'),
        request()->boolean('show_inactive') ? '1' : null,
    ])->filter(fn ($v) => $v !== null && $v !== '')->count();
    $mobileFilterCount = $activeSecondaryCount + (request()->filled('type') ? 1 : 0);
    $hasActiveFilters = request()->hasAny(['search','area_id','type','method','from','to','show_inactive'])
        && collect(request()->only(['search','area_id','type','method','from','to','show_inactive']))->filter(fn ($v) => $v !== null && $v !== '' && $v !== false)->isNotEmpty();
    $txnTodayStr = now()->toDateString();
    $selectedAreaObj = request()->filled('area_id') ? $areas->firstWhere('id', (int) request('area_id')) : null;
    $typeLabels = ['credit' => 'Given (Credit)', 'debit' => 'Debit (Adj.)', 'payment' => 'Collected (Payment)'];
@endphp

{{-- ── Header-level Totals (reflect full filtered result set) ───────── --}}
<div class="summary-grid summary-grid--sm mb-3">
    <x-summary-tile
        :value="money($summary['customer_given'] ?? $summary['total_given'])"
        label="Customer Given"
        tone="danger"
        icon="bi-arrow-up-circle"
        :hint="'Total Given ' . money($summary['total_given'])" />
    <x-summary-tile
        :value="money($summary['supplier_given'] ?? 0)"
        label="Supplier Return"
        tone="violet"
        icon="bi-arrow-return-left"
        hint="Returned to suppliers" />
    <x-summary-tile
        :value="money($summary['total_collected'])"
        label="Total Collected"
        tone="success"
        icon="bi-arrow-down-circle"
        :hint="$hasActiveFilters ? 'Filtered incoming' : 'Payments & adj.'" />
    <x-summary-tile
        :value="money(abs($summary['customer_net'] ?? $summary['net']))"
        :label="($summary['customer_net'] ?? $summary['net']) >= 0 ? 'Net Pending (Cust)' : 'Net Surplus (Cust)'"
        :tone="($summary['customer_net'] ?? $summary['net']) >= 0 ? 'warning' : 'brand'"
        icon="bi-calculator"
        :hint="'Cust Given − Collected'" />
    <x-summary-tile
        :value="$summary['total_count']"
        label="Matching Entries"
        tone="blue"
        icon="bi-receipt"
        :hint="'Cash ' . $summary['cash_count'] . ' · UPI ' . $summary['upi_count']" />
</div>

{{-- ── Single-Row Compact Search & Header Filters ───────────────────── --}}
<form method="GET" action="{{ route('transactions.index') }}" id="txnFilterForm"
      x-data="{ open: false, isMobile: window.innerWidth < 768 }"
      @resize.window="isMobile = window.innerWidth < 768"
      @keydown.escape.window="open = false"
      class="khata-filter-area mb-3 compact-filter-popover">

    <div class="d-flex align-items-center gap-2 flex-nowrap flex-lg-wrap">
        <div class="input-group input-group-sm flex-grow-1" style="min-width:0;max-width:380px">
            <span class="input-group-text bg-white border-end-0" style="border-radius:.5rem 0 0 .5rem">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control border-start-0 ps-0"
                   style="border-radius:0 .5rem .5rem 0;height:40px"
                   placeholder="Search party name or txn no…">
        </div>

        <button type="submit" class="btn btn-brand btn-sm flex-shrink-0" style="height:40px" title="Search">
            <i class="bi bi-search"></i>
        </button>

        <button type="button"
                @click="open = !open"
                class="btn btn-soft btn-sm flex-shrink-0 d-inline-flex d-md-none align-items-center gap-1"
                style="height:40px">
            <i class="bi bi-sliders"></i>
            <span>Filters</span>
            @if($mobileFilterCount > 0)
                <span class="badge rounded-pill bg-success">{{ $mobileFilterCount }}</span>
            @endif
        </button>

        @if($hasActiveFilters)
            <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm flex-shrink-0" style="height:40px" title="Clear filters">
                <i class="bi bi-x-lg"></i>
            </a>
        @endif

        {{-- Desktop Quick Preset Chips & Summary Pill --}}
        <div class="d-none d-xl-flex align-items-center gap-2 ms-auto flex-wrap">
            <div class="preset-pills">
                <a href="{{ route('transactions.index', ['from' => $txnTodayStr, 'to' => $txnTodayStr]) }}"
                   class="preset-pill {{ request('from') === $txnTodayStr && request('to') === $txnTodayStr ? 'is-active' : '' }}">Today</a>
                <a href="{{ route('transactions.index', ['type' => 'payment']) }}"
                   class="preset-pill {{ request('type') === 'payment' && !request('method') ? 'is-active' : '' }}">Collected</a>
                <a href="{{ route('transactions.index', ['type' => 'credit']) }}"
                   class="preset-pill {{ request('type') === 'credit' ? 'is-active' : '' }}">Given</a>
                <a href="{{ route('transactions.index', ['method' => 'upi']) }}"
                   class="preset-pill {{ request('method') === 'upi' ? 'is-active' : '' }}">UPI</a>
            </div>
            <span class="period-summary-pill tabular-nums">
                {{ $summary['total_count'] }} total · Cash {{ $summary['cash_count'] }} · UPI {{ $summary['upi_count'] }}
            </span>
        </div>
    </div>

    {{-- Desktop Header Filter Row (always visible so filter values stay in header) --}}
    <div class="khata-filter-inline mt-2 d-none d-md-flex">
        <select name="type" x-bind:disabled="isMobile" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Types</option>
            <option value="credit"  @selected(request('type')==='credit')>Credit (Given)</option>
            <option value="debit"   @selected(request('type')==='debit')>Debit (Adj.)</option>
            <option value="payment" @selected(request('type')==='payment')>Payment (Got)</option>
        </select>

        <select name="area_id" x-bind:disabled="isMobile" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Areas</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>
                    {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                </option>
            @endforeach
        </select>

        <select name="method" x-bind:disabled="isMobile" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Methods</option>
            <option value="cash"   @selected(request('method')==='cash')>Cash</option>
            <option value="upi"    @selected(request('method')==='upi')>UPI</option>
            <option value="bank"   @selected(request('method')==='bank')>Bank</option>
            <option value="card"   @selected(request('method')==='card')>Card</option>
            <option value="cheque" @selected(request('method')==='cheque')>Cheque</option>
        </select>

        <input type="date" name="from" value="{{ request('from') }}" x-bind:disabled="isMobile"
               class="form-control" style="max-width:140px" title="From Date" onchange="this.form.requestSubmit()">
        <input type="date" name="to" value="{{ request('to') }}" x-bind:disabled="isMobile"
               class="form-control" style="max-width:140px" title="To Date" onchange="this.form.requestSubmit()">

        <select name="sort" x-bind:disabled="isMobile" class="form-select" onchange="this.form.requestSubmit()" title="Order By">
            <option value="recent"      @selected(($sort ?? 'recent') === 'recent')>Recent First</option>
            <option value="oldest"      @selected(($sort ?? 'recent') === 'oldest')>Oldest First</option>
            <option value="amount_desc" @selected(($sort ?? 'recent') === 'amount_desc')>Amount: High → Low</option>
            <option value="amount_asc"  @selected(($sort ?? 'recent') === 'amount_asc')>Amount: Low → High</option>
        </select>

        <label class="form-check d-flex align-items-center gap-1 mb-0 ms-1" style="white-space:nowrap">
            <input type="checkbox" class="form-check-input mt-0" name="show_inactive" value="1"
                   x-bind:disabled="isMobile" @checked(request()->boolean('show_inactive'))
                   onchange="this.form.requestSubmit()">
            <span class="small text-muted">Inactive only</span>
        </label>
    </div>

    {{-- Active Filter Value Chips (visible on both desktop & mobile when filtered) --}}
    @if($hasActiveFilters)
        <div class="d-flex flex-wrap align-items-center gap-1 mt-2 pt-2 border-top border-light">
            <span class="small text-muted me-1">Active filters:</span>
            @if(request()->filled('search'))
                <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    Search: "{{ request('search') }}" <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if(request()->filled('type'))
                <a href="{{ request()->fullUrlWithQuery(['type' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    Type: {{ $typeLabels[request('type')] ?? ucfirst(request('type')) }} <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if($selectedAreaObj)
                <a href="{{ request()->fullUrlWithQuery(['area_id' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    Area: {{ $selectedAreaObj->code }}{{ $selectedAreaObj->name ? ' — '.$selectedAreaObj->name : '' }} <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if(request()->filled('method'))
                <a href="{{ request()->fullUrlWithQuery(['method' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    Method: {{ strtoupper(request('method')) }} <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if(request()->filled('from'))
                <a href="{{ request()->fullUrlWithQuery(['from' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    From: {{ \Carbon\Carbon::parse(request('from'))->format('d M Y') }} <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if(request()->filled('to'))
                <a href="{{ request()->fullUrlWithQuery(['to' => null]) }}" class="badge-soft badge-soft--brand text-decoration-none">
                    To: {{ \Carbon\Carbon::parse(request('to'))->format('d M Y') }} <i class="bi bi-x ms-1"></i>
                </a>
            @endif
            @if(request()->boolean('show_inactive'))
                <a href="{{ request()->fullUrlWithQuery(['show_inactive' => null]) }}" class="badge-soft badge-soft--warning text-decoration-none">
                    Inactive only <i class="bi bi-x ms-1"></i>
                </a>
            @endif
        </div>
    @endif

    {{-- Mobile Backdrop for Filter Bottom Sheet --}}
    <div class="compact-filter-backdrop d-md-none" x-show="open" x-cloak @click="open = false"></div>

    {{-- Collapsible Mobile Filters (Bottom Sheet) --}}
    <div class="compact-filter-panel" x-show="open" x-cloak @click.outside="open = false">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold small"><i class="bi bi-funnel text-brand me-1"></i> Filter Transactions</span>
            <button type="button" class="btn-close btn-sm" @click="open = false" aria-label="Close"></button>
        </div>

        <div class="row g-2">
            <div class="col-12 d-md-none">
                <label class="form-label small text-muted mb-1">Transaction Type</label>
                <select name="type" class="form-select form-select-sm" x-bind:disabled="!isMobile">
                    <option value="">All Types</option>
                    <option value="credit"  @selected(request('type')==='credit')>Credit (Given)</option>
                    <option value="debit"   @selected(request('type')==='debit')>Debit (Adjustment)</option>
                    <option value="payment" @selected(request('type')==='payment')>Payment (Collected)</option>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small text-muted mb-1">Area</label>
                <select name="area_id" class="form-select form-select-sm" x-bind:disabled="!isMobile">
                    <option value="">All Areas</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>
                            {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small text-muted mb-1">Payment Method</label>
                <select name="method" class="form-select form-select-sm" x-bind:disabled="!isMobile">
                    <option value="">All Methods</option>
                    <option value="cash"   @selected(request('method')==='cash')>Cash</option>
                    <option value="upi"    @selected(request('method')==='upi')>UPI</option>
                    <option value="bank"   @selected(request('method')==='bank')>Bank</option>
                    <option value="card"   @selected(request('method')==='card')>Card</option>
                    <option value="cheque" @selected(request('method')==='cheque')>Cheque</option>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label small text-muted mb-1">From Date</label>
                <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" x-bind:disabled="!isMobile">
            </div>
            <div class="col-6">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" x-bind:disabled="!isMobile">
            </div>
            <div class="col-12">
                <label class="form-label small text-muted mb-1">Order By</label>
                <select name="sort" class="form-select form-select-sm" x-bind:disabled="!isMobile">
                    <option value="recent"      @selected(($sort ?? 'recent') === 'recent')>Recent First</option>
                    <option value="oldest"      @selected(($sort ?? 'recent') === 'oldest')>Oldest First</option>
                    <option value="amount_desc" @selected(($sort ?? 'recent') === 'amount_desc')>Amount: High → Low</option>
                    <option value="amount_asc"  @selected(($sort ?? 'recent') === 'amount_asc')>Amount: Low → High</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-check d-flex align-items-center gap-2 mt-1 mb-0">
                    <input type="checkbox" class="form-check-input mt-0" name="show_inactive" value="1"
                           x-bind:disabled="!isMobile"
                           @checked(request()->boolean('show_inactive'))>
                    <span class="small text-muted">Show inactive entries only</span>
                </label>
            </div>
        </div>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-brand btn-sm flex-grow-1">Apply Filters</button>
            <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm">Reset</a>
        </div>
    </div>
</form>

@if(($incentiveLoans ?? collect())->isNotEmpty())
<div class="card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-gift text-warning"></i>
            <span>Discounts &amp; Referral Bonuses (Non-Loan Cash Out)</span>
            <span class="badge-soft badge-soft--warning">{{ $incentiveLoans->count() }}</span>
        </div>
        <span class="small text-muted">Excluded from customer balances · Included in Cash Out</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Loan #</th>
                    <th>Customer</th>
                    <th class="text-end">Loan</th>
                    <th class="text-end">Principal</th>
                    <th class="text-end text-warning-emphasis">Discount</th>
                    <th class="text-end text-info-emphasis">Referral Bonus</th>
                    <th>Referred By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($incentiveLoans as $il)
                    <tr>
                        <td class="small tabular-nums">{{ optional($il->start_date)->format('d M Y') }}</td>
                        <td class="small"><a href="{{ route('loans.show', $il) }}" class="fw-semibold text-decoration-none">{{ $il->ledger_no }}</a></td>
                        <td class="small">
                            @if($il->customer)
                                <a href="{{ route('customers.show', $il->customer) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($il->customer) }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-end small tabular-nums">{{ money($il->total_amount) }}</td>
                        <td class="text-end small tabular-nums">{{ money($il->effectivePrincipal()) }}</td>
                        <td class="text-end small fw-semibold tabular-nums {{ (float)$il->discount_amount > 0 ? 'text-warning-emphasis' : 'text-muted' }}">
                            {{ (float)$il->discount_amount > 0 ? money($il->discount_amount) : '—' }}
                        </td>
                        <td class="text-end small fw-semibold tabular-nums {{ (float)$il->referral_bonus > 0 ? 'text-info-emphasis' : 'text-muted' }}">
                            {{ (float)$il->referral_bonus > 0 ? money($il->referral_bonus) : '—' }}
                        </td>
                        <td class="small">
                            @if($il->referrerCustomer)
                                <a href="{{ route('customers.show', $il->referrerCustomer) }}" class="fw-semibold text-decoration-none">{{ party_name($il->referrerCustomer) }}</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                            @if($il->incentive_note)
                                <div class="text-muted" style="font-size:.68rem">{{ $il->incentive_note }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@php
    $dailyGroups = collect($transactions->items())
        ->groupBy(fn ($t) => $t->transaction_date->toDateString());
@endphp

{{-- ── Mobile Native Card List (< 768px, unconditional — zero horizontal scroll) ── --}}
<div class="d-md-none khata-list-wrap">
    @if($transactions->isEmpty())
        <x-empty-state
            icon="receipt"
            title="No transactions found"
            subtitle="No entries match your current filters, or nothing has been recorded yet."
            :cta-url="route('transactions.create')"
            cta-label="+ New Entry" />
    @else
        @foreach($dailyGroups as $date => $dayTxns)
            @php
                $dayCustCredit = (float)$dayTxns->filter(fn ($t) => $t->transaction_type === 'credit' && $t->ledger?->ledger_type !== 'supplier')->sum('amount');
                $daySuppCredit = (float)$dayTxns->filter(fn ($t) => $t->transaction_type === 'credit' && $t->ledger?->ledger_type === 'supplier')->sum('amount');
                $dayPayment    = (float)$dayTxns->where('transaction_type', 'payment')->sum('amount');
                $dayDebit      = (float)$dayTxns->where('transaction_type', 'debit')->sum('amount');
                $dayNet        = $dayCustCredit - $dayPayment - $dayDebit;
            @endphp
            <div class="px-3 py-2 d-flex justify-content-between align-items-center flex-wrap gap-1 border-bottom" style="background:#f8fafc">
                <span class="small fw-bold text-dark">
                    {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                    <span class="ms-1 fw-semibold {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:.78em">
                        {{ $dayNet >= 0 ? '▲ '.money($dayNet).' cust pending' : '▼ '.money(abs($dayNet)).' cust surplus' }}
                    </span>
                </span>
                <div class="d-flex gap-2 flex-wrap" style="font-size:.73em">
                    @if($dayCustCredit > 0)<span class="text-danger">Cust ↑ {{ money($dayCustCredit) }}</span>@endif
                    @if($daySuppCredit > 0)<span style="color:#6d28d9">Supp ↩ {{ money($daySuppCredit) }}</span>@endif
                    @if(($dayPayment + $dayDebit) > 0)<span class="text-success">↓ {{ money($dayPayment + $dayDebit) }}</span>@endif
                </div>
            </div>
            @foreach($dayTxns as $txn)
                @php
                    $party      = $txn->ledger->customer ?? $txn->ledger->supplier;
                    $area       = $txn->ledger->customer?->area ?? null;
                    $isGiven    = $txn->transaction_type === 'credit';
                    $avatarBg   = $isGiven ? '#dc2626' : '#16a34a';
                    $entryBal   = $loanBalanceMap[$txn->id] ?? null;
                    $cust       = $txn->ledger->customer;
                    $rawPhone   = $cust?->phone ? preg_replace('/\D+/', '', $cust->phone) : '';
                    $hasPhone   = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
                    $waPhone    = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
                    $timeStr    = ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))?->format('h:i A') ?? '';
                    $waText     = $hasPhone ? rawurlencode(
                        "Hello {$cust->name}, " . ($isGiven ? "entry" : "payment receipt") . ": " . money($txn->amount)
                        . " on " . $txn->transaction_date->format('d M Y') . ", {$timeStr} (Ref: {$txn->transaction_no})."
                        . " Balance: " . money($cust->current_balance) . ". — " . app_setting('company_name', 'FNS')
                    ) : null;
                @endphp
                <div class="px-3 py-2 border-bottom bg-white @unless($txn->is_active) bg-warning-subtle @endunless">
                    {{-- Top Row: Avatar + Name + Area on left; Amount + Punctuality on right --}}
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    @if($area)
                                        <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem" title="{{ $area->name ? $area->code . ' — ' . $area->name : $area->code }}">{{ $area->code }}</span>
                                    @endif
                                    @if($txn->ledger->customer_id)
                                        <a href="{{ route('customers.show', $txn->ledger->customer_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.9rem">{{ party_name($party) }}</a>
                                    @elseif($txn->ledger->supplier_id)
                                        <a href="{{ route('suppliers.show', $txn->ledger->supplier_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.9rem">{{ party_name($party) }}</a>
                                    @else
                                        <span class="fw-semibold text-dark text-truncate" style="font-size:.9rem">{{ party_name($party) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-bold" style="font-size:.92rem;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                {{ money($txn->amount) }}
                            </div>
                            @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                <x-punctuality-badge :punctuality="$txn->punctuality" />
                            @else
                                <span style="font-size:.65rem;text-transform:uppercase;color:{{ $isGiven ? '#dc2626' : '#d97706' }}">
                                    {{ $isGiven ? 'Given' : ucfirst($txn->transaction_type) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Bottom Row: Date/Time/Txn + Badges on left; Compact action icons on right --}}
                    <div class="mob-card-footer">
                        <div class="min-w-0 flex-grow-1" style="font-size:.71rem;color:#6b7280">
                            <div class="text-truncate tabular-nums">
                                <span class="badge-soft badge-soft--muted text-uppercase me-1" style="font-size:.56rem;padding:.06rem .3rem">{{ strtoupper($txn->payment_method ?? 'cash') }}</span>
                                {{ $txn->transaction_date->format('d M Y') }} · {{ $timeStr }} · {{ $txn->transaction_no }}
                            </div>
                            @if($txn->note)
                                <div class="text-truncate text-muted" style="font-size:.69rem">{{ $txn->note }}</div>
                            @endif
                            <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                                <x-location-cell :txn="$txn" mode="collection" compact />
                                @if($txn->ledger?->is_loan)
                                    @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
                                    <span class="badge rounded-pill tabular-nums {{ $entryLoanBal <= 0.009 ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}" style="font-size:.6rem;padding:.15rem .42rem">
                                        Bal: {{ money($entryLoanBal) }}
                                    </span>
                                @endif
                                @if($isGiven && $txn->ledger?->is_loan && ((float)($txn->ledger->principal_amount ?? 0) > 0 || (float)($txn->ledger->discount_amount ?? 0) > 0 || (float)($txn->ledger->referral_bonus ?? 0) > 0))
                                    @if((float)($txn->ledger->principal_amount ?? 0) > 0)
                                        <span class="badge-soft badge-soft--muted" style="font-size:.58rem">Prin {{ money($txn->ledger->principal_amount) }}</span>
                                    @endif
                                    @if((float)($txn->ledger->discount_amount ?? 0) > 0)
                                        <span class="badge-soft badge-soft--warning" style="font-size:.58rem">Disc {{ money($txn->ledger->discount_amount) }}</span>
                                    @endif
                                    @if((float)($txn->ledger->referral_bonus ?? 0) > 0)
                                        <span class="badge-soft badge-soft--blue" style="font-size:.58rem">Ref {{ money($txn->ledger->referral_bonus) }}@if($txn->ledger->referrerCustomer) → {{ party_name($txn->ledger->referrerCustomer) }}@endif</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="mob-card-actions">
                            <a href="{{ route('transactions.edit', $txn) }}" class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--blue" title="Edit">
                                <x-lucide name="pencil" size="13" />
                            </a>
                            @if($waText)
                                <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="external noopener" data-no-pjax
                                   class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--green" title="WhatsApp Receipt">
                                    <x-lucide name="message-circle" size="13" />
                                </a>
                            @endif
                            <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                  onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
                                @csrf @method('DELETE')
                                <button class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--red" title="Delete">
                                    <x-lucide name="trash-2" size="13" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        @endforeach
    @endif
</div>

{{-- ── Desktop Table (>= 768px — Viewport Scroll, Sticky Header, Zero Clipping) ── --}}
<div class="d-none d-md-block card">
    <div class="table-responsive table-sticky table-sticky-page">
        <table class="table table-hover align-middle mb-0 desktop-fixed-table">
            <colgroup>
                <col style="width:20%">
                <col style="width:8%">
                <col style="width:11%">
                <col style="width:12%">
                <col style="width:11%">
                <col style="width:9%">
                <col style="width:9%">
                <col style="width:9%">
                <col style="width:11%">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>Party</th>
                    <th>Area</th>
                    <th>Location</th>
                    <th>Mode &amp; Time</th>
                    <th>Ref &amp; Notes</th>
                    <th class="text-center">Signals</th>
                    <th class="text-end text-danger">Given</th>
                    <th class="text-end text-success pe-3">Collected</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @if($transactions->isEmpty())
                    <tr><td colspan="9" class="p-0 border-0">
                        <x-empty-state
                            icon="receipt"
                            title="No transactions found"
                            subtitle="Try adjusting filters or record a new transaction."
                            :cta-url="route('transactions.create')"
                            cta-label="+ New Entry" />
                    </td></tr>
                @else
                    @foreach($dailyGroups as $date => $dayTxns)
                        @include('transactions._day-header', ['date' => $date, 'dayTxns' => $dayTxns])
                        @foreach($dayTxns as $txn)
                            @include('transactions._row', ['txn' => $txn])
                        @endforeach
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>
</div>

<x-pagination :paginator="$transactions" label="transactions" />

@endsection
