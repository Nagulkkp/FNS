@extends('layouts.app')
@section('title', 'Loan ' . $loan->ledger_no)

@section('content')
    <x-page-header title="Loan {{ $loan->ledger_no }}" :subtitle="$loan->customer?->name" icon="bi-cash-stack">
        <a href="{{ route('customers.show', $loan->customer_id) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-person me-1"></i> Customer
        </a>
        <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Collections
        </a>
    </x-page-header>

    @php
        $statusColor = $loan->status === 'completed' ? 'success'
            : ($loan->isOverdue() ? 'danger'
            : ($loan->status === 'inactive' ? 'muted' : 'blue'));
    @endphp

    <div class="summary-grid mb-3">
        <x-summary-tile :value="money($loan->loan_amount)" label="Loan Amount" tone="blue" icon="bi-cash-stack" />
        <x-summary-tile :value="money($loan->collected)" label="Collected" tone="success" icon="bi-cash-coin" />
        <x-summary-tile :value="money($loan->remaining)" label="Remaining" tone="danger" icon="bi-wallet2" />
        <x-summary-tile :value="$loan->status_label" label="Status" :tone="$statusColor" icon="bi-flag" />
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row small">
                <div class="col-md-3 mb-2"><span class="text-muted">Type:</span> <strong>{{ ucfirst($loan->collection_type ?? 'daily') }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Period:</span> <strong>{{ $loan->period_days }} days</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Start:</span> <strong>{{ optional($loan->start_date)->format('d M Y') ?? '—' }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Due:</span> <strong>{{ optional($loan->due_date)->format('d M Y') ?? '—' }}</strong></div>
                @if($loan->principal_amount)
                    <div class="col-md-3 mb-2"><span class="text-muted">Principal:</span> <strong>{{ money($loan->principal_amount) }}</strong></div>
                    <div class="col-md-3 mb-2"><span class="text-muted">Profit:</span> <strong>{{ money($loan->loan_amount - $loan->principal_amount) }}</strong></div>
                @endif
            </div>
        </div>
    </div>

    <div class="card" id="collections">
        <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1"></i> Transaction & Collection History</h6>
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Txn No</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Note</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $txn)
                            <tr>
                                <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                                <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                <td class="small">{{ ucfirst($txn->payment_method) }}</td>
                                <td class="small">{{ $txn->note ?? '—' }}</td>
                                <td class="text-end fw-semibold">{{ money($txn->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No transactions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
