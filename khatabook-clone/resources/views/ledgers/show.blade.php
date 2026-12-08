@extends('layouts.app')
@section('title', 'Ledger Statement')

@section('content')
    @php $party = $ledger->customer ?? $ledger->supplier; @endphp
    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-0">{{ party_name($party, 'Unassigned') }}</h5>
                <span class="small text-muted">{{ $ledger->ledger_no }} &middot; {{ ucfirst($ledger->ledger_type) }} ledger</span>
            </div>
            <div class="text-end">
                <div class="small text-muted">Outstanding balance</div>
                <div class="h4 fw-bold mb-0 {{ $ledger->balance_amount > 0 ? 'text-debit' : 'text-credit' }}">{{ money($ledger->balance_amount) }}</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h6 class="fw-bold mb-3">Running Statement</h6>

            @if(($appSetting->mobile_layout ?? 'app') === 'app')
                {{-- Mobile App Card Layout --}}
                <div class="d-lg-none">
                    <div class="customer-card-list rounded-2 overflow-hidden border">
                        @forelse($statement as $txn)
                            <div class="d-flex align-items-start gap-3 px-3 py-3 border-bottom customer-card-item bg-white">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span>
                                        <span class="small text-muted">{{ $txn->transaction_no }}</span>
                                    </div>
                                    <div class="small text-muted">{{ $txn->transaction_date->format('d M Y') }} · <span class="text-uppercase">{{ $txn->payment_method }}</span></div>
                                    <div class="small mt-1">
                                        @if($txn->transaction_type === 'credit')
                                            <span class="text-danger">Credit: {{ money($txn->amount) }}</span>
                                        @else
                                            <span class="text-success">Paid: {{ money($txn->amount) }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="small text-muted">Balance</div>
                                    <div class="fw-semibold">{{ money($txn->running_balance) }}</div>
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
                                <tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th class="text-end">Credit</th><th class="text-end">Debit/Paid</th><th class="text-end">Balance</th></tr>
                            </thead>
                            <tbody>
                                @forelse($statement as $txn)
                                    <tr>
                                        <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                                        <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                        <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                        <td class="small text-uppercase">{{ $txn->payment_method }}</td>
                                        <td class="text-end">{{ $txn->transaction_type === 'credit' ? money($txn->amount) : '—' }}</td>
                                        <td class="text-end">{{ $txn->transaction_type !== 'credit' ? money($txn->amount) : '—' }}</td>
                                        <td class="text-end fw-semibold">{{ money($txn->running_balance) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">No transactions in this ledger.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="table-responsive table-sticky">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th class="text-end">Credit</th><th class="text-end">Debit/Paid</th><th class="text-end">Balance</th></tr>
                        </thead>
                        <tbody>
                            @forelse($statement as $txn)
                                <tr>
                                    <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                                    <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                    <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                    <td class="small text-uppercase">{{ $txn->payment_method }}</td>
                                    <td class="text-end">{{ $txn->transaction_type === 'credit' ? money($txn->amount) : '—' }}</td>
                                    <td class="text-end">{{ $txn->transaction_type !== 'credit' ? money($txn->amount) : '—' }}</td>
                                    <td class="text-end fw-semibold">{{ money($txn->running_balance) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">No transactions in this ledger.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
