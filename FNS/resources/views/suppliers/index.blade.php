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
        debitHint="Payable to suppliers"
        creditHint="Receivable from suppliers"
        :netHint="$suppliers->total() . ' supplier record(s)'"
        class="mb-3" />

    <form method="GET" action="{{ route('suppliers.index') }}" class="toolbar">
        <div class="toolbar__row">
            <div class="toolbar__search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control" placeholder="Search name, phone, code…">
                </div>
            </div>
            <select name="status" class="form-select form-select-sm" style="max-width:140px" onchange="this.form.requestSubmit()">
                <option value="">All status</option>
                <option value="active" @selected(request('status')==='active')>Active</option>
                <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
            </select>
            @php $suppSort = request('sort', 'newest'); @endphp
            <select name="sort" class="form-select form-select-sm" style="max-width:155px" onchange="this.form.requestSubmit()" title="Order By">
                <option value="newest"       @selected($suppSort === 'newest')>Recent First</option>
                <option value="oldest"       @selected($suppSort === 'oldest')>Oldest First</option>
                <option value="name_asc"     @selected($suppSort === 'name_asc')>Name A → Z</option>
                <option value="name_desc"    @selected($suppSort === 'name_desc')>Name Z → A</option>
                <option value="balance_desc" @selected($suppSort === 'balance_desc')>Balance High → Low</option>
                <option value="balance_asc"  @selected($suppSort === 'balance_asc')>Balance Low → High</option>
            </select>
            <button class="btn btn-brand btn-sm"><i class="bi bi-search me-1"></i>Search</button>
            <a href="{{ route('suppliers.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
            <div class="d-none d-lg-flex align-items-center gap-2 ms-auto">
                <div class="preset-pills">
                    <a href="{{ route('suppliers.index') }}" class="preset-pill {{ !request('status') ? 'is-active' : '' }}">All</a>
                    <a href="{{ route('suppliers.index', ['status' => 'active']) }}" class="preset-pill {{ request('status') === 'active' ? 'is-active' : '' }}">Active</a>
                    <a href="{{ route('suppliers.index', ['status' => 'inactive']) }}" class="preset-pill {{ request('status') === 'inactive' ? 'is-active' : '' }}">Inactive</a>
                </div>
                <span class="period-summary-pill tabular-nums">{{ $suppliers->total() }} suppliers</span>
            </div>
        </div>
    </form>

    {{-- Mobile App Card Layout (< 768px, unconditional) --}}
    <div class="d-md-none">
        <div class="customer-card-list bg-white rounded-3 overflow-hidden" style="box-shadow:0 1px 3px rgba(0,0,0,.06)">
            @forelse($suppliers as $supplier)
                <a href="{{ route('suppliers.show', $supplier) }}"
                   class="d-flex align-items-center gap-2 px-3 py-2 text-decoration-none border-bottom customer-card-item">
                    <span class="avatar flex-shrink-0">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-dark text-truncate">{{ party_name($supplier) }}</div>
                        <div class="small text-muted text-truncate">{{ $supplier->email ?? '—' }}</div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-semibold tabular-nums {{ $supplier->current_balance < 0 ? 'text-debit' : ($supplier->current_balance > 0 ? 'text-credit' : 'text-muted') }}">
                            {{ money(abs((float) $supplier->current_balance)) }}
                        </div>
                        <div class="small tabular-nums {{ $supplier->current_balance < 0 ? 'text-debit' : ($supplier->current_balance > 0 ? 'text-credit' : 'text-muted') }}" style="font-size:.66rem">
                            {{ $supplier->current_balance < 0 ? "You'll Give" : ($supplier->current_balance > 0 ? "You'll Get" : 'Settled') }}
                        </div>
                    </div>
                </a>
            @empty
                <x-empty-state icon="truck" title="No suppliers found" subtitle="Add a supplier to track purchases and payouts." :actionUrl="route('suppliers.create')" actionLabel="Add Supplier" />
            @endforelse
        </div>
    </div>

    {{-- Desktop Table (>= 768px) --}}
    <div class="d-none d-md-block card">
        <div class="table-responsive table-sticky table-sticky-page">
            <table class="table table-hover align-middle mb-0 desktop-fixed-table">
                <colgroup>
                    <col style="width:24%">
                    <col style="width:14%">
                    <col style="width:12%">
                    <col style="width:18%">
                    <col style="width:12%">
                    <col style="width:10%">
                    <col style="width:10%">
                </colgroup>
                <thead class="table-light">
                    <tr><th>Supplier</th><th>Phone</th><th>Code</th><th>Address / Notes</th><th class="text-end">Balance</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar flex-shrink-0">{{ strtoupper(substr(party_name($supplier),0,1)) }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('suppliers.show', $supplier) }}" class="fw-semibold text-dark d-block text-truncate">{{ party_name($supplier) }}</a>
                                        <div class="small text-muted text-truncate">{{ $supplier->email ?? '—' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="tabular-nums">{{ $supplier->phone }}</td>
                            <td class="small text-muted tabular-nums">{{ $supplier->supplier_code }}</td>
                            <td>
                                <div class="small text-muted text-truncate" title="{{ $supplier->address ?? '' }}">{{ $supplier->address ?: '—' }}</div>
                            </td>
                            <td class="text-end tabular-nums">
                                <div class="fw-semibold {{ $supplier->current_balance < 0 ? 'text-debit' : ($supplier->current_balance > 0 ? 'text-credit' : 'text-muted') }}">
                                    {{ money(abs((float) $supplier->current_balance)) }}
                                </div>
                                <div style="font-size:.64rem;font-weight:600" class="{{ $supplier->current_balance < 0 ? 'text-debit' : ($supplier->current_balance > 0 ? 'text-credit' : 'text-muted') }}">
                                    {{ $supplier->current_balance < 0 ? "You'll Give" : ($supplier->current_balance > 0 ? "You'll Get" : 'Settled') }}
                                </div>
                            </td>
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
                        <tr><td colspan="7" class="p-0"><x-empty-state icon="truck" title="No suppliers found" subtitle="Add a supplier to track purchases and payouts." :actionUrl="route('suppliers.create')" actionLabel="Add Supplier" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-pagination :paginator="$suppliers" label="suppliers" />
@endsection
