@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <x-page-header title="Dashboard" subtitle="Overview of your customers, balances and recent activity" icon="bi-speedometer2">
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

    {{-- ── Count / KPI summary tiles ── --}}
    <div class="summary-grid mb-3">
        <x-summary-tile :value="number_format($stats['total_customers'])" label="Customers"   tone="blue"    icon="bi-people" :href="route('customers.index')" />
        <x-summary-tile :value="number_format($stats['total_suppliers'])" label="Suppliers"   tone="violet"  icon="bi-truck" :href="route('suppliers.index')" />
        <x-summary-tile :value="money($stats['total_credit'])"            label="Total Credit" tone="danger"  icon="bi-arrow-up-circle" :href="route('transactions.index', ['type' => 'credit'])" />
        <x-summary-tile :value="money($stats['total_debit'])"             label="Total Debit"  tone="warning" icon="bi-arrow-down-circle" :href="route('transactions.index', ['type' => 'debit'])" />
        <x-summary-tile :value="money($stats['total_collection'])"        label="Collection"   tone="success" icon="bi-cash-coin" :href="route('transactions.index', ['type' => 'payment'])" />
        <x-summary-tile :value="money($stats['outstanding_balance'])"     label="Outstanding"  tone="brand"   icon="bi-wallet2" :href="route('customers.report')" />
    </div>

    {{-- ── Loan-collection tiles ── --}}
    <div class="summary-grid mb-3">
        <x-summary-tile :value="money($stats['todays_collection'])" label="Today's Collection" tone="success" icon="bi-calendar-check" :href="route('collections.index', ['collection_date' => today()->toDateString()])" />
        <x-summary-tile :value="money($stats['loan_outstanding'])"  label="Loan Outstanding"   tone="danger"  icon="bi-cash-stack" :href="route('collections.index')" />
        <x-summary-tile :value="number_format($stats['active_loans'])"    label="Active Loans"    tone="blue"  icon="bi-journal-text" :href="route('collections.index', ['status' => ['active']])" />
        <x-summary-tile :value="number_format($stats['completed_loans'])" label="Completed Loans" tone="success" icon="bi-check2-circle" :href="route('collections.index', ['status' => ['completed']])" />
    </div>

    {{-- ── You'll Give / You'll Get / Net summary ── --}}
    <x-money-summary
        :debit="$stats['youll_give']"
        :credit="$stats['youll_get']"
        :net="$stats['youll_give'] - $stats['youll_get']"
        title="Balances Overview"
        subtitle="— money given out vs. money to receive"
        icon="bi-wallet2"
        debitLabel="You'll Give"
        creditLabel="You'll Get"
        netLabel="Net Position"
        class="mb-3" />

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line text-brand"></i>
                    <span>Monthly Overview</span>
                    <span class="text-muted small ms-1">— last 12 months</span>
                </div>
                <div class="card-body">
                    <canvas id="monthlyChart" height="120"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center justify-content-between gap-2">
                    <span><i class="bi bi-bell text-brand me-1"></i> Reminders</span>
                    <a href="{{ route('reminders.index') }}" class="small text-decoration-none">View all</a>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-1">Overdue</p>
                    @forelse($overdueReminders as $r)
                        <div class="d-flex justify-content-between border-bottom py-1 small">
                            <a href="{{ route('customers.show', $r->customer_id) }}" class="text-dark text-decoration-none">
                                <i class="bi bi-exclamation-circle text-danger"></i> {{ party_name($r->customer) }}
                            </a>
                            <span class="text-muted">{{ $r->reminder_date->format('d M') }}</span>
                        </div>
                    @empty
                        <p class="text-muted small">No overdue reminders.</p>
                    @endforelse
                    <p class="text-muted small mb-1 mt-3">Upcoming</p>
                    @forelse($upcomingReminders as $r)
                        <div class="d-flex justify-content-between border-bottom py-1 small">
                            <a href="{{ route('customers.show', $r->customer_id) }}" class="text-dark text-decoration-none">
                                <i class="bi bi-bell text-warning"></i> {{ party_name($r->customer) }}
                            </a>
                            <span class="text-muted">{{ $r->reminder_date->format('d M') }}</span>
                        </div>
                    @empty
                        <p class="text-muted small">No upcoming reminders.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if(($dueLoans ?? collect())->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <span><i class="bi bi-calendar-event text-warning me-1"></i> Due Today &amp; Overdue Loans</span>
            <a href="{{ route('collections.index', ['due_today' => 1]) }}" class="small text-decoration-none">Collect All →</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th>Loan</th>
                            <th>Next Due</th>
                            <th class="text-end">Remaining</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dueLoans as $dl)
                            <tr>
                                <td>
                                    @if($dl->customer?->area)
                                        <span class="area-badge me-1" style="font-size:.6rem;padding:.1rem .35rem">{{ $dl->customer->area->code }}</span>
                                    @endif
                                    <a href="{{ route('customers.show', $dl->customer_id) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($dl->customer) }}</a>
                                </td>
                                <td class="small text-muted">{{ $dl->ledger_no }} · {{ ucfirst($dl->collection_type ?? 'daily') }}</td>
                                <td class="small">
                                    @if($dl->isOverdue())
                                        <span class="badge-soft badge-soft--danger">Overdue ({{ optional($dl->due_date)->format('d M') }})</span>
                                    @else
                                        <span class="badge-soft badge-soft--warning">Due {{ $dl->next_due_date ? \Carbon\Carbon::parse($dl->next_due_date)->format('d M') : 'Today' }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold text-debit">{{ money($dl->remaining) }}</td>
                                <td class="text-end">
                                    <a href="{{ route('loans.show', $dl) }}" class="btn btn-soft btn-sm py-0 px-2">Collect</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div class="card mt-3">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-brand"></i>
            <span>Recent Transactions</span>
        </div>
        <div class="card-body">
            @if(($appSetting->mobile_layout ?? 'app') === 'app')
                {{-- Mobile App Card Layout --}}
                <div class="d-lg-none khata-list-wrap border">
                    @forelse($recent as $txn)
                        @php
                            $party   = $txn->ledger->customer ?? $txn->ledger->supplier;
                            $area    = $txn->ledger->customer?->area ?? null;
                            $isGiven = $txn->transaction_type === 'credit';
                            $avatarBg = $isGiven ? '#dc2626' : '#16a34a';
                            $typeIcon  = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                            $typeColor = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
                            $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                        @endphp
                        <div class="khata-item bg-white">
                            <span class="avatar avatar-sm" style="flex-shrink:0;background:{{ $avatarBg }}">
                                {{ strtoupper(substr(party_name($party), 0, 1)) }}
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    @if($area)
                                        <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                                    @endif
                                    <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                                </div>
                                <div class="mt-1" style="font-size:.72rem">
                                    <i class="bi {{ $typeIcon }} {{ $typeColor }}"></i>
                                    <i class="bi {{ $methodIcon }} text-muted ms-1"></i>
                                    <span class="text-muted ms-1">{{ $txn->transaction_no }} · {{ $txn->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="fw-semibold" style="font-size:.8rem;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                    {{ money($txn->amount) }}
                                </div>
                                <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                    {{ $isGiven ? 'Given' : 'Collected' }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 bg-white">No transactions yet.</div>
                    @endforelse
                </div>

                {{-- Desktop Table --}}
                <div class="d-none d-lg-block">
                    <div class="table-responsive table-sticky">
                        <table class="table table-hover align-middle mb-0" data-sortable>
                            <thead class="table-light">
                                <tr>
                                    <th data-col="0">Txn No <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="1">Party <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="2" class="text-center" style="width:72px">Type / Method</th>
                                    <th data-col="3">Date <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="4" class="text-end text-danger">Given <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="5" class="text-end text-success">Collected <span class="sort-icon text-muted small"></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recent as $txn)
                                    @php
                                        $party   = $txn->ledger->customer ?? $txn->ledger->supplier;
                                        $area    = $txn->ledger->customer?->area ?? null;
                                        $isGiven = $txn->transaction_type === 'credit';
                                        $avatarBg = $isGiven ? '#dc2626' : '#16a34a';
                                        $typeIcon  = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                                        $typeColor = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
                                        $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                                    @endphp
                                    <tr>
                                        <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar avatar-sm" style="background:{{ $avatarBg }};flex-shrink:0">
                                                    {{ strtoupper(substr(party_name($party), 0, 1)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        @if($area)
                                                            <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                                                        @endif
                                                        <span class="fw-semibold text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                                                    </div>
                                                    <div class="text-muted" style="font-size:.72em;line-height:1.4">{{ $txn->created_at->diffForHumans() }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center" style="white-space:nowrap">
                                            <i class="bi {{ $typeIcon }} {{ $typeColor }}" style="font-size:1.1em" title="{{ ucfirst($txn->transaction_type) }}"></i>
                                            <i class="bi {{ $methodIcon }} text-muted ms-1" style="font-size:.95em" title="{{ ucfirst($txn->payment_method) }}"></i>
                                        </td>
                                        <td class="small text-muted" data-sort-val="{{ $txn->transaction_date->format('Y-m-d') }}">{{ $txn->transaction_date->format('d M Y') }}</td>
                                        <td class="text-end fw-semibold text-danger" data-sort-val="{{ $isGiven ? $txn->amount : 0 }}">
                                            {{ $isGiven ? money($txn->amount) : '—' }}
                                        </td>
                                        <td class="text-end fw-semibold text-success">
                                            {{ !$isGiven ? money($txn->amount) : '—' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="table-responsive table-sticky">
                    <table class="table table-hover align-middle mb-0" data-sortable>
                        <thead class="table-light">
                            <tr>
                                <th data-col="0">Txn No <span class="sort-icon text-muted small"></span></th>
                                <th data-col="1">Party <span class="sort-icon text-muted small"></span></th>
                                <th data-col="2" class="text-center" style="width:72px">Type / Method</th>
                                <th data-col="3">Date <span class="sort-icon text-muted small"></span></th>
                                <th data-col="4" class="text-end text-danger">Given <span class="sort-icon text-muted small"></span></th>
                                <th data-col="5" class="text-end text-success">Collected <span class="sort-icon text-muted small"></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recent as $txn)
                                @php
                                    $party   = $txn->ledger->customer ?? $txn->ledger->supplier;
                                    $area    = $txn->ledger->customer?->area ?? null;
                                    $isGiven = $txn->transaction_type === 'credit';
                                    $avatarBg = $isGiven ? '#dc2626' : '#16a34a';
                                    $typeIcon  = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                                    $typeColor = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
                                    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                                @endphp
                                <tr>
                                    <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar avatar-sm" style="background:{{ $avatarBg }};flex-shrink:0">
                                                {{ strtoupper(substr(party_name($party), 0, 1)) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    @if($area)
                                                        <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                                                    @endif
                                                    <span class="fw-semibold text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                                                </div>
                                                <div class="text-muted" style="font-size:.72em;line-height:1.4">{{ $txn->created_at->diffForHumans() }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center" style="white-space:nowrap">
                                        <i class="bi {{ $typeIcon }} {{ $typeColor }}" style="font-size:1.1em" title="{{ ucfirst($txn->transaction_type) }}"></i>
                                        <i class="bi {{ $methodIcon }} text-muted ms-1" style="font-size:.95em" title="{{ ucfirst($txn->payment_method) }}"></i>
                                    </td>
                                    <td class="small text-muted" data-sort-val="{{ $txn->transaction_date->format('Y-m-d') }}">{{ $txn->transaction_date->format('d M Y') }}</td>
                                    <td class="text-end fw-semibold text-danger" data-sort-val="{{ $isGiven ? $txn->amount : 0 }}">
                                        {{ $isGiven ? money($txn->amount) : '—' }}
                                    </td>
                                    <td class="text-end fw-semibold text-success">
                                        {{ !$isGiven ? money($txn->amount) : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('monthlyChart');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chart['labels']),
            datasets: [
                { label: 'Credit', data: @json($chart['credit']), backgroundColor: '#ef4444' },
                { label: 'Debit', data: @json($chart['debit']), backgroundColor: '#f59e0b' },
                { label: 'Collection', data: @json($chart['collection']), backgroundColor: '#22c55e' },
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endpush
