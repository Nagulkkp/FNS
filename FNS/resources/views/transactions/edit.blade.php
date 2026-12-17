@extends('layouts.app')
@section('title', 'Edit Transaction')

@section('content')
    @php
        $party = $transaction->ledger->customer ?? $transaction->ledger->supplier;
        $backUrl = safe_return_url(route('transactions.index'));
        $isLoanDisbursal = $transaction->ledger?->is_loan && $transaction->transaction_type === 'credit';
        $loan = $isLoanDisbursal ? $transaction->ledger : null;
    @endphp
    <x-page-header title="Edit {{ $transaction->transaction_no }}"
                   subtitle="Party: {{ party_name($party) }} ({{ ucfirst($transaction->ledger->ledger_type) }})"
                   icon="bi-pencil-square">
        @if($loan)
            <a href="{{ route('loans.edit', $loan) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-cash-stack me-1"></i> Edit Full Loan ({{ $loan->ledger_no }})
            </a>
        @endif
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

                    @if($loan)
                        <input type="hidden" name="loan_fields_present" value="1">
                        <div class="col-12">
                            <div class="p-3 rounded-3 border" style="background:#fffbeb;border-color:#fde68a !important">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <span class="fw-bold small text-dark">
                                        <i class="bi bi-gift-fill text-warning me-1"></i>
                                        Loan Principal, Discount &amp; Referral Bonus ({{ $loan->ledger_no }})
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">Excluded from loan balance</span>
                                    </span>
                                    <a href="{{ route('loans.edit', $loan) }}" class="small text-decoration-none fw-semibold">
                                        Open Full Loan Editor <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Actual Principal ({{ currency_symbol() }})</label>
                                        <input type="number" step="0.01" min="0" name="principal_amount"
                                               value="{{ old('principal_amount', (float) ($loan->principal_amount ?? 0) > 0 ? number_format($loan->principal_amount, 2, '.', '') : '') }}"
                                               class="form-control @error('principal_amount') is-invalid @enderror"
                                               placeholder="Auto 80% if blank">
                                        @error('principal_amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Customer Discount ({{ currency_symbol() }})</label>
                                        <input type="number" step="0.01" min="0" name="discount_amount"
                                               value="{{ old('discount_amount', (float) ($loan->discount_amount ?? 0) > 0 ? number_format($loan->discount_amount, 2, '.', '') : '') }}"
                                               class="form-control @error('discount_amount') is-invalid @enderror" placeholder="0.00">
                                        @error('discount_amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Referral Bonus ({{ currency_symbol() }})</label>
                                        <input type="number" step="0.01" min="0" name="referral_bonus"
                                               value="{{ old('referral_bonus', (float) ($loan->referral_bonus ?? 0) > 0 ? number_format($loan->referral_bonus, 2, '.', '') : '') }}"
                                               class="form-control @error('referral_bonus') is-invalid @enderror" placeholder="0.00">
                                        @error('referral_bonus') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold">Referred By (Customer)</label>
                                        <select name="referral_customer_id"
                                                class="form-select @error('referral_customer_id') is-invalid @enderror">
                                            <option value="">Search &amp; select referrer…</option>
                                            @foreach($referrerCustomers ?? collect() as $rc)
                                                <option value="{{ $rc->id }}" @selected(old('referral_customer_id', $loan->referral_customer_id) == $rc->id)>
                                                    {{ party_name($rc) }} ({{ $rc->customer_code }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('referral_customer_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Discount / Referral Note</label>
                                        <input type="text" name="incentive_note"
                                               value="{{ old('incentive_note', $loan->incentive_note) }}"
                                               class="form-control @error('incentive_note') is-invalid @enderror" placeholder="Optional remark">
                                        @error('incentive_note') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand">Update Transaction</button>
                    <a href="{{ $backUrl }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
