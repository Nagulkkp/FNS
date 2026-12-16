@extends('layouts.app')
@section('title', 'Create Ledger')

@section('content')
    @php $ledgerCreateBack = safe_return_url(route('ledgers.index')); @endphp
    <x-page-header title="New Ledger" icon="bi-journal-plus">
        <a href="{{ $ledgerCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('ledgers.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back to Ledgers
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('ledgers.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Ledger Type <span class="text-danger">*</span></label>
                        <select name="ledger_type" id="ledgerType" class="form-select" required>
                            <option value="customer" @selected(old('ledger_type')==='customer')>Customer</option>
                            <option value="supplier" @selected(old('ledger_type')==='supplier')>Supplier</option>
                        </select>
                    </div>
                    <div class="col-md-8" id="customerWrap">
                        <label class="form-label">Customer</label>
                        <select name="customer_id" class="form-select">
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id')==$c->id)>{{ $c->name }} ({{ $c->customer_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8 d-none" id="supplierWrap">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">Select supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" @selected(old('supplier_id')==$s->id)>{{ $s->name }} ({{ $s->supplier_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand">Create Ledger</button>
                    <a href="{{ route('ledgers.index') }}" class="btn btn-soft">Cancel</a>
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
