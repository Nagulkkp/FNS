@extends('layouts.app')
@section('title', 'Ledgers')

@section('content')
    <x-page-header title="Ledgers" subtitle="Customer and supplier account statements" icon="bi-journals">
        <a href="{{ route('ledgers.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Create Ledger
        </a>
    </x-page-header>

    <form method="GET" class="toolbar">
        <div class="toolbar__row">
            <select name="type" class="form-select form-select-sm" style="max-width:200px" onchange="this.form.requestSubmit()">
                <option value="">All ledgers</option>
                <option value="customer" @selected(request('type')==='customer')>Customer</option>
                <option value="supplier" @selected(request('type')==='supplier')>Supplier</option>
            </select>
        </div>
    </form>

    <div class="row g-3">
        @forelse($ledgers as $ledger)
            @php $party = $ledger->customer ?? $ledger->supplier; @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card card-lift h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge-soft {{ $ledger->ledger_type === 'customer' ? 'badge-soft--blue' : 'badge-soft--warning' }}">
                                <i class="bi {{ $ledger->ledger_type === 'customer' ? 'bi-person' : 'bi-truck' }}"></i>{{ ucfirst($ledger->ledger_type) }}
                            </span>
                            <span class="small text-muted">{{ $ledger->ledger_no }}</span>
                        </div>
                        <h6 class="fw-bold mt-2 mb-1">{{ party_name($party, 'Unassigned') }}</h6>
                        <p class="small text-muted mb-2">{{ $ledger->transactions_count }} transactions</p>
                        <div class="d-flex justify-content-between small"><span class="text-muted">Total</span><span>{{ money($ledger->total_amount) }}</span></div>
                        <div class="d-flex justify-content-between small"><span class="text-muted">Paid</span><span>{{ money($ledger->paid_amount) }}</span></div>
                        <div class="d-flex justify-content-between fw-bold pt-1 mt-1 border-top"><span>Balance</span><span class="{{ $ledger->balance_amount > 0 ? 'text-debit' : 'text-credit' }}">{{ money($ledger->balance_amount) }}</span></div>
                        <a href="{{ route('ledgers.show', $ledger) }}" class="btn btn-soft btn-sm w-100 mt-3">
                            <i class="bi bi-file-earmark-text me-1"></i> View Statement
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">No ledgers yet.</div></div></div>
        @endforelse
    </div>

    <x-pagination :paginator="$ledgers" label="ledgers" />
@endsection
