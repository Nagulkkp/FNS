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
        $report['period'] === 'custom' ? 'custom' : null,
    ])->filter()->count();
@endphp
<form method="GET" id="reportFilterForm"
      x-data="{ open: false, period: @js($report['period']) }"
      @keydown.escape.window="open = false"
      class="khata-filter-area mb-3 compact-filter-popover">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <select name="period" x-model="period" class="form-select form-select-sm" style="width:140px;height:40px"
                @change="if (period !== 'custom') $el.form.requestSubmit(); else open = true;">
            @foreach(['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly','custom'=>'Custom Range'] as $val=>$label)
                <option value="{{ $val }}" @selected($report['period']===$val)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="button" @click="open = !open"
                class="btn btn-soft btn-sm d-inline-flex align-items-center gap-1" style="height:40px">
            <i class="bi bi-sliders"></i>
            <span>Filters</span>
            @if($repFilterCount > 0)
                <span class="badge rounded-pill bg-success">{{ $repFilterCount }}</span>
            @endif
        </button>

        <button class="btn btn-brand btn-sm" style="height:40px">
            <i class="bi bi-funnel me-1"></i>Generate
        </button>
        <a href="{{ route('reports.index') }}" class="btn btn-soft btn-sm" title="Clear" style="height:40px">
            <i class="bi bi-x-lg"></i>
        </a>

        <div class="ms-auto d-flex gap-2" data-no-pjax>
            <a href="{{ route('reports.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" style="height:40px">
                <i class="bi bi-file-pdf"></i> <span class="d-none d-sm-inline">PDF</span>
            </a>
            <a href="{{ route('reports.excel', request()->query()) }}" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1" style="height:40px">
                <i class="bi bi-file-excel"></i> <span class="d-none d-sm-inline">Excel</span>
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
    <x-summary-tile :value="money($report['credit_total'])"     label="Credit Total"     tone="danger"  icon="bi-arrow-up-circle" />
    <x-summary-tile :value="money($report['debit_total'])"      label="Debit Total"      tone="warning" icon="bi-arrow-down-circle" />
    <x-summary-tile :value="money($report['collection_total'])" label="Collection Total" tone="success" icon="bi-cash-coin" />
    <x-summary-tile :value="money($report['balance_total'])"    label="Balance Total"    tone="brand"   icon="bi-wallet2" />
</div>

{{-- You'll Give / You'll Get / Net --}}
<x-money-summary
    :debit="$youllGive"
    :credit="$youllGet"
    :net="$youllGive - $youllGet"
    title="Balances Overview"
    subtitle="— for the selected period"
    debitLabel="You'll Give"
    creditLabel="You'll Get"
    netLabel="Net Position"
    class="mb-3" />

@php
    $dailyGroups     = $report['transactions']->groupBy(fn($t) => $t->transaction_date->toDateString());
    $entryBalanceMap = $report['entry_balance_map'] ?? [];
@endphp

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
                                $dayCredit  = (float)$dayTxns->where('transaction_type', 'credit')->sum('amount');
                                $dayPayment = (float)$dayTxns->where('transaction_type', 'payment')->sum('amount');
                                $dayDebit   = (float)$dayTxns->where('transaction_type', 'debit')->sum('amount');
                                $dayNet     = $dayCredit - $dayPayment - $dayDebit;
                            @endphp
                            <div class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom" style="background:#f8fafc">
                                <span class="small fw-bold text-dark">
                                    {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                                    <span class="ms-1 fw-semibold {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:0.85em">
                                        {{ $dayNet >= 0 ? '▲ '.money($dayNet).' pending' : '▼ '.money(abs($dayNet)).' surplus' }}
                                    </span>
                                </span>
                                <div class="d-flex gap-3" style="font-size:0.75em">
                                    @if($dayCredit > 0)<span class="text-danger">↑ {{ money($dayCredit) }}</span>@endif
                                    @if(($dayPayment + $dayDebit) > 0)<span class="text-success">↓ {{ money($dayPayment + $dayDebit) }}</span>@endif
                                </div>
                            </div>
                            @foreach($dayTxns as $txn)
                                @php
                                    $party     = $txn->ledger->customer ?? $txn->ledger->supplier;
                                    $area      = $txn->ledger->customer?->area ?? null;
                                    $isGiven   = $txn->transaction_type === 'credit';
                                    $avatarBg  = $isGiven ? '#dc2626' : '#16a34a';
                                    $typeIcon  = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                                    $typeColor = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
                                    $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                                    $entryBal  = $entryBalanceMap[$txn->id] ?? null;
                                @endphp
                                <div class="khata-item bg-white">
                                    @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            @if($area)
                                                <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                                            @endif
                                            @if($txn->ledger->customer_id)
                                                <a href="{{ route('customers.show', $txn->ledger->customer_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                                            @elseif($txn->ledger->supplier_id)
                                                <a href="{{ route('suppliers.show', $txn->ledger->supplier_id) }}" class="fw-semibold text-dark text-decoration-none text-truncate" style="font-size:.875rem">{{ party_name($party) }}</a>
                                            @else
                                                <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 d-flex align-items-center gap-2 flex-wrap" style="font-size:.72rem;color:#9ca3af">
                                            <i class="bi {{ $typeIcon }} {{ $typeColor }}"></i>
                                            <i class="bi {{ $methodIcon }}"></i>
                                            <span>{{ $txn->created_at->diffForHumans() }}</span>
                                            @if($txn->ledger->is_loan)
                                                @php $entryLoanBal = $entryBal ?? $txn->ledger->remaining; @endphp
                                                <span>· <span class="text-muted">bal</span> <span class="fw-semibold {{ $entryLoanBal <= 0.009 ? 'text-success' : 'text-danger' }}">{{ money($entryLoanBal) }}</span></span>
                                            @endif
                                        </div>
                                        <div style="font-size:.7rem;color:#9ca3af">{{ $txn->transaction_no }}</div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <div class="fw-semibold" style="font-size:.8rem;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                            {{ money($txn->amount) }}
                                        </div>
                                        <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                            {{ $isGiven ? 'Given' : 'Collected' }}
                                        </div>
                                        <x-txn-signal :txn="$txn" :entry-balance="$entryBal" class="mt-1" />
                                        <div class="d-flex gap-1 mt-2 justify-content-end">
                                            <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => request()->fullUrl()]) }}" class="btn-pill btn-pill--icon btn-pill--blue" title="Edit">
                                                <x-lucide name="pencil" size="16" />
                                            </a>
                                            <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                                                  onsubmit="return confirm('Mark this transaction inactive? It will be excluded from balances.')">
                                                @csrf @method('PATCH')
                                                <button class="btn-pill btn-pill--icon btn-pill--amber" title="Mark inactive">
                                                    <x-lucide name="pause" size="16" />
                                                </button>
                                            </form>
                                            <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                                  onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
                                                @csrf @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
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
            </div>

            {{-- ── Desktop Table (>= 768px) ── --}}
            <div class="d-none d-md-block">
                <div class="table-responsive table-sticky table-sticky-page">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width:200px">Party</th>
                                <th class="text-center" style="width:100px">Signals</th>
                                <th class="text-end text-danger" style="width:120px">Given</th>
                                <th class="text-end text-success" style="width:120px">Collected</th>
                                <th class="text-end" style="width:90px">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($report['transactions']->isEmpty())
                                <tr><td colspan="5" class="text-center text-muted py-4">No transactions in this period.</td></tr>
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
