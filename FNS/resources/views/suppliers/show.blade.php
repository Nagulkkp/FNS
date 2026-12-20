@extends('layouts.app')
@section('title', 'Supplier Profile')

@section('content')
    @php $suppBackUrl = safe_return_url(route('suppliers.index')); @endphp
    <x-page-header title="Supplier Profile" :subtitle="$supplier->supplier_code" icon="bi-truck">
        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <a href="{{ $suppBackUrl }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('suppliers.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <span class="avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem;">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                    <h5 class="fw-bold mb-0">{{ party_name($supplier) }}</h5>
                    <p class="text-muted small mb-2">{{ $supplier->supplier_code }}</p>
                    <span class="badge-soft {{ $supplier->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">{{ ucfirst($supplier->status) }}</span>
                    <hr>
                    <div class="text-start small">
                        <p class="mb-1"><i class="bi bi-telephone"></i> {{ $supplier->phone }}</p>
                        <p class="mb-1"><i class="bi bi-envelope"></i> {{ $supplier->email ?? '—' }}</p>
                        <p class="mb-0"><i class="bi bi-geo-alt"></i> {{ $supplier->address ?? '—' }}</p>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between"><span class="text-muted">Opening</span><span class="tabular-nums">{{ money($supplier->opening_balance) }}</span></div>
                    @php $currentBalance = $supplier->calculatedBalance(); @endphp
                    <div class="d-flex justify-content-between fw-bold mt-1">
                        <span>{{ $currentBalance < 0 ? "You'll Give" : ($currentBalance > 0 ? "You'll Get" : 'Settled') }}</span>
                        <span class="tabular-nums {{ $currentBalance < 0 ? 'text-debit' : ($currentBalance > 0 ? 'text-credit' : 'text-muted') }}">{{ money(abs($currentBalance)) }}</span>
                    </div>
                    <div class="d-grid gap-2 mt-3">
                        <a href="{{ route('transactions.create', ['type' => 'credit', 'supplier_id' => $supplier->id, 'redirect_to' => route('suppliers.show', $supplier)]) }}" class="btn btn-outline-danger btn-sm">You Gave / Paid Back ₹</a>
                        <a href="{{ route('transactions.create', ['type' => 'payment', 'supplier_id' => $supplier->id, 'redirect_to' => route('suppliers.show', $supplier)]) }}" class="btn btn-outline-success btn-sm">You Got / Received ₹</a>
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-soft btn-sm">Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @can('manage-transactions')
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2"><i class="bi bi-plus-circle text-brand me-1"></i> Add Entry</h6>
                        <form action="{{ route('transactions.store') }}" method="POST" class="row g-2 align-items-end">
                            @csrf
                            <input type="hidden" name="ledger_type" value="supplier">
                            <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">
                            <input type="hidden" name="redirect_to" value="{{ route('suppliers.show', $supplier) }}">

                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small mb-1">Type <span class="text-danger">*</span></label>
                                <select name="transaction_type" class="form-select form-select-sm" required>
                                    <option value="credit"  @selected(old('transaction_type', 'credit') === 'credit')>You Gave / Paid Back (OUT)</option>
                                    <option value="payment" @selected(old('transaction_type') === 'payment')>You Got / Received (IN)</option>
                                    <option value="debit"   @selected(old('transaction_type') === 'debit')>Adjustment</option>
                                </select>
                            </div>
                            <div class="col-6 col-sm-3 col-md-2">
                                <label class="form-label small mb-1">Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}"
                                       class="form-control form-control-sm @error('amount') is-invalid @enderror"
                                       placeholder="0.00" required>
                            </div>
                            <div class="col-6 col-sm-3 col-md-3">
                                <label class="form-label small mb-1">Date <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date"
                                       value="{{ old('transaction_date', now()->toDateString()) }}"
                                       max="{{ now()->toDateString() }}"
                                       class="form-control form-control-sm @error('transaction_date') is-invalid @enderror" required>
                            </div>
                            <div class="col-6 col-sm-4 col-md-3">
                                <label class="form-label small mb-1">Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select form-select-sm" required>
                                    @foreach(['cash','upi','bank','card','cheque'] as $m)
                                        <option value="{{ $m }}" @selected(old('payment_method', 'cash') === $m)>{{ ucfirst($m) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-8 col-md-9">
                                <label class="form-label small mb-1">Note</label>
                                <input type="text" name="note" value="{{ old('note') }}"
                                       class="form-control form-control-sm" placeholder="Optional note">
                            </div>
                            <div class="col-12 col-md-3 d-grid">
                                <button type="submit" class="btn btn-brand btn-sm" style="min-height:34px">
                                    <i class="bi bi-check-lg me-1"></i> Add Entry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endcan

            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h6 class="fw-bold mb-0">Ledger History</h6>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if(($inactiveCount ?? 0) > 0)
                                <a href="{{ request()->fullUrlWithQuery(['show_inactive' => $showInactive ? null : 1]) }}"
                                   class="btn btn-sm {{ $showInactive ? 'btn-warning' : 'btn-soft' }}">
                                    <i class="bi bi-archive me-1"></i>{{ $showInactive ? 'Hide Inactive' : "Show Inactive ({$inactiveCount})" }}
                                </a>
                            @endif
                            @can('manage-transactions')
                                <a href="{{ route('transactions.create', ['type' => 'credit', 'supplier_id' => $supplier->id, 'redirect_to' => route('suppliers.show', $supplier)]) }}"
                                   class="btn btn-brand btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i> New Entry
                                </a>
                            @endcan
                        </div>
                    </div>

                    @php $backHere = request()->fullUrl(); @endphp

                    @if(($appSetting->mobile_layout ?? 'app') === 'app')
                        {{-- Mobile App Card Layout --}}
                        <div class="d-lg-none">
                            <div class="customer-card-list rounded-2 overflow-hidden border">
                                @forelse($transactions as $txn)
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
                                            <div class="fw-bold text-nowrap tabular-nums {{ $txn->transaction_type === 'credit' ? 'text-danger' : 'text-success' }}" style="font-size:.9rem">{{ money($txn->amount) }}</div>
                                        </div>
                                        <div class="mob-card-footer">
                                            <span class="mob-card-meta small text-muted">{{ $txn->transaction_type === 'credit' ? 'Supplier Return' : 'Received' }}</span>
                                            <div class="mob-card-actions">
                                                @include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => $backHere, 'compact' => true])
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-4 bg-white">No transactions yet.</div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Desktop Table --}}
                        <div class="d-none d-lg-block">
                            <div class="table-responsive table-sticky">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light"><tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th>Note</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
                                    <tbody>
                                        @forelse($transactions as $txn)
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
                                                <td class="small">{{ $txn->note ?? '—' }}</td>
                                                <td class="text-end fw-semibold">{{ money($txn->amount) }}</td>
                                                <td>@include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => $backHere])</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted py-4">No transactions yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @else
                        <div class="table-responsive table-sticky">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light"><tr><th>Date</th><th>Txn No</th><th>Type</th><th>Method</th><th>Note</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
                                <tbody>
                                    @forelse($transactions as $txn)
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
                                            <td class="small">{{ $txn->note ?? '—' }}</td>
                                            <td class="text-end fw-semibold">{{ money($txn->amount) }}</td>
                                            <td>@include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => $backHere])</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center text-muted py-4">No transactions yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <x-pagination :paginator="$transactions" label="transactions" />
                </div>
            </div>
        </div>
    </div>
@endsection
