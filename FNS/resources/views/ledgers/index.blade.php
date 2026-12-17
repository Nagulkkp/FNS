@extends('layouts.app')
@section('title', 'Ledgers')

@section('content')
    <x-page-header title="Ledgers" subtitle="Customer and supplier account statements" icon="bi-journals">
        <a href="{{ route('ledgers.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Create Ledger
        </a>
    </x-page-header>

    <form method="GET" action="{{ route('ledgers.index') }}" class="khata-filter-area mb-3">
        <div class="khata-search-row">
            <div class="input-group input-group-sm flex-grow-1">
                <span class="input-group-text bg-white border-end-0" style="border-radius:.5rem 0 0 .5rem">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" name="search" value="{{ request('search') }}"
                       class="form-control border-start-0 ps-0"
                       style="border-radius:0 .5rem .5rem 0"
                       placeholder="Search party name, phone, code or LED #…">
            </div>
            <button class="btn btn-brand btn-sm" title="Search"><i class="bi bi-search"></i></button>
            <a href="{{ route('ledgers.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
        </div>
        <div class="khata-filter-inline mt-2">
            <select name="type" class="form-select" onchange="this.form.requestSubmit()">
                <option value="">All Parties</option>
                <option value="customer" @selected(request('type')==='customer')>Customer</option>
                <option value="supplier" @selected(request('type')==='supplier')>Supplier</option>
            </select>
            <select name="kind" class="form-select" onchange="this.form.requestSubmit()">
                <option value="">All Kinds</option>
                <option value="loan" @selected(request('kind')==='loan')>Loans Only</option>
                <option value="general" @selected(request('kind')==='general')>General Ledgers</option>
            </select>
            <select name="status" class="form-select" onchange="this.form.requestSubmit()">
                <option value="">All Statuses</option>
                <option value="active" @selected(request('status')==='active')>Active</option>
                <option value="completed" @selected(request('status')==='completed')>Completed</option>
                <option value="inactive" @selected(request('status')==='inactive')>Inactive</option>
            </select>
            @php $ledSort = request('sort', 'newest'); @endphp
            <select name="sort" class="form-select" onchange="this.form.requestSubmit()" title="Order By">
                <option value="newest"       @selected($ledSort === 'newest')>Recent First</option>
                <option value="oldest"       @selected($ledSort === 'oldest')>Oldest First</option>
                <option value="loan_first"   @selected($ledSort === 'loan_first')>Loans First</option>
                <option value="balance_desc" @selected($ledSort === 'balance_desc')>Balance High → Low</option>
                <option value="balance_asc"  @selected($ledSort === 'balance_asc')>Balance Low → High</option>
                <option value="amount_desc"  @selected($ledSort === 'amount_desc')>Amount High → Low</option>
                <option value="amount_asc"   @selected($ledSort === 'amount_asc')>Amount Low → High</option>
            </select>
            <div class="d-none d-lg-flex align-items-center gap-2 ms-auto">
                <div class="preset-pills">
                    <a href="{{ route('ledgers.index') }}" class="preset-pill {{ !request()->hasAny(['type','kind','status','search']) ? 'is-active' : '' }}">All</a>
                    <a href="{{ route('ledgers.index', ['kind' => 'loan', 'status' => 'active']) }}" class="preset-pill {{ request('kind') === 'loan' && request('status') === 'active' ? 'is-active' : '' }}">Active Loans</a>
                    <a href="{{ route('ledgers.index', ['kind' => 'loan', 'status' => 'completed']) }}" class="preset-pill {{ request('status') === 'completed' ? 'is-active' : '' }}">Completed</a>
                    <a href="{{ route('ledgers.index', ['kind' => 'general']) }}" class="preset-pill {{ request('kind') === 'general' ? 'is-active' : '' }}">General</a>
                </div>
                <span class="period-summary-pill tabular-nums">{{ $ledgers->total() }} ledgers</span>
            </div>
        </div>
    </form>

    <div class="row g-3">
        @forelse($ledgers as $ledger)
            @php
                $party = $ledger->customer ?? $ledger->supplier;
                $partyRoute = $ledger->customer_id
                    ? route('customers.show', $ledger->customer_id)
                    : ($ledger->supplier_id ? route('suppliers.show', $ledger->supplier_id) : null);
                $statusTone = $ledger->status === 'completed' ? 'success' : ($ledger->status === 'inactive' ? 'muted' : 'blue');
                $paidPct = (float) $ledger->total_amount > 0 ? min(100, (int) round(((float) $ledger->paid_amount / (float) $ledger->total_amount) * 100)) : 0;
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="card card-lift h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <div class="d-flex gap-1 flex-wrap align-items-center">
                                <span class="badge-soft {{ $ledger->ledger_type === 'customer' ? 'badge-soft--blue' : 'badge-soft--warning' }}">
                                    <i class="bi {{ $ledger->ledger_type === 'customer' ? 'bi-person' : 'bi-truck' }}"></i>{{ ucfirst($ledger->ledger_type) }}
                                </span>
                                @if($ledger->is_loan)
                                    <span class="badge-soft badge-soft--{{ $statusTone }}">{{ $ledger->status_label }} Loan</span>
                                @endif
                            </div>
                            <span class="small text-muted tabular-nums">{{ $ledger->ledger_no }}</span>
                        </div>
                        <h6 class="fw-bold mt-2 mb-1">
                            @if($partyRoute)
                                <a href="{{ $partyRoute }}" class="text-dark text-decoration-none">{{ party_name($party, 'Unassigned') }}</a>
                            @else
                                {{ party_name($party, 'Unassigned') }}
                            @endif
                        </h6>
                        <p class="small text-muted mb-2 tabular-nums">
                            @if(!$ledger->is_loan && $ledger->transactions_count === 0)
                                0 direct entries{{ isset($party?->loans_count) ? ' · ' . $party->loans_count . ' loan(s)' : '' }}
                            @else
                                {{ $ledger->transactions_count }} transactions{{ $ledger->is_loan ? ' · ' . $paidPct . '% repaid' : '' }}
                            @endif
                        </p>
                        @if(!$ledger->is_loan && $ledger->transactions_count === 0 && (float) $ledger->total_amount == 0.0 && $party)
                            @php $partyBal = (float) ($party->current_balance ?? 0); @endphp
                            <div class="rounded-3 px-2 py-2 mb-2" style="background:#f8fafc;border:1px solid #e2e8f0">
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted">Account Net Balance</span>
                                    <span class="fw-bold tabular-nums {{ $partyBal > 0 ? 'text-credit' : ($partyBal < 0 ? 'text-debit' : 'text-muted') }}">
                                        {{ money(abs($partyBal)) }} {{ $partyBal > 0 ? "(Get)" : ($partyBal < 0 ? "(Give)" : '') }}
                                    </span>
                                </div>
                                <div class="text-muted mt-1" style="font-size:.7rem">
                                    <i class="bi bi-info-circle me-1"></i>Activity is tracked under party loans ({{ $party->loans_count ?? 0 }}).
                                </div>
                            </div>
                        @else
                            <div class="d-flex justify-content-between small"><span class="text-muted">Total</span><span class="tabular-nums">{{ money($ledger->total_amount) }}</span></div>
                            <div class="d-flex justify-content-between small"><span class="text-muted">Paid</span><span class="tabular-nums">{{ money($ledger->paid_amount) }}</span></div>
                            <div class="d-flex justify-content-between fw-bold pt-1 mt-1 border-top">
                                <span>Balance</span>
                                <span class="tabular-nums {{ $ledger->balance_amount > 0 ? 'text-debit' : 'text-credit' }}">{{ money($ledger->balance_amount) }}</span>
                            </div>
                        @endif
                        @if($ledger->is_loan)
                            <div class="mini-progress mt-2"><div class="mini-progress__fill" style="width:{{ $paidPct }}%"></div></div>
                        @endif
                        <div class="d-flex gap-2 mt-auto pt-3">
                            <a href="{{ route('ledgers.show', $ledger) }}" class="btn btn-soft btn-sm flex-grow-1">
                                <i class="bi bi-file-earmark-text me-1"></i> View Statement
                            </a>
                            @if($ledger->is_loan)
                                <a href="{{ route('loans.show', $ledger) }}" class="btn btn-outline-primary btn-sm" title="Loan Details">
                                    <i class="bi bi-cash-stack"></i>
                                </a>
                            @elseif($partyRoute)
                                <a href="{{ $partyRoute }}" class="btn btn-outline-primary btn-sm" title="View Customer & Loans">
                                    <i class="bi bi-person"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card"><div class="card-body p-0"><x-empty-state icon="inbox" title="No ledgers found" subtitle="Adjust your filters or create a new ledger account." :cta-url="route('ledgers.create')" cta-label="+ Create Ledger" /></div></div></div>
        @endforelse
    </div>

    <x-pagination :paginator="$ledgers" label="ledgers" />
@endsection
