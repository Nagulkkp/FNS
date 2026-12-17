@extends('layouts.app')
@section('title', 'Edit Loan — '.$loan->ledger_no)

@section('content')
    @php
        $loanEditFallback = route('customers.show', $loan->customer_id);
        $loanEditBack = safe_return_url($loanEditFallback);
    @endphp
    <x-page-header title="Edit Loan" :subtitle="$loan->ledger_no" icon="bi-pencil-square">
        <a href="{{ $loanEditBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ $loanEditFallback }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">

            {{-- Read-only summary row --}}
            <div class="summary-grid summary-grid--sm mb-4">
                <x-summary-tile :value="$loan->customer->name ?? '—'" label="Customer" tone="muted" icon="bi-person" />
                <x-summary-tile :value="money($loan->total_amount)"  label="Loan Amount" tone="blue"    icon="bi-cash-stack" />
                <x-summary-tile :value="money($loan->paid_amount)"   label="Collected"   tone="success" icon="bi-cash-coin" />
                <x-summary-tile :value="money($loan->balance_amount)" label="Outstanding" :tone="$loan->balance_amount > 0.009 ? 'danger' : 'muted'" icon="bi-wallet2" />
            </div>

            <form action="{{ route('loans.update', $loan) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">

                    {{-- Loan amount --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Loan Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" step="0.01" min="0.01" name="loan_amount"
                                   value="{{ old('loan_amount', $loan->total_amount > 0 ? number_format($loan->total_amount, 2, '.', '') : '') }}"
                                   class="form-control @error('loan_amount') is-invalid @enderror"
                                   placeholder="Enter loan amount" required>
                        </div>
                        @error('loan_amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="form-text">Updating this recalculates outstanding balance &amp; status.</div>
                    </div>

                    {{-- Principal amount --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">
                            Actual Principal
                            <span class="badge bg-warning text-dark ms-1" style="font-size:.65rem">Key for profit</span>
                        </label>
                        @php
                            $suggestedPrincipal = $loan->principal_amount > 0
                                ? $loan->principal_amount
                                : round($loan->total_amount * 0.8, 2);
                        @endphp
                        <div class="input-group">
                            <span class="input-group-text">₹</span>
                            <input type="number" step="0.01" min="0" name="principal_amount"
                                   value="{{ old('principal_amount', number_format($loan->principal_amount > 0 ? $loan->principal_amount : 0, 2, '.', '')) }}"
                                   class="form-control @error('principal_amount') is-invalid @enderror"
                                   placeholder="{{ $suggestedPrincipal }}">
                        </div>
                        @error('principal_amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="form-text">
                            Leave blank or 0 to auto-calculate (80% of loan amount =
                            <strong>{{ money($suggestedPrincipal) }}</strong>).
                        </div>
                    </div>

                    {{-- Collection type --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Collection Type <span class="text-danger">*</span></label>
                        <select name="collection_type" class="form-select">
                            <option value="weekly"  @selected(old('collection_type', $loan->collection_type) === 'weekly')>Weekly (10 installments)</option>
                            <option value="daily"   @selected(old('collection_type', $loan->collection_type) === 'daily')>Daily (100 installments)</option>
                            <option value="monthly" @selected(old('collection_type', $loan->collection_type) === 'monthly')>Monthly (max 6 installments)</option>
                        </select>
                    </div>

                    {{-- Period days --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Period (days) <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="1000" name="period_days"
                               value="{{ old('period_days', $loan->period_days) }}"
                               class="form-control @error('period_days') is-invalid @enderror" required>
                        @error('period_days') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    {{-- Start date --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date"
                               value="{{ old('start_date', $loan->start_date?->toDateString()) }}"
                               class="form-control @error('start_date') is-invalid @enderror" required>
                        @error('start_date') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        <div class="form-text">Due date = start + period days.</div>
                    </div>

                    {{-- Current due date (read-only hint) --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-muted">Current Due Date</label>
                        <input type="text" class="form-control" readonly
                               value="{{ $loan->due_date?->format('d M Y') ?? '—' }}">
                        <div class="form-text">Will be recalculated on save.</div>
                    </div>

                    {{-- Remarks --}}
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Remarks</label>
                        <input type="text" name="remarks"
                               value="{{ old('remarks', $loan->remarks) }}"
                               class="form-control" placeholder="Optional note">
                    </div>

                    {{-- Discount & Referral Bonus --}}
                    <div class="col-12">
                        <div class="p-3 rounded-3 border" style="background:#fffbeb;border-color:#fde68a !important">
                            <div class="fw-bold small text-dark mb-2">
                                <i class="bi bi-gift-fill text-warning me-1"></i>
                                Discount &amp; Referral Bonus
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">Not added to loan</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Customer Discount ({{ currency_symbol() }})</label>
                                    <input type="number" step="0.01" min="0" name="discount_amount"
                                           value="{{ old('discount_amount', (float) $loan->discount_amount > 0 ? number_format($loan->discount_amount, 2, '.', '') : '') }}"
                                           class="form-control @error('discount_amount') is-invalid @enderror" placeholder="0.00">
                                    @error('discount_amount') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Referral Bonus ({{ currency_symbol() }})</label>
                                    <input type="number" step="0.01" min="0" name="referral_bonus" id="editReferralBonusInput"
                                           value="{{ old('referral_bonus', (float) $loan->referral_bonus > 0 ? number_format($loan->referral_bonus, 2, '.', '') : '') }}"
                                           class="form-control @error('referral_bonus') is-invalid @enderror" placeholder="0.00">
                                    @error('referral_bonus') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Referred By (Customer)</label>
                                    <select name="referral_customer_id" id="editReferralCustomerSelect"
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
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Discount / Referral Note</label>
                                    <input type="text" name="incentive_note"
                                           value="{{ old('incentive_note', $loan->incentive_note) }}"
                                           class="form-control @error('incentive_note') is-invalid @enderror" placeholder="Optional remark">
                                    @error('incentive_note') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2 flex-wrap align-items-center">
                    <button class="btn btn-brand">
                        <i class="bi bi-check-lg me-1"></i> Save Changes
                    </button>
                    <a href="{{ route('customers.show', $loan->customer_id) }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
            <div class="mt-3 pt-3 border-top d-flex justify-content-end">
                <form action="{{ route('loans.destroy', $loan) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Delete loan {{ $loan->ledger_no }}? All its transactions, discount & referral bonus will be deleted permanently.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash3 me-1"></i> Delete Loan
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
