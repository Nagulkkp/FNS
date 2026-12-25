@extends('layouts.app')
@section('title', 'Reports')

@section('content')

<x-page-header title="Reports" subtitle="Period-wise transaction summary and exports" icon="bi-file-bar-graph">
    <a href="{{ route('reports.today-collections') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-geo-alt me-1"></i> Today's Route &amp; Map
    </a>
</x-page-header>

{{-- ── Single-Row Compact Filter Bar + Collapsible Alpine Popover/Sheet ──── --}}
@php
    $repFilterCount = collect([
        request('area_id'),
        request('customer_id'),
        in_array(request('incentive_type'), ['discount', 'referral', 'any'], true) ? request('incentive_type') : null,
        $report['period'] === 'custom' ? 'custom' : null,
    ])->filter()->count();

    $repIncentiveType = $report['incentive_type'] ?? 'all';
    $repIncentiveLoans = $report['incentive_loans'] ?? collect();

    $repTxns          = $report['transactions'] ?? collect();
    $repTotalCount    = $repTxns->count();
    $repCredits       = $repTxns->where('transaction_type', 'credit');
    $repDebits        = $repTxns->where('transaction_type', 'debit');
    $repPayments      = $repTxns->where('transaction_type', 'payment');
    $repPayAndDebits  = $repTxns->whereIn('transaction_type', ['payment', 'debit']);

    $repCashTotal     = (float) $repPayAndDebits->where('payment_method', 'cash')->sum('amount');
    $repUpiTotal      = (float) $repPayAndDebits->where('payment_method', 'upi')->sum('amount');
    $repOtherPayTotal = (float) $repPayAndDebits->whereNotIn('payment_method', ['cash', 'upi'])->sum('amount');

    $repCashCount     = $repPayAndDebits->where('payment_method', 'cash')->count();
    $repUpiCount      = $repPayAndDebits->where('payment_method', 'upi')->count();
    $repCreditCount   = $repCredits->count();
    $repDebitCount    = $repDebits->count();
    $repCollectCount  = $repPayments->count();

    $repAvgCredit     = $repCreditCount > 0 ? ((float) $report['credit_total'] / $repCreditCount) : 0;
    $repCollectRatio  = (float) $report['credit_total'] > 0
        ? min(100, round(((float) $report['collection_total'] / (float) $report['credit_total']) * 100))
        : ((float) $report['collection_total'] > 0 ? 100 : 0);

    $repFlowDenom     = max(0.01, $repCashTotal + $repUpiTotal + $repOtherPayTotal + (float) $report['credit_total']);
    $repCashPct       = round(($repCashTotal / $repFlowDenom) * 100, 1);
    $repUpiPct        = round(($repUpiTotal / $repFlowDenom) * 100, 1);
    $repOtherPct      = round(($repOtherPayTotal / $repFlowDenom) * 100, 1);
    $repCreditPct     = max(0, round(100 - $repCashPct - $repUpiPct - $repOtherPct, 1));

    $repTopAreas = $repPayments
        ->groupBy(fn ($t) => $t->ledger?->customer?->area?->code ?? 'Unassigned')
        ->map(fn ($grp, $code) => ['label' => $code, 'amount' => (float) $grp->sum('amount'), 'count' => $grp->count()])
        ->sortByDesc('amount')
        ->take(3)
        ->values();

    $repTopParties = $repPayments
        ->groupBy(fn ($t) => $t->ledger?->customer_id ?? ('s_' . ($t->ledger?->supplier_id ?? '0')))
        ->map(function ($grp) {
            $first = $grp->first();
            $p = $first?->ledger?->customer ?? $first?->ledger?->supplier;
            return ['name' => party_name($p), 'amount' => (float) $grp->sum('amount'), 'count' => $grp->count()];
        })
        ->sortByDesc('amount')
        ->take(3)
        ->values();

    $lastMoStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
    $lastMoEnd   = now()->subMonthNoOverflow()->endOfMonth()->toDateString();
    $isLastMonth = $report['period'] === 'custom' && ($report['from'] ?? '') === $lastMoStart && ($report['to'] ?? '') === $lastMoEnd;
    $repAreaQ    = request('area_id') ? ['area_id' => request('area_id')] : [];
@endphp
@push('styles')
<style>
    .rep-filter-actions { width: 100%; }
    @media (min-width: 768px) { .rep-filter-actions { width: auto; } }
</style>
@endpush
<form method="GET" action="{{ route('reports.index') }}" id="reportFilterForm"
      x-data="{ open: false, period: @js($report['period']) }"
      @keydown.escape.window="open = false"
      class="khata-filter-area mb-3 compact-filter-popover">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <select name="period" x-model="period" class="form-select form-select-sm flex-grow-1 flex-md-grow-0" style="min-width:118px;max-width:155px;height:40px"
                @change="if (period !== 'custom') $el.form.requestSubmit(); else open = true;">
            @foreach(['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly','custom'=>'Custom Range'] as $val=>$label)
                <option value="{{ $val }}" @selected($report['period']===$val)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="sort_dir" class="form-select form-select-sm flex-grow-1 flex-md-grow-0" style="min-width:118px;max-width:155px;height:40px"
                title="Order By" onchange="this.form.requestSubmit()">
            <option value="desc" @selected(($report['sort_dir'] ?? 'desc') === 'desc')>Recent First</option>
            <option value="asc"  @selected(($report['sort_dir'] ?? 'desc') === 'asc')>Oldest First</option>
        </select>

        <div class="d-flex align-items-center gap-1 gap-md-2 rep-filter-actions flex-wrap flex-md-nowrap">
            <button type="button" @click="open = !open"
                    class="btn btn-soft btn-sm d-inline-flex align-items-center justify-content-center gap-1 flex-shrink-0 px-2 px-md-3" style="height:40px">
                <i class="bi bi-sliders"></i>
                <span class="d-none d-sm-inline">Filters</span>
                @if($repFilterCount > 0)
                    <span class="badge rounded-pill bg-success">{{ $repFilterCount }}</span>
                @endif
            </button>

            <button class="btn btn-brand btn-sm flex-shrink-0 px-2 px-md-3" style="height:40px" title="Generate">
                <i class="bi bi-funnel me-md-1"></i><span class="d-none d-sm-inline">Generate</span>
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-soft btn-sm flex-shrink-0 px-2 px-md-3 d-inline-flex align-items-center" title="Clear" style="height:40px">
                <i class="bi bi-x-lg"></i>
            </a>

            <div class="ms-auto d-flex gap-1 gap-md-2 flex-shrink-0 d-md-none" data-no-pjax>
                <a href="{{ route('reports.pdf', request()->query()) }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 px-2" style="height:40px" title="Open PDF report in new tab">
                    <i class="bi bi-file-pdf"></i> PDF
                </a>
                <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 px-2" style="height:40px" title="Export Excel">
                    <i class="bi bi-file-excel"></i> Excel
                </a>
            </div>
        </div>

        {{-- Desktop Quick Period Presets + Live Period Summary Pill --}}
        <div class="d-none d-lg-flex align-items-center gap-2 ms-2 me-auto flex-wrap">
            <div class="preset-pills">
                <a href="{{ route('reports.index', array_merge($repAreaQ, ['period' => 'daily'])) }}"
                   class="preset-pill {{ $report['period'] === 'daily' ? 'is-active' : '' }}">Today</a>
                <a href="{{ route('reports.index', array_merge($repAreaQ, ['period' => 'weekly'])) }}"
                   class="preset-pill {{ $report['period'] === 'weekly' ? 'is-active' : '' }}">This Week</a>
                <a href="{{ route('reports.index', array_merge($repAreaQ, ['period' => 'monthly'])) }}"
                   class="preset-pill {{ $report['period'] === 'monthly' ? 'is-active' : '' }}">This Month</a>
                <a href="{{ route('reports.index', array_merge($repAreaQ, ['period' => 'custom', 'from' => $lastMoStart, 'to' => $lastMoEnd])) }}"
                   class="preset-pill {{ $isLastMonth ? 'is-active' : '' }}">Last Month</a>
            </div>
            <span class="period-summary-pill tabular-nums">
                <i class="bi bi-activity text-brand"></i>
                {{ $repTotalCount }} entries &middot; Cash {{ $repCashCount }} · UPI {{ $repUpiCount }}
            </span>
        </div>

        <div class="ms-auto d-none d-md-flex gap-2 flex-shrink-0" data-no-pjax>
            <a href="{{ route('reports.pdf', request()->query()) }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 px-3" style="height:40px" title="Open PDF report in new tab">
                <i class="bi bi-file-pdf"></i> PDF
            </a>
            <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 px-3" style="height:40px" title="Export Excel">
                <i class="bi bi-file-excel"></i> Excel
            </a>
        </div>
    </div>

    <div class="compact-filter-backdrop d-md-none" x-show="open" x-cloak @click="open = false"></div>
    <div class="compact-filter-panel" x-show="open" x-cloak @click.outside="open = false">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold small"><i class="bi bi-funnel text-brand me-1"></i> Report Filters</span>
            <button type="button" class="btn-close btn-sm" @click="open = false" aria-label="Close"></button>
        </div>
        <div class="row g-2">
            <div class="col-12">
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
            <div class="col-12">
                <label class="form-label small text-muted mb-1">Discount / Referral Filter</label>
                <select name="incentive_type" class="form-select form-select-sm">
                    <option value="all" @selected($repIncentiveType === 'all')>All Loans &amp; Entries</option>
                    <option value="discount" @selected($repIncentiveType === 'discount')>With Customer Discount Only</option>
                    <option value="referral" @selected($repIncentiveType === 'referral')>With Referral Bonus Only</option>
                    <option value="any" @selected($repIncentiveType === 'any')>Any Discount or Referral Bonus</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small text-muted mb-1">Customer (Borrower / Referrer)</label>
                <select name="customer_id" class="form-select form-select-sm">
                    <option value="">All Customers</option>
                    @foreach($customers ?? collect() as $cust)
                        <option value="{{ $cust->id }}" @selected((string) request('customer_id') === (string) $cust->id)>
                            {{ party_name($cust) }} ({{ $cust->customer_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6" x-show="period === 'custom'">
                <label class="form-label small text-muted mb-1">From</label>
                <input type="date" name="from" value="{{ request('from', $report['from']) }}" class="form-control form-control-sm">
            </div>
            <div class="col-6" x-show="period === 'custom'">
                <label class="form-label small text-muted mb-1">To</label>
                <input type="date" name="to" value="{{ request('to', $report['to']) }}" class="form-control form-control-sm">
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-brand btn-sm flex-grow-1">Apply</button>
            <a href="{{ route('reports.index') }}" class="btn btn-soft btn-sm">Reset</a>
        </div>
    </div>

    <div class="d-flex align-items-center mt-1" style="font-size:.7rem;color:#9ca3af">
        <i class="bi bi-calendar3 me-1"></i> {{ $report['from'] }} to {{ $report['to'] }}
    </div>
</form>

{{-- Period stats --}}
<div class="summary-grid mb-3">
    <x-summary-tile
        :value="money($report['credit_total'])"
        label="Credit Total"
        tone="danger"
        icon="bi-arrow-up-circle"
        :hint="'Cust ' . money($report['customer_credit_total'] ?? $report['credit_total']) . ' · Supp ' . money($report['supplier_credit_total'] ?? 0)" />
    <x-summary-tile
        :value="money($report['debit_total'])"
        label="Debit Total"
        tone="warning"
        icon="bi-arrow-down-circle"
        :hint="$repDebitCount . ' adjustment(s)'" />
    <x-summary-tile
        :value="money($report['collection_total'])"
        label="Collection Total"
        tone="success"
        icon="bi-cash-coin"
        :hint="$repCollectCount . ' entries · Cash ' . money($repCashTotal) . ' · UPI ' . money($repUpiTotal)" />
    <x-summary-tile
        :value="money($report['balance_total'])"
        label="Balance Total"
        tone="brand"
        icon="bi-wallet2"
        :hint="'Collected ' . $repCollectRatio . '% vs Credit'"
        :progress="$repCollectRatio" />
</div>

{{-- Cash-in-Hand & Incentive Outflows (Period) --}}
@php
    $repCashOut     = (float) ($report['actual_cash_given_total'] ?? 0);
    $repCashInHand  = (float) ($report['cash_in_hand_total'] ?? 0);
    $repActPrin     = (float) ($report['actual_principal_total'] ?? 0);
    $repDiscTotal   = (float) ($report['discount_total'] ?? 0);
    $repRefTotal    = (float) ($report['referral_total'] ?? 0);
@endphp
<div class="summary-grid summary-grid--sm mb-3">
    <x-summary-tile
        :value="money($repActPrin)"
        label="Actual Principal Out"
        tone="blue"
        icon="bi-cash-stack"
        hint="Actual cash lent (or 80%)" />
    <x-summary-tile
        :value="money($repDiscTotal)"
        label="Discounts Given"
        tone="warning"
        icon="bi-percent"
        :hint="($report['discount_count'] ?? 0) . ' loan(s) · Not in loan'" />
    <x-summary-tile
        :value="money($repRefTotal)"
        label="Referral Bonuses"
        tone="blue"
        icon="bi-people-fill"
        :hint="($report['referral_count'] ?? 0) . ' loan(s) · Non-returnable'" />
    <x-summary-tile
        :value="money($repCashOut)"
        label="Total Cash Given Out"
        tone="danger"
        icon="bi-box-arrow-up-right"
        hint="Principal + Disc + Ref" />
    <x-summary-tile
        :value="($repCashInHand < 0 ? '−' : '') . money(abs($repCashInHand))"
        label="Cash in Hand (Net)"
        :tone="$repCashInHand >= 0 ? 'success' : 'danger'"
        icon="bi-safe2"
        :hint="'Collected ' . money($report['collection_total']) . ' − Out ' . money($repCashOut)" />
</div>

{{-- You'll Give / You'll Get / Net --}}
@php
    $balCollectRatio = ($youllGive + $youllGet) > 0
        ? min(100, round(($youllGet / ($youllGive + $youllGet)) * 100))
        : 100;
    $repGiveHint = isset($balanceBreakdown)
        ? 'Customers ' . money($balanceBreakdown['cust_give'] ?? 0) . ' · Suppliers ' . money($balanceBreakdown['supp_give'] ?? 0)
        : 'Advance / credit payable';
    $repGetHint = isset($balanceBreakdown)
        ? 'Customers ' . money($balanceBreakdown['cust_get'] ?? 0) . ' · Suppliers ' . money($balanceBreakdown['supp_get'] ?? 0)
        : 'Receivable from customers';
@endphp
<x-money-summary
    :debit="$youllGive"
    :credit="$youllGet"
    :net="$youllGive - $youllGet"
    title="Balances Overview"
    subtitle="— Customers + Suppliers (You'll Get minus You'll Give)"
    debitLabel="You'll Give"
    creditLabel="You'll Get"
    netLabel="Net Position"
    :debitHint="$repGiveHint"
    :creditHint="$repGetHint"
    :netHint="'Receivable share: ' . $balCollectRatio . '%'"
    :progressPct="$balCollectRatio"
    class="mb-3" />

{{-- Period Insights Strip: Cash/UPI/Credit Split + Top Collectors --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="insights-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small"><i class="bi bi-pie-chart-fill text-brand me-1"></i> Cash vs UPI vs Given Breakdown</span>
                <span class="small text-muted tabular-nums">{{ $repTotalCount }} total entries</span>
            </div>
            <div class="stacked-bar mb-2">
                @if($repCashPct > 0)<div class="stacked-seg--cash" style="width:{{ $repCashPct }}%" title="Cash: {{ money($repCashTotal) }}"></div>@endif
                @if($repUpiPct > 0)<div class="stacked-seg--upi" style="width:{{ $repUpiPct }}%" title="UPI: {{ money($repUpiTotal) }}"></div>@endif
                @if($repOtherPct > 0)<div class="stacked-seg--other" style="width:{{ $repOtherPct }}%" title="Bank/Other: {{ money($repOtherPayTotal) }}"></div>@endif
                @if($repCreditPct > 0)<div class="stacked-seg--credit" style="width:{{ $repCreditPct }}%" title="Given: {{ money($report['credit_total']) }}"></div>@endif
            </div>
            <div class="d-flex flex-wrap gap-3 small tabular-nums">
                <span class="d-inline-flex align-items-center gap-1"><span style="width:9px;height:9px;border-radius:50%;background:#059669"></span> Cash <strong>{{ money($repCashTotal) }}</strong></span>
                <span class="d-inline-flex align-items-center gap-1"><span style="width:9px;height:9px;border-radius:50%;background:#4f46e5"></span> UPI <strong>{{ money($repUpiTotal) }}</strong></span>
                @if($repOtherPayTotal > 0)
                    <span class="d-inline-flex align-items-center gap-1"><span style="width:9px;height:9px;border-radius:50%;background:#0ea5e9"></span> Bank/Other <strong>{{ money($repOtherPayTotal) }}</strong></span>
                @endif
                <span class="d-inline-flex align-items-center gap-1"><span style="width:9px;height:9px;border-radius:50%;background:#e11d48"></span> Cust Given <strong>{{ money($report['customer_credit_total'] ?? $report['credit_total']) }}</strong></span>
                @if((float) ($report['supplier_credit_total'] ?? 0) > 0)
                    <span class="d-inline-flex align-items-center gap-1"><span style="width:9px;height:9px;border-radius:50%;background:#7c3aed"></span> Supp Return <strong>{{ money($report['supplier_credit_total']) }}</strong></span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="insights-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small"><i class="bi bi-trophy-fill text-warning me-1"></i> Top Collectors (Areas &amp; Parties)</span>
                <span class="small text-muted">Selected period</span>
            </div>
            @if($repTopAreas->isEmpty() && $repTopParties->isEmpty())
                <div class="small text-muted">No collections recorded in this period yet.</div>
            @else
                <div class="d-flex flex-wrap gap-2 mb-2">
                    @foreach($repTopAreas as $ta)
                        <span class="badge-soft badge-soft--blue tabular-nums">
                            <i class="bi bi-map"></i> {{ $ta['label'] }}: <strong>{{ money($ta['amount']) }}</strong> ({{ $ta['count'] }})
                        </span>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($repTopParties as $tp)
                        <span class="badge-soft badge-soft--success tabular-nums">
                            <i class="bi bi-person-check"></i> {{ \Illuminate\Support\Str::limit($tp['name'], 18) }}: <strong>{{ money($tp['amount']) }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

@php
    $dailyGroups     = $report['transactions']->groupBy(fn($t) => $t->transaction_date->toDateString());
    $entryBalanceMap = $report['entry_balance_map'] ?? [];
@endphp

@if($repIncentiveLoans->isNotEmpty() || $repIncentiveType !== 'all')
<div class="card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-gift text-warning"></i>
            <span>Discounts &amp; Referral Bonuses</span>
            <span class="badge-soft badge-soft--warning">{{ $repIncentiveLoans->count() }}</span>
        </div>
        <span class="small text-muted">Excluded from customer loan balances; included in cash-out &amp; net profit</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Loan #</th>
                    <th>Customer</th>
                    <th>Area</th>
                    <th class="text-end">Collectible Loan</th>
                    <th class="text-end">Actual Principal</th>
                    <th class="text-end text-warning-emphasis">Discount</th>
                    <th class="text-end text-info-emphasis">Referral Bonus</th>
                    <th>Referred By</th>
                    <th class="text-end text-danger">Total Cash Out</th>
                </tr>
            </thead>
            <tbody>
                @forelse($repIncentiveLoans as $il)
                    @php $ilCust = $il->customer; @endphp
                    <tr>
                        <td class="small tabular-nums">{{ optional($il->start_date)->format('d M Y') }}</td>
                        <td class="small">
                            <a href="{{ route('loans.show', $il) }}" class="fw-semibold text-decoration-none">{{ $il->ledger_no }}</a>
                        </td>
                        <td class="small">
                            @if($ilCust)
                                <a href="{{ route('customers.show', $ilCust) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($ilCust) }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="small">
                            @if($ilCust?->area)
                                <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem" title="{{ $ilCust->area->name ? $ilCust->area->code . ' — ' . $ilCust->area->name : $ilCust->area->code }}">{{ $ilCust->area->code }}</span>
                            @else
                                <span class="text-muted">—</span>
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
                                <a href="{{ route('customers.show', $il->referrerCustomer) }}" class="text-decoration-none">
                                    {{ party_name($il->referrerCustomer) }}
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                            @if($il->incentive_note)
                                <div class="text-muted" style="font-size:.68rem">{{ $il->incentive_note }}</div>
                            @endif
                        </td>
                        <td class="text-end small fw-bold text-danger tabular-nums">{{ money($il->totalCashOut()) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4 small">No loans with discount or referral bonus in this period/filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-receipt text-brand"></i>
        <span>Transactions</span>
        <span class="badge-soft badge-soft--brand ms-1">{{ $report['transactions']->count() }}</span>
    </div>
    <div class="card-body p-0 p-md-2">
        {{-- ── Mobile card layout (< 768px, unconditional) ── --}}
        <div class="d-md-none">
            <div class="khata-list-wrap border-0">
                    @if($report['transactions']->isEmpty())
                        <div class="text-center text-muted py-4 bg-white">No transactions in this period.</div>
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
                                    <span class="ms-1 fw-semibold {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:0.8em">
                                        {{ $dayNet >= 0 ? '▲ '.money($dayNet).' cust pending' : '▼ '.money(abs($dayNet)).' cust surplus' }}
                                    </span>
                                </span>
                                <div class="d-flex gap-2 flex-wrap" style="font-size:0.73em">
                                    @if($dayCustCredit > 0)<span class="text-danger">Cust ↑ {{ money($dayCustCredit) }}</span>@endif
                                    @if($daySuppCredit > 0)<span style="color:#6d28d9">Supp ↩ {{ money($daySuppCredit) }}</span>@endif
                                    @if(($dayPayment + $dayDebit) > 0)<span class="text-success">↓ {{ money($dayPayment + $dayDebit) }}</span>@endif
                                </div>
                            </div>
                            @foreach($dayTxns as $txn)
                                @php
                                    $party     = $txn->ledger?->customer ?? $txn->ledger?->supplier;
                                    $area      = $txn->ledger?->customer?->area ?? null;
                                    $isGiven   = $txn->transaction_type === 'credit';
                                    $isSuppCredit = $isGiven && $txn->ledger?->ledger_type === 'supplier';
                                    $avatarBg  = $isSuppCredit ? '#7c3aed' : ($isGiven ? '#dc2626' : '#16a34a');
                                    $typeIcon  = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                                    $typeColor = $isSuppCredit ? '' : ($isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning'));
                                    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                                    $entryBal  = $entryBalanceMap[$txn->id] ?? null;
                                @endphp
                                <div class="khata-item bg-white flex-column align-items-stretch gap-1">
                                    <div class="d-flex align-items-start gap-2 w-100">
                                        @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                @if($area)
                                                    <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem" title="{{ $area->name ? $area->code . ' — ' . $area->name : $area->code }}">{{ $area->code }}</span>
                                                @endif
                                                @if($txn->ledger?->customer_id)
                                                    <a href="{{ route('customers.show', $txn->ledger->customer_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                                                @elseif($txn->ledger?->supplier_id)
                                                    <a href="{{ route('suppliers.show', $txn->ledger->supplier_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                                                    <span class="badge-soft badge-soft--violet" style="font-size:.58rem;padding:.08rem .32rem">Supplier</span>
                                                @else
                                                    <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                                                @endif
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-wrap tabular-nums" style="font-size:.7rem;color:#64748b">
                                                <i class="bi {{ $typeIcon }} {{ $typeColor }}"></i>
                                                <span class="badge-soft badge-soft--muted text-uppercase" style="font-size:.56rem;padding:.06rem .3rem"><i class="bi {{ $methodIcon }}"></i> {{ strtoupper($txn->payment_method ?? 'cash') }}</span>
                                                <span>{{ ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))?->format('h:i A') }}</span>
                                                <span class="text-muted">· {{ $txn->transaction_no }}</span>
                                            </div>
                                            @if($txn->note)
                                                <div class="small text-muted text-truncate" style="font-size:.69rem">{{ $txn->note }}</div>
                                            @endif
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <div class="fw-bold tabular-nums" style="font-size:.88rem;color:{{ $isSuppCredit ? '#6d28d9' : ($isGiven ? '#dc2626' : '#16a34a') }}">
                                                {{ money($txn->amount) }}
                                            </div>
                                            <div style="font-size:.58rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $isSuppCredit ? '#6d28d9' : ($isGiven ? '#dc2626' : '#16a34a') }}">
                                                {{ $isSuppCredit ? 'Supp Return' : ($isGiven ? 'Given' : 'Collected') }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mob-card-footer">
                                        <div class="mob-card-meta">
                                            <x-txn-signal :txn="$txn" :entry-balance="$entryBal" />
                                            @if($txn->ledger?->is_loan)
                                                @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
                                                <span class="tabular-nums" style="font-size:.68rem;color:#64748b">bal <span class="fw-semibold {{ $entryLoanBal <= 0.009 ? 'text-success' : 'text-danger' }}">{{ money($entryLoanBal) }}</span></span>
                                            @endif
                                            <x-location-cell :txn="$txn" mode="collection" compact />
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
                                        <div class="mob-card-actions">
                                            <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => request()->fullUrl()]) }}" class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--blue" title="Edit">
                                                <x-lucide name="pencil" size="13" />
                                            </a>
                                            <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                                                  onsubmit="return confirm('Mark this transaction inactive? It will be excluded from balances.')">
                                                @csrf @method('PATCH')
                                                <button class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--amber" title="Mark inactive">
                                                    <x-lucide name="pause" size="13" />
                                                </button>
                                            </form>
                                            <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                                  onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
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
            </div>

            {{-- ── Desktop Table (>= 768px) ── --}}
            <div class="d-none d-md-block">
                <div class="table-responsive table-sticky table-sticky-page">
                    <table class="table table-sm table-hover align-middle mb-0 desktop-fixed-table">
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
                            @if($report['transactions']->isEmpty())
                                <tr><td colspan="9" class="p-0 border-0"><x-empty-state icon="receipt" title="No transactions in this period" subtitle="Try selecting another date range or area filter." /></td></tr>
                            @else
                                @foreach($dailyGroups as $date => $dayTxns)
                                    @include('reports._day-header', ['date' => $date, 'dayTxns' => $dayTxns])
                                    @foreach($dayTxns as $txn)
                                        @include('reports._row', ['txn' => $txn, 'entryBalanceMap' => $entryBalanceMap])
                                    @endforeach
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
    </div>
</div>

@endsection
