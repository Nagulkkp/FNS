@extends('layouts.app')
@section('title', 'Edit Transaction')

@section('content')
    @php $party = $transaction->ledger->customer ?? $transaction->ledger->supplier; @endphp
    @php $backUrl = safe_return_url(route('transactions.index')); @endphp
    <x-page-header title="Edit {{ $transaction->transaction_no }}"
                   subtitle="Party: {{ party_name($party) }} ({{ ucfirst($transaction->ledger->ledger_type) }})"
                   icon="bi-pencil-square">
        <a href="{{ $backUrl }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('transactions.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('transactions.update', $transaction) }}" method="POST">
                @csrf @method('PUT')
                <input type="hidden" name="ledger_id" value="{{ $transaction->ledger_id }}">
                <input type="hidden" name="redirect_to" value="{{ $backUrl }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Transaction Type <span class="text-danger">*</span></label>
                        <select name="transaction_type" class="form-select" required>
                            <option value="credit" @selected(old('transaction_type', $transaction->transaction_type)==='credit')>Credit</option>
                            <option value="debit" @selected(old('transaction_type', $transaction->transaction_type)==='debit')>Debit</option>
                            <option value="payment" @selected(old('transaction_type', $transaction->transaction_type)==='payment')>Payment</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $transaction->amount) }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            @foreach(['cash','upi','bank','card','cheque'] as $m)
                                <option value="{{ $m }}" @selected(old('payment_method', $transaction->payment_method)===$m)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', $transaction->transaction_date->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control @error('transaction_date') is-invalid @enderror" required>
                        @error('transaction_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Note</label>
                        <input type="text" name="note" value="{{ old('note', $transaction->note) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="is_active" class="form-select">
                            <option value="1" @selected((int) old('is_active', $transaction->is_active) === 1)>Active</option>
                            <option value="0" @selected((int) old('is_active', $transaction->is_active) === 0)>Inactive (excluded from balances)</option>
                        </select>
                        <div class="form-text">Inactive entries are kept for reference but ignored in all balances and totals.</div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand">Update Transaction</button>
                    <a href="{{ $backUrl }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
