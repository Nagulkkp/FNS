@extends('layouts.app')
@section('title', 'Transactions')

@section('content')

<x-page-header title="Transactions" subtitle="All credit, debit and payment entries" icon="bi-receipt">
    <a href="{{ route('transactions.create') }}" class="btn btn-brand btn-sm">
        <i class="bi bi-plus-lg me-1"></i> New Entry
    </a>
</x-page-header>

{{-- ── Compact filter bar ─────────────────────────────────────────────────── --}}
<form method="GET" id="txnFilterForm" class="khata-filter-area mb-3">

    {{-- Search row --}}
    <div class="khata-search-row">
        <div class="input-group input-group-sm flex-grow-1">
            <span class="input-group-text bg-white border-end-0" style="border-radius:.5rem 0 0 .5rem">
                <i class="bi bi-search text-muted"></i>
            </span>
            <input type="text" name="search" value="{{ request('search') }}"
                   class="form-control border-start-0 ps-0"
                   style="border-radius:0 .5rem .5rem 0"
                   placeholder="Search party name…">
        </div>
        <button class="btn btn-brand btn-sm" title="Search"><i class="bi bi-search"></i></button>
        <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
    </div>

    {{-- All filters inline in one row --}}
    <div class="khata-filter-inline mt-2">
        <select name="area_id" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Areas</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>
                    {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                </option>
            @endforeach
        </select>

        <select name="type" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Types</option>
            <option value="credit"  @selected(request('type')==='credit')>Credit</option>
            <option value="debit"   @selected(request('type')==='debit')>Debit</option>
            <option value="payment" @selected(request('type')==='payment')>Payment</option>
        </select>

        <select name="method" class="form-select" onchange="this.form.requestSubmit()">
            <option value="">All Methods</option>
            <option value="cash"   @selected(request('method')==='cash')>Cash</option>
            <option value="upi"    @selected(request('method')==='upi')>UPI</option>
            <option value="bank"   @selected(request('method')==='bank')>Bank</option>
            <option value="card"   @selected(request('method')==='card')>Card</option>
            <option value="cheque" @selected(request('method')==='cheque')>Cheque</option>
        </select>

        <input type="date" name="from" value="{{ request('from') }}"
               class="form-control" style="max-width:140px">
        <input type="date" name="to"   value="{{ request('to') }}"
               class="form-control" style="max-width:140px">

        <label class="form-check d-flex align-items-center gap-1 mb-0" style="white-space:nowrap">
            <input type="checkbox" class="form-check-input mt-0" name="show_inactive" value="1"
                   onchange="this.form.requestSubmit()" @checked(request()->boolean('show_inactive'))>
            <span class="small text-muted">Inactive only</span>
        </label>

        <button class="btn btn-brand btn-sm ms-auto" style="border-radius:20px;padding:.2rem .75rem">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
    </div>
</form>

@php
    // Group the current page of transactions by transaction date (rows are already
    // ordered date-desc, id-desc — so each date forms a contiguous block).
    $dailyGroups = collect($transactions->items())
        ->groupBy(fn ($t) => $t->transaction_date->toDateString());
@endphp

@if(($appSetting->mobile_layout ?? 'app') === 'app')
    {{-- ── Mobile card layout ──────────────────────────────────────────── --}}
    <div class="d-lg-none khata-list-wrap">
        @if($transactions->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-receipt text-muted" style="font-size:2.5rem;opacity:.3"></i>
                <p class="text-muted mt-2 mb-0 small">No transactions found.</p>
            </div>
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
                        $party    = $txn->ledger->customer ?? $txn->ledger->supplier;
                        $area     = $txn->ledger->customer?->area ?? null;
                        $isGiven  = $txn->transaction_type === 'credit';
                        $avatarBg = $isGiven ? '#dc2626' : '#16a34a';
                        $balance    = isset($party->current_balance) ? (float)$party->current_balance : null;
                        $hasMissing = $party?->has_missing_amount ?? false;
                        if ($hasMissing) {
                            $signalClass = 'txn-signal-overdue'; $signalIcon = 'bi-exclamation-triangle-fill'; $signalText = 'Missing';
                        } elseif ($balance === null) {
                            $signalClass = ''; $signalIcon = ''; $signalText = '';
                        } elseif ($balance > 0) {
                            $signalClass = 'txn-signal-pending'; $signalIcon = 'bi-clock-fill'; $signalText = money($balance);
                        } elseif ($balance < 0) {
                            $signalClass = 'txn-signal-negative'; $signalIcon = 'bi-arrow-return-left'; $signalText = money(abs($balance));
                        } else {
                            $signalClass = 'txn-signal-settled'; $signalIcon = 'bi-check-circle-fill'; $signalText = 'Settled';
                        }
                        $typeIcon   = $isGiven ? 'bi-arrow-up-right-circle-fill' : ($txn->transaction_type === 'payment' ? 'bi-arrow-down-left-circle-fill' : 'bi-dash-circle-fill');
                        $typeColor  = $isGiven ? 'text-danger' : ($txn->transaction_type === 'payment' ? 'text-success' : 'text-warning');
                        $methodIcon = match($txn->payment_method) { 'upi' => 'bi-qr-code-scan', 'bank' => 'bi-bank', 'card' => 'bi-credit-card-fill', 'cheque' => 'bi-file-earmark-text-fill', default => 'bi-cash-coin' };
                    @endphp
                    <div class="khata-item bg-white">
                        @include('components.party-avatar', ['party' => $party, 'bg' => $avatarBg, 'size' => 'sm'])
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                @if($area)
                                    <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $area->code }}</span>
                                @endif
                                <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($party) }}</span>
                            </div>
                            <div class="mt-1 d-flex align-items-center gap-2 flex-wrap" style="font-size:.72rem;color:#9ca3af">
                                <i class="bi {{ $typeIcon }} {{ $typeColor }}"></i>
                                <i class="bi {{ $methodIcon }}"></i>
                                <span>{{ $txn->transaction_no }} · {{ $txn->created_at->diffForHumans() }}</span>
                                @if($txn->ledger->is_loan)
                                    @php $entryLoanBal = $loanBalanceMap[$txn->id] ?? $txn->ledger->remaining; @endphp
                                    <span>· <span class="text-muted">bal</span> <span class="fw-semibold {{ $entryLoanBal <= 0.009 ? 'text-success' : 'text-danger' }}">{{ money($entryLoanBal) }}</span></span>
                                @endif
                            </div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-semibold" style="font-size:.8rem;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                {{ money($txn->amount) }}
                            </div>
                            <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $isGiven ? '#dc2626' : '#16a34a' }}">
                                {{ $isGiven ? 'Given' : 'Collected' }}
                            </div>
                            @if($signalText)
                                <span class="txn-signal {{ $signalClass }} mt-1">
                                    <i class="bi {{ $signalIcon }}" style="font-size:.65rem"></i>
                                    {{ $signalText }}
                                </span>
                            @endif
                            <div class="d-flex gap-1 mt-1 justify-content-end">
                                <a href="{{ route('transactions.edit', $txn) }}" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                                      onsubmit="return confirm('{{ $txn->is_active ? 'Mark this transaction inactive? It will be excluded from balances.' : 'Reactivate this transaction? It will be included in balances again.' }}')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm py-0 px-1 {{ $txn->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}"
                                            title="{{ $txn->is_active ? 'Mark inactive' : 'Reactivate' }}">
                                        <i class="bi {{ $txn->is_active ? 'bi-pause-circle' : 'bi-arrow-counterclockwise' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                      onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endforeach
        @endif
    </div>

    {{-- ── Desktop table ──────────────────────────────────────────────── --}}
    <div class="d-none d-lg-block card">
        <div class="table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:220px">Party</th>
                        <th class="text-center" style="width:110px">Signals</th>
                        <th class="text-end text-danger" style="width:130px">Given</th>
                        <th class="text-end text-success" style="width:130px">Collected</th>
                        <th class="text-end" style="width:90px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if($transactions->isEmpty())
                        <tr><td colspan="5" class="text-center text-muted py-4">No transactions found.</td></tr>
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

@else
    {{-- ── Always-table layout ─────────────────────────────────────────── --}}
    <div class="card">
        <div class="table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:220px">Party</th>
                        <th class="text-center" style="width:110px">Signals</th>
                        <th class="text-end text-danger" style="width:130px">Given</th>
                        <th class="text-end text-success" style="width:130px">Collected</th>
                        <th class="text-end" style="width:90px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if($transactions->isEmpty())
                        <tr><td colspan="5" class="text-center text-muted py-4">No transactions found.</td></tr>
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
@endif

<x-pagination :paginator="$transactions" label="transactions" />

@endsection
