@extends('layouts.app')
@section('title', 'Inactive Transactions — ' . party_name($customer))

@section('content')
    @php $inactiveBack = safe_return_url(route('customers.show', $customer)); @endphp
    <div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
        <a href="{{ $inactiveBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('customers.show', $customer) }}">
            <i class="bi bi-arrow-left me-1"></i> Back to Profile
        </a>
        <h6 class="fw-bold mb-0 ms-1">
            <i class="bi bi-archive text-warning me-1"></i>
            Inactive Transactions — {{ party_name($customer) }}
        </h6>
    </div>

    <div class="alert alert-info py-2 small">
        <i class="bi bi-info-circle me-1"></i>
        These transactions are excluded from {{ party_name($customer) }}'s balance and all totals.
        Reactivate one to include it again, or delete it permanently.
    </div>

    <div class="card">
        {{-- Mobile Card Layout (< 768px) --}}
        <div class="d-md-none">
            @php $backHere = route('customers.inactive-transactions', $customer); @endphp
            @forelse($transactions as $txn)
                <div class="p-3 border-bottom">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}" style="font-size:.64rem">
                                    {{ ucfirst($txn->transaction_type) }}
                                </span>
                                <span class="small text-muted tabular-nums">{{ $txn->transaction_no }}</span>
                            </div>
                            <div class="small text-muted mt-1">{{ $txn->transaction_date->format('d M Y') }}</div>
                            @if($txn->note)
                                <div class="small text-muted mt-1" style="word-break:break-word">{{ $txn->note }}</div>
                            @endif
                        </div>
                        <div class="fw-bold tabular-nums text-nowrap">{{ money($txn->amount) }}</div>
                    </div>
                    <div class="d-flex gap-1 justify-content-end mt-2">
                        <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $backHere]) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="min-height:32px" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                              onsubmit="return confirm('Reactivate this transaction? It will be included in balances again.')">
                            @csrf @method('PATCH')
                            <input type="hidden" name="redirect_to" value="{{ $backHere }}">
                            <button class="btn btn-sm btn-outline-success py-0 px-2" style="min-height:32px" title="Reactivate">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </form>
                        <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                              onsubmit="return confirm('Permanently delete this transaction? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="redirect_to" value="{{ $backHere }}">
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" style="min-height:32px" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4 small">No inactive transactions.</div>
            @endforelse
        </div>

        {{-- Desktop Table (>= 768px) --}}
        <div class="d-none d-md-block table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0" style="font-size:.85rem">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Txn No</th>
                        <th>Type</th>
                        <th>Note</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end" style="width:120px">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $txn)
                        <tr>
                            <td class="small">{{ $txn->transaction_date->format('d M Y') }}</td>
                            <td class="small text-muted">{{ $txn->transaction_no }}</td>
                            <td>
                                <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">
                                    {{ ucfirst($txn->transaction_type) }}
                                </span>
                            </td>
                            <td class="small" style="max-width:340px;word-break:break-word">{{ $txn->note ?? '—' }}</td>
                            <td class="text-end fw-semibold">{{ money($txn->amount) }}</td>
                            <td>
                                <div class="d-flex gap-1 justify-content-end">
                                    @php $backHere = route('customers.inactive-transactions', $customer); @endphp
                                    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $backHere]) }}" class="btn btn-sm btn-outline-primary py-0 px-1" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
                                          onsubmit="return confirm('Reactivate this transaction? It will be included in balances again.')">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="redirect_to" value="{{ $backHere }}">
                                        <button class="btn btn-sm btn-outline-success py-0 px-1" title="Reactivate">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
                                          onsubmit="return confirm('Permanently delete this transaction? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="redirect_to" value="{{ $backHere }}">
                                        <button class="btn btn-sm btn-outline-danger py-0 px-1" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No inactive transactions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$transactions" label="transactions" />
@endsection
