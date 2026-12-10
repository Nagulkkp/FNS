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
    $pgTxns = collect($transactions->items());
    $pgCashCount = $pgTxns->where('payment_method', 'cash')->count();
    $pgUpiCount  = $pgTxns->where('payment_method', 'upi')->count();
    $txnTodayStr = now()->toDateString();
@endphp

{{-- ── Single-Row Compact Search & Collapsible Alpine Filter Bar ───────── --}}
<form method="GET" action="{{ route('transactions.index') }}" id="txnFilterForm"
      x-data="{ open: false, isMobile: window.innerWidth < 768 }"
      @resize.window="isMobile = window.innerWidth < 768"
      @keydown.escape.window="open = false"
      class="khata-filter-area mb-3 compact-filter-popover">

    <div class="d-flex align-items-center gap-2 flex-nowrap flex-lg-wrap">
        <div class="input-group input-group-sm flex-grow-1" style="min-width:0;max-width:420px">
            <span class="input-group-text bg-white border-end-0" style="border-radius:.5rem 0 0 .5rem">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control border-start-0 ps-0"
                   style="border-radius:0 .5rem .5rem 0;height:40px"
                   placeholder="Search party name…">
        </div>

        {{-- Primary filter inline on desktop --}}
        <select name="type" x-bind:disabled="isMobile" class="form-select form-select-sm d-none d-md-block flex-shrink-0" style="width:140px;height:40px" onchange="this.form.requestSubmit()">
            <option value="">All Types</option>
            <option value="credit"  @selected(request('type')==='credit')>Credit (Given)</option>
            <option value="debit"   @selected(request('type')==='debit')>Debit (Adj.)</option>
            <option value="payment" @selected(request('type')==='payment')>Payment (Got)</option>
        </select>

        <button type="submit" class="btn btn-brand btn-sm flex-shrink-0" style="height:40px" title="Search">
            <i class="bi bi-search"></i>
        </button>

        <button type="button"
                @click="open = !open"
                class="btn btn-soft btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1"
                style="height:40px">
            <i class="bi bi-sliders"></i>
            <span class="d-none d-sm-inline">Filters</span>
            @if($activeSecondaryCount > 0)
                <span class="badge rounded-pill bg-success d-none d-md-inline-block">{{ $activeSecondaryCount }}</span>
            @endif
            @if($mobileFilterCount > 0)
                <span class="badge rounded-pill bg-success d-md-none">{{ $mobileFilterCount }}</span>
            @endif
        </button>

        @if(request()->hasAny(['search','area_id','type','method','from','to','show_inactive']))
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
                {{ $transactions->total() }} total · Cash {{ $pgCashCount }} · UPI {{ $pgUpiCount }}
            </span>
        </div>
    </div>

    {{-- Mobile Backdrop for Filter Bottom Sheet --}}
    <div class="compact-filter-backdrop d-md-none" x-show="open" x-cloak @click="open = false"></div>

    {{-- Collapsible Secondary Filters (Desktop Popover / Mobile Bottom Sheet) --}}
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
                <select name="area_id" class="form-select form-select-sm">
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
                <select name="method" class="form-select form-select-sm">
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
                <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-6">
                <label class="form-label small text-muted mb-1">To Date</label>
                <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-12">
                <label class="form-check d-flex align-items-center gap-2 mt-1 mb-0">
                    <input type="checkbox" class="form-check-input mt-0" name="show_inactive" value="1"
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
                $dayCredit  = (float)$dayTxns->where('transaction_type', 'credit')->sum('amount');
                $dayPayment = (float)$dayTxns->where('transaction_type', 'payment')->sum('amount');
                $dayDebit   = (float)$dayTxns->where('transaction_type', 'debit')->sum('amount');
                $dayNet     = $dayCredit - $dayPayment - $dayDebit;
            @endphp
            <div class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom" style="background:#f8fafc">
                <span class="small fw-bold text-dark">
                    {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                    <span class="ms-1 fw-semibold {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:.8em">
                        {{ $dayNet >= 0 ? '▲ '.money($dayNet).' pending' : '▼ '.money(abs($dayNet)).' surplus' }}
                    </span>
                </span>
                <div class="d-flex gap-2" style="font-size:.75em">
                    @if($dayCredit > 0)<span class="text-danger">↑ {{ money($dayCredit) }}</span>@endif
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
                    $timeStr    = ($txn->collected_at ?? $txn->created_at)->format('h:i A');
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
                                        <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem">{{ $area->code }}</span>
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

                    {{-- Bottom Row: Date/Time/Txn + Loan Bal on left; Compact 3-button group on right --}}
                    <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                        <div class="min-w-0" style="font-size:.73rem;color:#6b7280">
                            <div class="text-truncate tabular-nums">
                                <span class="badge-soft badge-soft--muted text-uppercase me-1" style="font-size:.58rem;padding:.08rem .32rem">{{ strtoupper($txn->payment_method ?? 'cash') }}</span>
                                {{ $txn->transaction_date->format('d M Y') }} &bull; {{ $timeStr }} &bull; {{ $txn->transaction_no }}
                            </div>
                            @if($txn->note)
                                <div class="text-truncate text-muted" style="font-size:.7rem">{{ $txn->note }}</div>
                            @endif
                            @if($txn->ledger->is_loan)
                                @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
                                <span class="badge rounded-pill mt-1 tabular-nums {{ $entryLoanBal <= 0.009 ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}" style="font-size:.66rem">
                                    Loan bal: {{ money($entryLoanBal) }}
                                </span>
                            @endif
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <a href="{{ route('transactions.edit', $txn) }}" class="btn-pill btn-pill--icon btn-pill--blue" title="Edit">
                                <x-lucide name="pencil" size="16" />
                            </a>
                            @if($waText)
                                <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="external noopener" data-no-pjax
                                   class="btn-pill btn-pill--icon btn-pill--green" title="WhatsApp Receipt">
                                    <x-lucide name="message-circle" size="16" />
                                </a>
                            @endif
                            <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                  onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
                                @csrf @method('DELETE')
                                <button class="btn-pill btn-pill--icon btn-pill--red" title="Delete">
                                    <x-lucide name="trash-2" size="16" />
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
                <col style="width:23%">
                <col style="width:9%">
                <col style="width:12%">
                <col style="width:14%">
                <col style="width:11%">
                <col style="width:9%">
                <col style="width:10%">
                <col style="width:12%">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>Party</th>
                    <th>Area</th>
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
                    <tr><td colspan="8" class="p-0 border-0">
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
