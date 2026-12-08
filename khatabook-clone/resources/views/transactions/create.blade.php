@extends('layouts.app')
@section('title', 'New Transaction')

@section('content')
    <x-page-header title="Record Transaction" icon="bi-plus-circle">
        <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Transactions
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('transactions.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Party Type <span class="text-danger">*</span></label>
                        <select name="ledger_type" id="ledgerType" class="form-select" required>
                            <option value="customer" @selected(old('ledger_type', $presetCustomer ? 'customer' : ($presetSupplier ? 'supplier' : 'customer'))==='customer')>Customer</option>
                            <option value="supplier" @selected(old('ledger_type', $presetSupplier ? 'supplier' : '')==='supplier')>Supplier</option>
                        </select>
                    </div>
                    <div class="col-md-8" id="customerWrap">
                        <label class="form-label">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select">
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $presetCustomer)==$c->id)>{{ $c->name }} ({{ $c->customer_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8 d-none" id="supplierWrap">
                        <label class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" class="form-select">
                            <option value="">Select supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" @selected(old('supplier_id', $presetSupplier)==$s->id)>{{ $s->name }} ({{ $s->supplier_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Transaction Type <span class="text-danger">*</span></label>
                        <select name="transaction_type" class="form-select" required>
                            <option value="credit" @selected(old('transaction_type', $presetType)==='credit')>Credit (You Gave)</option>
                            <option value="debit" @selected(old('transaction_type', $presetType)==='debit')>Debit (Adjustment)</option>
                            <option value="payment" @selected(old('transaction_type', $presetType)==='payment')>Payment (You Got)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            @foreach(['cash','upi','bank','card','cheque'] as $m)
                                <option value="{{ $m }}" @selected(old('payment_method','cash')===$m)>{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date <span class="text-danger">*</span></label>
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="form-control @error('transaction_date') is-invalid @enderror" required>
                        @error('transaction_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Note</label>
                        <input type="text" name="note" value="{{ old('note') }}" class="form-control" placeholder="Optional note">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand">Save Transaction</button>
                    <a href="{{ route('transactions.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const typeSel = document.getElementById('ledgerType');
    function toggleParty() {
        const isCustomer = typeSel.value === 'customer';
        document.getElementById('customerWrap').classList.toggle('d-none', !isCustomer);
        document.getElementById('supplierWrap').classList.toggle('d-none', isCustomer);
    }
    typeSel.addEventListener('change', toggleParty);
    toggleParty();
</script>
@endpush
