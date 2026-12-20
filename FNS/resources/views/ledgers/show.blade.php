@extends('layouts.app')
@section('title', 'Ledger Statement — ' . $ledger->ledger_no)

@push('styles')
<style>
@media print {
    .sidebar, .topbar, .bottom-nav, .no-print, .page-header__actions { display: none !important; }
    .main-area { margin-left: 0 !important; padding: 0 !important; }
    .card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }
}
</style>
@endpush

@section('content')
    @php
        $party = $ledger->customer ?? $ledger->supplier;
        $partyRoute = $ledger->customer_id
            ? route('customers.show', $ledger->customer_id)
            : ($ledger->supplier_id ? route('suppliers.show', $ledger->supplier_id) : null);
        $rawPhone = $party?->phone ? preg_replace('/\D+/', '', $party->phone) : '';
        $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
        $waPhone  = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
        $waText   = rawurlencode("Hello " . ($party?->name ?? '') . ", your statement ({$ledger->ledger_no}) outstanding balance is " . money($ledger->balance_amount) . ". Thank you — " . app_setting('company_name', 'FNS'));
        $isDesc   = request('order') === 'desc';
    @endphp

    @php $ledgerShowBack = safe_return_url(route('ledgers.index')); @endphp
    <x-page-header title="Ledger Statement" :subtitle="$ledger->ledger_no . ' · ' . ucfirst($ledger->ledger_type) . ($ledger->is_loan ? ' Loan' : ' Ledger')" icon="bi-journal-text">
        <a href="{{ $ledgerShowBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('ledgers.index') }}">
            <i class="bi bi-arrow-left me-1"></i> {{ request()->query('return_to') ? 'Back' : 'Back to Ledgers' }}
        </a>
        @if($partyRoute)
            <a href="{{ $partyRoute }}" class="btn btn-soft btn-sm">
                <i class="bi {{ $ledger->customer_id ? 'bi-person' : 'bi-truck' }} me-1"></i> {{ ucfirst($ledger->ledger_type) }} Profile
            </a>
        @endif
        @if($ledger->is_loan)
            <a href="{{ route('loans.show', $ledger) }}" class="btn btn-soft btn-sm">
                <i class="bi bi-cash-stack me-1"></i> Loan Details
            </a>
        @endif
        <a href="{{ route('transactions.create', ['ledger_id' => $ledger->id, 'type' => $ledger->is_loan ? 'payment' : 'credit', 'redirect_to' => route('ledgers.show', $ledger)]) }}"
           class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Entry
        </a>
        @if($hasPhone && $ledger->balance_amount > 0.009)
            <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="external"
               class="btn btn-outline-success btn-sm" data-no-pjax title="Send balance via WhatsApp">
                <i class="bi bi-whatsapp"></i>
            </a>
        @endif
        <button type="button" class="btn btn-soft btn-sm" onclick="window.print()" title="Print Statement">
            <i class="bi bi-printer"></i>
        </button>
        <form action="{{ route('ledgers.destroy', $ledger) }}" method="POST" class="d-inline m-0"
              onsubmit="return confirm('Delete ledger {{ $ledger->ledger_no }} and all its transactions? Party balance will be recalculated.')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm" title="Delete Ledger">
                <i class="bi bi-trash3"></i>
            </button>
        </form>
    </x-page-header>

    {{-- Party banner --}}
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0">
                    @if($partyRoute)
                        <a href="{{ $partyRoute }}" class="text-dark text-decoration-none">{{ party_name($party, 'Unassigned') }}</a>
                    @else
                        {{ party_name($party, 'Unassigned') }}
                    @endif
                </h5>
                <span class="small text-muted">
                    {{ $ledger->ledger_no }} &middot; {{ ucfirst($ledger->ledger_type) }}{{ $ledger->is_loan ? ' Loan (' . ucfirst($ledger->collection_type ?? 'daily') . ')' : ' ledger' }}
                    @if($ledger->remarks) &middot; {{ $ledger->remarks }} @endif
                </span>
            </div>
            <div class="text-end">
                <div class="small text-muted">Outstanding balance</div>
                <div class="h4 fw-bold mb-0 {{ $ledger->balance_amount > 0 ? 'text-debit' : 'text-credit' }}">{{ money($ledger->balance_amount) }}</div>
            </div>
        </div>
    </div>

    {{-- Summary tiles --}}
    <div class="summary-grid summary-grid--sm mb-3">
        <x-summary-tile :value="money($ledger->total_amount)" label="Total Credit / Given" tone="danger" icon="bi-arrow-up-circle" />
        <x-summary-tile :value="money($ledger->paid_amount)" label="Paid / Collected" tone="success" icon="bi-cash-coin" />
        <x-summary-tile :value="money($ledger->balance_amount)" label="Balance" :tone="$ledger->balance_amount > 0.009 ? 'danger' : 'success'" icon="bi-wallet2" />
        <x-summary-tile :value="ucfirst($ledger->status_label)" label="Status" :tone="$ledger->status === 'completed' ? 'success' : ($ledger->status === 'inactive' ? 'muted' : 'blue')" icon="bi-flag" />
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h6 class="fw-bold mb-0">Running Statement <span class="badge-soft badge-soft--brand ms-1">{{ $statement->count() }}</span></h6>
                <div class="d-flex gap-2 align-items-center no-print">
                    <a href="{{ request()->fullUrlWithQuery(['order' => $isDesc ? 'asc' : 'desc']) }}" class="btn btn-soft btn-sm">
                        <i class="bi {{ $isDesc ? 'bi-sort-numeric-down' : 'bi-sort-numeric-up' }} me-1"></i>
                        {{ $isDesc ? 'Newest First' : 'Oldest First' }}
                    </a>
                    @if($inactiveCount > 0)
                        <a href="{{ request()->fullUrlWithQuery(['show_inactive' => $showInactive ? null : 1]) }}"
                           class="btn btn-sm {{ $showInactive ? 'btn-warning' : 'btn-soft' }}">
                            <i class="bi bi-archive me-1"></i>{{ $showInactive ? 'Hide Inactive' : "Show Inactive ({$inactiveCount})" }}
                        </a>
                    @endif
                </div>
            </div>

            @if(($appSetting->mobile_layout ?? 'app') === 'app')
                {{-- Mobile App Card Layout --}}
                <div class="d-lg-none">
                    <div class="customer-card-list rounded-2 overflow-hidden border">
                        @forelse($statement as $txn)
                            <div @class(['px-3 py-2 border-bottom customer-card-item', 'bg-white' => $txn->is_active, 'table-warning-subtle' => ! $txn->is_active])>
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}" style="font-size:.62rem">{{ ucfirst($txn->transaction_type) }}</span>
                                            <span class="text-muted tabular-nums" style="font-size:.72rem">{{ $txn->transaction_no }}</span>
                                            @unless($txn->is_active)
                                                <span class="badge-soft badge-soft--muted" style="font-size:.58rem">Inactive</span>
                                            @endunless
                                        </div>
                                        <div class="text-muted tabular-nums" style="font-size:.72rem">{{ $txn->transaction_date->format('d M Y') }} · <span class="text-uppercase">{{ $txn->payment_method }}</span></div>
                                        @if($txn->note)
                                            <div class="small text-muted text-truncate" style="font-size:.7rem">{{ $txn->note }}</div>
                                        @endif
                                    </div>
                                    <div class="text-end flex-shrink-0 tabular-nums">
                                        <div class="fw-bold {{ $txn->transaction_type === 'credit' ? 'text-danger' : 'text-success' }}" style="font-size:.9rem">
                                            {{ money($txn->amount) }}
                                        </div>
                                        <div class="text-muted" style="font-size:.68rem">Bal: <strong class="text-dark">{{ $txn->running_balance !== null ? money($txn->running_balance) : '—' }}</strong></div>
                                    </div>
                                </div>
                                <div class="mob-card-footer no-print">
                                    <div class="mob-card-meta small text-muted">{{ $txn->transaction_type === 'credit' ? 'Credit entry' : 'Payment / Debit' }}</div>
                                    <div class="mob-card-actions">
                                        @include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => route('ledgers.show', $ledger), 'compact' => true])
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4 bg-white">No transactions in this ledger.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Desktop Table --}}
                <div class="d-none d-lg-block">
                    <div class="table-responsive table-sticky">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th>Note</th><th class="text-end">Credit</th><th class="text-end">Debit/Paid</th><th class="text-end">Balance</th><th class="text-end no-print">Actions</th></tr>
                            </thead>
                            <tbody>
                                @forelse($statement as $txn)
                                    <tr @class(['table-warning-subtle' => ! $txn->is_active])>
                                        <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                                        <td class="small text-muted">
                                            {{ $txn->transaction_no }}
                                            @unless($txn->is_active)
                                                <span class="badge-soft badge-soft--muted ms-1" style="font-size:.6rem">Inactive</span>
                                            @endunless
                                        </td>
                                        <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                        <td class="small text-uppercase">{{ $txn->payment_method }}</td>
                                        <td class="small text-muted">{{ $txn->note ?? '—' }}</td>
                                        <td class="text-end">{{ $txn->transaction_type === 'credit' ? money($txn->amount) : '—' }}</td>
                                        <td class="text-end">{{ $txn->transaction_type !== 'credit' ? money($txn->amount) : '—' }}</td>
                                        <td class="text-end fw-semibold">{{ $txn->running_balance !== null ? money($txn->running_balance) : '—' }}</td>
                                        <td class="no-print">@include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => route('ledgers.show', $ledger)])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="text-center text-muted py-4">No transactions in this ledger.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="table-responsive table-sticky">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th>Note</th><th class="text-end">Credit</th><th class="text-end">Debit/Paid</th><th class="text-end">Balance</th><th class="text-end no-print">Actions</th></tr>
                        </thead>
                        <tbody>
                            @forelse($statement as $txn)
                                <tr @class(['table-warning-subtle' => ! $txn->is_active])>
                                    <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                                    <td class="small text-muted">
                                        {{ $txn->transaction_no }}
                                        @unless($txn->is_active)
                                            <span class="badge-soft badge-soft--muted ms-1" style="font-size:.6rem">Inactive</span>
                                        @endunless
                                    </td>
                                    <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                    <td class="small text-uppercase">{{ $txn->payment_method }}</td>
                                    <td class="small text-muted">{{ $txn->note ?? '—' }}</td>
                                    <td class="text-end">{{ $txn->transaction_type === 'credit' ? money($txn->amount) : '—' }}</td>
                                    <td class="text-end">{{ $txn->transaction_type !== 'credit' ? money($txn->amount) : '—' }}</td>
                                    <td class="text-end fw-semibold">{{ $txn->running_balance !== null ? money($txn->running_balance) : '—' }}</td>
                                    <td class="no-print">@include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => route('ledgers.show', $ledger)])</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">No transactions in this ledger.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
