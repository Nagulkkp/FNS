@extends('layouts.app')
@section('title', 'Suppliers')

@section('content')
    <x-page-header title="Suppliers" subtitle="Manage suppliers and their balances" icon="bi-truck">
        <a href="{{ route('suppliers.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Supplier
        </a>
    </x-page-header>

    <x-money-summary
        :debit="$youllGiveTotal"
        :credit="$youllGetTotal"
        :net="$youllGiveTotal - $youllGetTotal"
        title="Suppliers Summary"
        debitLabel="You'll Give"
        creditLabel="You'll Get"
        netLabel="Net Position"
        class="mb-3" />

    <form method="GET" class="toolbar">
        <div class="toolbar__row">
            <div class="toolbar__search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control" placeholder="Search name, phone, code…">
                </div>
            </div>
            <select name="status" class="form-select form-select-sm" style="max-width:150px" onchange="this.form.requestSubmit()">
                <option value="">All status</option>
                <option value="active" @selected(request('status')==='active')>Active</option>
                <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
            </select>
            <button class="btn btn-brand btn-sm"><i class="bi bi-search me-1"></i>Search</button>
            <a href="{{ route('suppliers.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>

    @if(($appSetting->mobile_layout ?? 'app') === 'app')
        {{-- Mobile App Card Layout --}}
        <div class="d-lg-none">
            <div class="customer-card-list bg-white rounded-3 overflow-hidden" style="box-shadow:0 1px 3px rgba(0,0,0,.06)">
                @forelse($suppliers as $supplier)
                    <a href="{{ route('suppliers.show', $supplier) }}"
                       class="d-flex align-items-center gap-3 px-3 py-3 text-decoration-none border-bottom customer-card-item">
                        <span class="avatar flex-shrink-0">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-dark text-truncate">{{ party_name($supplier) }}</div>
                            <div class="small text-muted text-truncate">{{ $supplier->email ?? '—' }}</div>
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="fw-semibold {{ $supplier->current_balance > 0 ? 'text-debit' : 'text-credit' }}">
                                {{ money($supplier->current_balance) }}
                            </div>
                            <div class="small text-muted">{{ $supplier->phone }}</div>
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-4">No suppliers found.</div>
                @endforelse
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="d-none d-lg-block card">
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Supplier</th><th>Phone</th><th>Code</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $supplier)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                                        <div>
                                            <a href="{{ route('suppliers.show', $supplier) }}" class="fw-semibold text-dark">{{ party_name($supplier) }}</a>
                                            <div class="small text-muted">{{ $supplier->email ?? '—' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $supplier->phone }}</td>
                                <td class="small text-muted">{{ $supplier->supplier_code }}</td>
                                <td class="text-end fw-semibold {{ $supplier->current_balance > 0 ? 'text-debit' : 'text-credit' }}">{{ money($supplier->current_balance) }}</td>
                                <td>
                                    <span class="badge-soft {{ $supplier->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">
                                        <i class="bi bi-circle-fill" style="font-size:.45rem"></i>{{ ucfirst($supplier->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 align-items-center justify-content-end">
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="btn-icon btn-icon-view" data-bs-toggle="tooltip" title="View"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this supplier and all their data?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No suppliers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card">
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Supplier</th><th>Phone</th><th>Code</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $supplier)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                                        <div>
                                            <a href="{{ route('suppliers.show', $supplier) }}" class="fw-semibold text-dark">{{ party_name($supplier) }}</a>
                                            <div class="small text-muted">{{ $supplier->email ?? '—' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $supplier->phone }}</td>
                                <td class="small text-muted">{{ $supplier->supplier_code }}</td>
                                <td class="text-end fw-semibold {{ $supplier->current_balance > 0 ? 'text-debit' : 'text-credit' }}">{{ money($supplier->current_balance) }}</td>
                                <td>
                                    <span class="badge-soft {{ $supplier->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">
                                        <i class="bi bi-circle-fill" style="font-size:.45rem"></i>{{ ucfirst($supplier->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 align-items-center justify-content-end">
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="btn-icon btn-icon-view" data-bs-toggle="tooltip" title="View"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this supplier and all their data?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No suppliers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <x-pagination :paginator="$suppliers" label="suppliers" />
@endsection
