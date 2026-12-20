@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Dashboard" subtitle="Real-time overview of collections, balances & field activity" icon="bi-speedometer2">
        <a href="{{ route('collections.index') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-cash-coin me-1"></i> Daily Collection
        </a>
        <a href="{{ route('loans.create') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Loan
        </a>
        <a href="{{ route('customers.create') }}" class="btn btn-soft btn-sm d-none d-md-inline-flex">
            <i class="bi bi-person-plus me-1"></i> Add Customer
        </a>
    </x-page-header>

    @php
        $todayAmt     = (float) ($stats['todays_collection'] ?? 0);
        $yesterdayAmt = (float) ($stats['yesterdays_collection'] ?? 0);
        $deltaAmt     = round($todayAmt - $yesterdayAmt, 2);
        $visited      = (int) ($stats['today_visited_customers'] ?? 0);
        $target       = (int) ($stats['today_target_customers'] ?? 0);
        $visitPct     = $target > 0 ? min(100, (int) round(($visited / $target) * 100)) : 0;
        $pendingCust  = max(0, $target - $visited);
        $distKm       = (float) ($stats['today_distance_km'] ?? 0);
    @endphp

    {{-- ── Hero Financial Summary Strip ──────────────────────────── --}}
    <div class="hero-grid mb-3">
        <a href="{{ route('collections.index', ['collection_date' => today()->toDateString()]) }}" class="hero-stat">
            <div class="hero-stat__top">
                <span class="hero-stat__label">Today's Collection</span>
                <span class="hero-stat__icon hero-stat__icon--emerald"><x-lucide name="indian-rupee" size="17" /></span>
            </div>
            <div class="hero-stat__value tabular-nums text-credit">{{ money($todayAmt) }}</div>
            <div class="hero-stat__foot">
                @if($deltaAmt > 0.009)
                    <span class="hero-trend hero-trend--up"><i class="bi bi-arrow-up-short"></i>+{{ money($deltaAmt) }}</span>
                    <span>vs yesterday</span>
                @elseif($deltaAmt < -0.009)
                    <span class="hero-trend hero-trend--down"><i class="bi bi-arrow-down-short"></i>-{{ money(abs($deltaAmt)) }}</span>
                    <span>vs yesterday</span>
                @else
                    <span class="hero-trend hero-trend--flat">Yesterday: {{ money($yesterdayAmt) }}</span>
                @endif
            </div>
        </a>

        <a href="{{ route('customers.report') }}" class="hero-stat">
            <div class="hero-stat__top">
                <span class="hero-stat__label">Net Outstanding</span>
                <span class="hero-stat__icon hero-stat__icon--indigo"><x-lucide name="wallet" size="17" /></span>
            </div>
            <div class="hero-stat__value tabular-nums">{{ money($stats['outstanding_balance']) }}</div>
            <div class="hero-stat__foot" style="gap:.2rem .65rem">
                <span class="text-credit tabular-nums">Get {{ money($stats['youll_get']) }}</span>
                <span class="text-debit tabular-nums">Give {{ money($stats['youll_give']) }}</span>
            </div>
        </a>

        <a href="{{ route('customers.index') }}" class="hero-stat">
            <div class="hero-stat__top">
                <span class="hero-stat__label">Active Customers</span>
                <span class="hero-stat__icon hero-stat__icon--indigo"><x-lucide name="users" size="17" /></span>
            </div>
            <div class="hero-stat__value tabular-nums">{{ number_format($stats['total_customers']) }}</div>
            <div class="hero-stat__foot">
                <span class="badge-soft badge-soft--blue">{{ number_format($stats['active_loans']) }} active loans</span>
            </div>
        </a>

        <a href="{{ route('reports.today-collections') }}" class="hero-stat">
            <div class="hero-stat__top">
                <span class="hero-stat__label">Today's Distance</span>
                <span class="hero-stat__icon hero-stat__icon--rose"><x-lucide name="navigation" size="17" /></span>
            </div>
            <div class="hero-stat__value tabular-nums">{{ number_format($distKm, 2) }} <small class="fw-semibold text-muted" style="font-size:.72rem">km</small></div>
            <div class="hero-stat__foot">
                <span>{{ $visited }} stop(s) mapped</span>
                <span class="text-indigo fw-semibold ms-auto">Route Map &rarr;</span>
            </div>
        </a>
    </div>

    {{-- ── Today's Collection Progress Bar ───────────────────────── --}}
    <div class="collection-progress-card mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <div>
                <div class="fw-bold text-slate-900 d-flex align-items-center gap-2" style="font-size:.92rem">
                    <span class="badge rounded-pill" style="background:var(--tint-indigo);color:var(--ink-indigo);font-size:.72rem">{{ $visitPct }}%</span>
                    <span>Today's Collection Progress</span>
                </div>
                <div class="small text-muted tabular-nums mt-1">
                    <strong>{{ $visited }}</strong> of <strong>{{ $target }}</strong> customers visited
                    &bull; <strong>{{ $visitPct }}%</strong> completed
                    @if($pendingCust > 0)
                        &bull; <span class="text-debit fw-semibold">{{ $pendingCust }} pending</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm fw-semibold">
                <i class="bi bi-list-check me-1"></i> Collect Pending
            </a>
        </div>
        <div class="progress-track" role="progressbar" aria-valuenow="{{ $visitPct }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-fill" style="width: {{ $visitPct }}%"></div>
        </div>
    </div>

    {{-- ── Secondary Ledger & Loan Totals ────────────────────────── --}}
    <div class="summary-grid summary-grid--sm mb-3">
        <x-summary-tile :value="money($stats['total_credit'])"          label="Total Credit"     tone="danger"  icon="bi-arrow-up-circle" :hint="'Cust ' . money($stats['customer_total_credit'] ?? $stats['total_credit']) . ' · Supp ' . money($stats['supplier_total_credit'] ?? 0)" :href="route('transactions.index', ['type' => 'credit'])" />
        <x-summary-tile :value="money($stats['total_collection'])"      label="Total Collected"  tone="success" icon="bi-cash-coin" :href="route('transactions.index', ['type' => 'payment'])" />
        <x-summary-tile :value="money($stats['loan_outstanding'])"      label="Loan Outstanding" tone="danger"  icon="bi-cash-stack" :href="route('collections.index')" />
        <x-summary-tile :value="number_format($stats['completed_loans'])" label="Completed Loans" tone="success" icon="bi-check2-circle" :href="route('collections.index', ['status' => ['completed']])" />
        <x-summary-tile :value="number_format($stats['total_suppliers'])" label="Suppliers"       tone="violet"  icon="bi-truck" :href="route('suppliers.index')" />
    </div>

    {{-- ── Today's Cash-in-Hand & Discount/Referral Summary ──────── --}}
    @php
        $dashCashGiven   = (float) ($stats['today_cash_given'] ?? 0);
        $dashCashInHand  = (float) ($stats['today_cash_in_hand'] ?? 0);
        $dashTodayPrin   = (float) ($stats['today_principal_given'] ?? 0);
        $dashTodayDisc   = (float) ($stats['today_discount_given'] ?? 0);
        $dashTodayRef    = (float) ($stats['today_referral_bonus'] ?? 0);
        $dashTotalDisc   = (float) ($stats['total_discount_given'] ?? 0);
        $dashTotalRef    = (float) ($stats['total_referral_bonus'] ?? 0);
        $dashCashOutHint = 'Prin ' . money($dashTodayPrin) . ' · Disc ' . money($dashTodayDisc) . ' · Ref ' . money($dashTodayRef);
    @endphp
    <div class="summary-grid summary-grid--sm mb-3">
        <x-summary-tile
            :value="money($dashCashGiven)"
            label="Today's Cash Out"
            tone="warning"
            icon="bi-box-arrow-up-right"
            :hint="$dashCashOutHint"
            :href="route('reports.index', ['period' => 'daily'])" />
        <x-summary-tile
            :value="($dashCashInHand < 0 ? '−' : '') . money(abs($dashCashInHand))"
            label="Today Cash in Hand"
            :tone="$dashCashInHand >= 0 ? 'brand' : 'danger'"
            icon="bi-safe2"
            :hint="'Collection ' . money($todayAmt) . ' − Cash Out ' . money($dashCashGiven)"
            :href="route('reports.index', ['period' => 'daily'])" />
        <x-summary-tile
            :value="money($dashTotalDisc)"
            label="Total Discounts Given"
            tone="warning"
            icon="bi-percent"
            :hint="'Today: ' . money($dashTodayDisc) . ' · ' . ($stats['discount_loans_count'] ?? 0) . ' loan(s)'"
            :href="route('reports.index', ['period' => 'monthly', 'incentive_type' => 'discount'])" />
        <x-summary-tile
            :value="money($dashTotalRef)"
            label="Referral Bonuses Paid"
            tone="blue"
            icon="bi-people-fill"
            :hint="'Today: ' . money($dashTodayRef) . ' · ' . ($stats['referral_loans_count'] ?? 0) . ' loan(s)'"
            :href="route('reports.index', ['period' => 'monthly', 'incentive_type' => 'referral'])" />
    </div>

    {{-- ── Actionable "Needs Attention" & Recent Activity Split ──── --}}
    <div class="row g-3 mb-3">
        {{-- Left: Needs Attention (Due Today & Overdue Loans) --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <span class="d-flex align-items-center gap-2">
                        <span class="hero-stat__icon hero-stat__icon--rose" style="width:28px;height:28px"><i class="bi bi-calendar-event" style="font-size:.85rem"></i></span>
                        <span>Due Today &amp; Overdue Loans</span>
                        @if(($dueLoans ?? collect())->isNotEmpty())
                            <span class="badge-soft badge-soft--danger tabular-nums">{{ $dueLoans->count() }}</span>
                        @endif
                    </span>
                    <a href="{{ route('collections.index', ['due_today' => 1]) }}" class="small fw-semibold text-indigo text-decoration-none">Collect All &rarr;</a>
                </div>
                <div class="card-body p-0">
                    @forelse($dueLoans ?? collect() as $dl)
                        @php
                            $c         = $dl->customer;
                            $rawPhone  = $c?->phone ? preg_replace('/\D+/', '', $c->phone) : '';
                            $hasPhone  = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
                            $hasGps    = $c && $c->latitude && $c->longitude;
                            $isOverdue = $dl->isOverdue();
                            $dueLabel  = $isOverdue
                                ? 'Overdue (' . (optional($dl->due_date)->format('d M') ?? 'Past') . ')'
                                : 'Due ' . ($dl->next_due_date ? \Carbon\Carbon::parse($dl->next_due_date)->format('d M') : 'Today');
                            $freqLabel = ucfirst($dl->collection_type ?? 'daily');
                            $dueBg     = $isOverdue ? '#fff1f2' : '#fffbeb';
                            $dueInk    = $isOverdue ? '#e11d48' : '#d97706';
                        @endphp
                        <div class="dash-due-row">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="avatar avatar-sm flex-shrink-0 fw-bold"
                                      style="background:{{ $dueBg }};color:{{ $dueInk }};border:1px solid {{ $isOverdue ? '#fecdd3' : '#fde68a' }}">
                                    {{ strtoupper(substr(party_name($c), 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-1 flex-nowrap min-w-0">
                                        @if($c?->area)
                                            <span class="area-badge flex-shrink-0" style="font-size:.58rem;padding:.08rem .32rem" title="{{ $c->area->name ? $c->area->code . ' — ' . $c->area->name : $c->area->code }}">{{ $c->area->code }}</span>
                                        @endif
                                        <a href="{{ route('customers.show', $dl->customer_id) }}"
                                           class="fw-semibold text-slate-900 text-decoration-none text-truncate"
                                           style="font-size:.875rem" title="{{ party_name($c) }}">
                                            {{ party_name($c) }}
                                        </a>
                                    </div>
                                    <div class="mt-1 d-flex align-items-center gap-1 flex-wrap tabular-nums" style="font-size:.71rem;color:#64748b">
                                        <span>{{ $dl->ledger_no }}</span>
                                        <span class="opacity-50">&middot;</span>
                                        <span>{{ $freqLabel }}</span>
                                        <span class="badge-soft {{ $isOverdue ? 'badge-soft--danger' : 'badge-soft--warning' }} py-0 px-2" style="font-size:.64rem">
                                            {{ $dueLabel }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold text-debit tabular-nums" style="font-size:.94rem">{{ money($dl->remaining) }}</div>
                                <div class="text-muted" style="font-size:.61rem;text-transform:uppercase;letter-spacing:.04em">Remaining</div>
                            </div>

                            <div class="dash-due-actions flex-shrink-0">
                                <a href="{{ route('loans.show', $dl) }}" class="btn-pill btn-pill--green" style="height:30px;padding:0 .65rem;font-size:.72rem">
                                    <x-lucide name="indian-rupee" size="13" /> Collect
                                </a>
                                @if($hasPhone)
                                    <a href="tel:{{ $rawPhone }}" data-no-pjax class="btn-pill btn-pill--compact-icon btn-pill--slate" title="Call {{ $c->phone }}">
                                        <x-lucide name="phone" size="13" />
                                    </a>
                                @endif
                                @if($hasGps)
                                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $c->latitude }},{{ $c->longitude }}"
                                       target="_blank" rel="external noopener" data-no-pjax
                                       class="btn-pill btn-pill--compact-icon btn-pill--blue" title="Navigate to Customer">
                                        <x-lucide name="navigation" size="13" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty-state
                            icon="check-circle-2"
                            tone="emerald"
                            title="All caught up!"
                            subtitle="No loans are overdue or due right now."
                            :cta-url="route('collections.index')"
                            cta-label="View All Loans" />
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right: Recent Activity Feed --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <span class="d-flex align-items-center gap-2">
                        <span class="hero-stat__icon hero-stat__icon--indigo" style="width:28px;height:28px"><i class="bi bi-clock-history" style="font-size:.85rem"></i></span>
                        <span>Recent Transactions</span>
                    </span>
                    <a href="{{ route('transactions.index') }}" class="small fw-semibold text-indigo text-decoration-none">View All &rarr;</a>
                </div>
                <div class="card-body p-0">
                    @forelse($recent as $txn)
                        @php
                            $party      = $txn->ledger->customer ?? $txn->ledger->supplier;
                            $area       = $txn->ledger->customer?->area ?? null;
                            $isGiven    = $txn->transaction_type === 'credit';
                            $avatarBg   = $isGiven ? '#e11d48' : '#059669';
                            $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                            $methodTone = match($txn->payment_method) { 'upi' => 'badge-soft--brand', 'bank' => 'badge-soft--blue', default => 'badge-soft--muted' };
                            $whenLabel  = ($txn->collected_at ?? $txn->created_at)?->diffForHumans() ?? '—';
                        @endphp
                        <div class="dash-txn-row">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="avatar avatar-sm flex-shrink-0" style="background:{{ $avatarBg }}">
                                    {{ strtoupper(substr(party_name($party), 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-1 flex-nowrap min-w-0">
                                        @if($area)
                                            <span class="area-badge flex-shrink-0" style="font-size:.58rem;padding:.08rem .32rem" title="{{ $area->name ? $area->code . ' — ' . $area->name : $area->code }}">{{ $area->code }}</span>
                                        @endif
                                        @if($txn->ledger->customer_id)
                                            <a href="{{ route('customers.show', $txn->ledger->customer_id) }}"
                                               class="fw-semibold text-slate-900 text-decoration-none text-truncate"
                                               style="font-size:.875rem" title="{{ party_name($party) }}">
                                                {{ party_name($party) }}
                                            </a>
                                        @else
                                            <span class="fw-semibold text-slate-900 text-truncate" style="font-size:.875rem" title="{{ party_name($party) }}">{{ party_name($party) }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1 d-flex align-items-center gap-2 flex-wrap tabular-nums" style="font-size:.71rem;color:#64748b">
                                        <span>{{ $txn->transaction_no }}</span>
                                        @if($txn->ledger?->ledger_no)
                                            <span class="d-none d-sm-inline opacity-75">&middot; {{ $txn->ledger->ledger_no }}</span>
                                        @endif
                                        <span class="d-sm-none badge bg-light text-dark border text-uppercase" style="font-size:.58rem">{{ $txn->payment_method }}</span>
                                        <span class="d-sm-none">&middot; {{ $whenLabel }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Aligned middle metadata column on sm+/desktop (eliminates empty middle gap) --}}
                            <div class="dash-txn-meta">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge-soft {{ $methodTone }} text-uppercase" style="font-size:.6rem;padding:.12rem .4rem">
                                        <i class="bi {{ $methodIcon }}"></i> {{ strtoupper($txn->payment_method ?? 'cash') }}
                                    </span>
                                    @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                        <x-punctuality-badge :punctuality="$txn->punctuality" />
                                    @elseif($txn->ledger?->is_loan)
                                        <span class="badge-soft badge-soft--blue" style="font-size:.6rem;padding:.12rem .38rem">Loan</span>
                                    @endif
                                </div>
                                <div class="text-muted text-truncate tabular-nums w-100" style="font-size:.69rem">
                                    {{ $txn->transaction_date?->format('d M') }} &middot; {{ $whenLabel }}
                                </div>
                            </div>

                            <div class="text-end flex-shrink-0">
                                <div class="fw-bold tabular-nums {{ $isGiven ? 'text-debit' : 'text-credit' }}" style="font-size:.92rem">
                                    {{ $isGiven ? '−' : '+' }}{{ money($txn->amount) }}
                                </div>
                                <div style="font-size:.61rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $isGiven ? ($txn->ledger?->ledger_type === 'supplier' ? '#6d28d9' : '#e11d48') : '#059669' }}">
                                    {{ $isGiven ? ($txn->ledger?->ledger_type === 'supplier' ? 'Supp Return' : 'Cust Given') : ucfirst($txn->transaction_type) }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <x-empty-state
                            icon="receipt"
                            tone="slate"
                            title="No transactions yet"
                            subtitle="Record your first Given or Collected entry."
                            :cta-url="route('transactions.create')"
                            cta-label="+ New Entry" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- ── Monthly Overview Chart + Reminders Split (deferred background load) ─ --}}
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line text-indigo"></i>
                    <span>Monthly Overview</span>
                    <span class="text-muted small ms-1">— last 12 months</span>
                </div>
                <div class="card-body position-relative">
                    <div id="chartSkeleton" class="py-5 text-center text-muted small">
                        <span class="spinner-border spinner-border-sm text-brand me-2"></span>Loading 12-month analytics…
                    </div>
                    <canvas id="monthlyChart" height="120" class="d-none"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <span><i class="bi bi-bell text-indigo me-1"></i> Reminders</span>
                    <a href="{{ route('reminders.index') }}" class="small fw-semibold text-indigo text-decoration-none">View all</a>
                </div>
                <div class="card-body" id="dashRemindersBody">
                    <div class="py-4 text-center text-muted small">
                        <span class="spinner-border spinner-border-sm text-brand me-2"></span>Loading reminders…
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        $dashGiveHint = 'Customers ' . money($stats['customer_youll_give'] ?? 0) . ' · Suppliers ' . money($stats['supplier_youll_give'] ?? 0);
        $dashGetHint  = 'Customers ' . money($stats['customer_youll_get'] ?? 0) . ' · Suppliers ' . money($stats['supplier_youll_get'] ?? 0);
        $dashNetDiff  = (float) ($stats['youll_get'] ?? 0) - (float) ($stats['youll_give'] ?? 0);
    @endphp
    <x-money-summary
        :debit="$stats['youll_give']"
        :credit="$stats['youll_get']"
        :net="$stats['youll_give'] - $stats['youll_get']"
        title="Balances Overview"
        subtitle="— Customers + Suppliers (You'll Get minus You'll Give)"
        icon="bi-wallet2"
        debitLabel="You'll Give (Payable)"
        creditLabel="You'll Get (Receivable)"
        netLabel="Net Position"
        :debitHint="$dashGiveHint"
        :creditHint="$dashGetHint"
        :netHint="$dashNetDiff >= 0 ? 'Net Receivable after paying Suppliers' : 'Net Payable across parties'"
        class="mt-3" />
@endsection

@push('scripts')
<script>
(function () {
    var secUrl = '{{ route('dashboard.secondary') }}';
    var chartJsUrl = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js';

    function ensureChartJs(cb) {
        if (window.Chart) { cb(); return; }
        var ex = document.getElementById('fns-chartjs-cdn');
        if (ex) { ex.addEventListener('load', cb); return; }
        var s = document.createElement('script');
        s.id = 'fns-chartjs-cdn';
        s.src = chartJsUrl;
        s.onload = cb;
        document.head.appendChild(s);
    }

    function loadSecondaryDashboard() {
        fetch(secUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
            .then(function (data) {
                var remEl = document.getElementById('dashRemindersBody');
                if (remEl && typeof data.reminders_html === 'string') {
                    remEl.innerHTML = data.reminders_html;
                }
                if (data.chart && document.getElementById('monthlyChart')) {
                    ensureChartJs(function () {
                        var ctx = document.getElementById('monthlyChart');
                        var sk  = document.getElementById('chartSkeleton');
                        if (!ctx) return;
                        if (sk) sk.classList.add('d-none');
                        ctx.classList.remove('d-none');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: data.chart.labels,
                                datasets: [
                                    { label: 'Credit (Given)', data: data.chart.credit, backgroundColor: '#f43f5e', borderRadius: 6 },
                                    { label: 'Debit', data: data.chart.debit, backgroundColor: '#f59e0b', borderRadius: 6 },
                                    { label: 'Collection', data: data.chart.collection, backgroundColor: '#10b981', borderRadius: 6 },
                                ]
                            },
                            options: {
                                responsive: true,
                                plugins: { legend: { position: 'bottom' } },
                                scales: { y: { beginAtZero: true } }
                            }
                        });
                    });
                }
            })
            .catch(function () {
                var remEl = document.getElementById('dashRemindersBody');
                var sk = document.getElementById('chartSkeleton');
                if (remEl && remEl.textContent.indexOf('Loading') !== -1) remEl.innerHTML = '<p class="text-muted small mb-0">Unable to load reminders.</p>';
                if (sk) sk.textContent = 'Analytics unavailable.';
            });
    }

    if (typeof requestAnimationFrame === 'function') {
        requestAnimationFrame(function () { setTimeout(loadSecondaryDashboard, 30); });
    } else {
        setTimeout(loadSecondaryDashboard, 50);
    }
})();
</script>
@endpush
