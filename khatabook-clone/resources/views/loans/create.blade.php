@extends('layouts.app')
@section('title', 'New Loan')

@section('content')
    <x-page-header title="New Loan" subtitle="Disburse a loan to a customer" icon="bi-cash-stack">
        <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Collections
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('loans.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $presetCustomer)==$c->id)>{{ $c->name }} ({{ $c->customer_code }})</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Loan Amount Given <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Actual Principal</label>
                        <input type="number" step="0.01" min="0" name="principal" value="{{ old('principal') }}" class="form-control @error('principal') is-invalid @enderror" placeholder="Optional">
                        @error('principal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">For profit reporting only. Customer repays the given amount.</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Collection Type <span class="text-danger">*</span></label>
                        <select name="collection_type" class="form-select" required>
                            <option value="daily"  @selected(old('collection_type','daily')==='daily')>Daily</option>
                            <option value="weekly" @selected(old('collection_type')==='weekly')>Weekly</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Period (days) <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="1000" name="period_days" value="{{ old('period_days', 100) }}" class="form-control @error('period_days') is-invalid @enderror" required>
                        @error('period_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control @error('start_date') is-invalid @enderror" required>
                        @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            @foreach(['cash','upi','bank','card','cheque'] as $m)
                                <option value="{{ $m }}" @selected(old('payment_method','cash')===$m)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Note</label>
                        <input type="text" name="note" value="{{ old('note') }}" class="form-control" placeholder="Optional note">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand"><i class="bi bi-check-lg me-1"></i> Create Loan</button>
                    <a href="{{ route('collections.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
