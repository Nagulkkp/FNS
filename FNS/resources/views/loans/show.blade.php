@extends('layouts.app')
@section('title', 'Loan ' . $loan->ledger_no)

@push('styles')
<style>
@media print {
    .sidebar, .topbar, .bottom-nav, .no-print, .page-header__actions { display: none !important; }
    .main-area { margin-left: 0 !important; padding: 0 !important; }
    .card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }
}
</style>
@endpush

@section('content')
    @php
        $statusColor = $loan->status === 'completed' ? 'success'
            : ($loan->isOverdue() ? 'danger'
            : ($loan->status === 'inactive' ? 'muted' : 'blue'));
        $installment = $loan->installmentAmount();
        $suggestedPay = $loan->suggestedCollectionAmount();
        $progressPct = $loan->loan_amount > 0 ? min(100, round(($loan->collected / $loan->loan_amount) * 100, 1)) : 0;
        $nextDue = $loan->nextDueDate();

        $cust = $loan->customer;
        $rawPhone = $cust?->phone ? preg_replace('/\D+/', '', $cust->phone) : '';
        $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
        $waPhone  = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
        $waText   = rawurlencode("Hello " . ($cust?->name ?? '') . ", your loan {$loan->ledger_no} remaining balance is " . money($loan->remaining) . ". Thank you — " . app_setting('company_name', 'FNS'));
        $rawLoanReturn = request()->query('return_to');
        $loanReturnUrl = (is_string($rawLoanReturn) && str_starts_with($rawLoanReturn, '/') && ! str_starts_with($rawLoanReturn, '//'))
            ? $rawLoanReturn
            : null;
        $loanCollBackUrl = ($loanReturnUrl && str_starts_with((string) parse_url($loanReturnUrl, PHP_URL_PATH), '/collections'))
            ? $loanReturnUrl
            : route('collections.index');
    @endphp

    <x-page-header title="Loan {{ $loan->ledger_no }}" :subtitle="party_name($loan->customer)" icon="bi-cash-stack">
        <a href="{{ $loanCollBackUrl }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('collections.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
        <a href="{{ route('customers.show', array_filter(['customer' => $loan->customer_id, 'from' => $loanReturnUrl && str_starts_with((string) parse_url($loanReturnUrl, PHP_URL_PATH), '/collections') ? 'collections' : null, 'return_to' => $loanReturnUrl])) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-person me-1"></i> Customer
        </a>
        <a href="{{ route('ledgers.show', $loan) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-journal-text me-1"></i> Statement
        </a>
        <a href="{{ route('loans.edit', $loan) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit Loan
        </a>
        <a href="{{ route('loans.create', ['customer_id' => $loan->customer_id]) }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> {{ $loan->status === 'completed' ? 'Issue New Loan' : 'New Loan' }}
        </a>
        @if($hasPhone && $loan->remaining > 0.009)
            <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="external"
               class="btn btn-outline-success btn-sm" data-no-pjax title="Send balance via WhatsApp">
                <i class="bi bi-whatsapp"></i>
            </a>
        @endif
        <button type="button" class="btn btn-soft btn-sm" onclick="window.print()" title="Print">
            <i class="bi bi-printer"></i>
        </button>
    </x-page-header>

    <div class="summary-grid mb-3">
        <x-summary-tile :value="money($loan->loan_amount)" label="Loan Amount" tone="blue" icon="bi-cash-stack" />
        <x-summary-tile :value="money($loan->collected)" label="Collected" tone="success" icon="bi-cash-coin" />
        <x-summary-tile :value="money($loan->remaining)" label="Remaining" tone="danger" icon="bi-wallet2" />
        <x-summary-tile :value="$loan->status_label" label="Status" :tone="$statusColor" icon="bi-flag" />
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center small mb-1">
                <span class="text-muted fw-semibold">Repayment Progress</span>
                <span class="fw-bold">{{ $progressPct }}% collected</span>
            </div>
            <div class="progress mb-3" style="height:8px">
                <div class="progress-bar bg-{{ $loan->status === 'completed' ? 'success' : 'primary' }}"
                     style="width: {{ $progressPct }}%"></div>
            </div>

            <div class="row small">
                <div class="col-md-3 mb-2"><span class="text-muted">Type:</span> <strong>{{ ucfirst($loan->collection_type ?? 'weekly') }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Period:</span> <strong>{{ $loan->period_days }} days</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Start:</span> <strong>{{ optional($loan->start_date)->format('d M Y') ?? '—' }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Due:</span> <strong>{{ optional($loan->due_date)->format('d M Y') ?? '—' }}</strong></div>
                @php $unitLabel = match($loan->collection_type) { 'weekly' => 'wk', 'monthly' => 'mo', default => 'day' }; @endphp
                <div class="col-md-3 mb-2"><span class="text-muted">Est. Installment:</span> <strong>{{ money($installment) }} / {{ $unitLabel }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Next Due:</span> <strong>{{ $nextDue ? $nextDue->format('d M Y') : '—' }}</strong></div>
                @php
                    $effPrincipal = $loan->effectivePrincipal();
                    $discAmt      = (float) ($loan->discount_amount ?? 0);
                    $refAmt       = (float) ($loan->referral_bonus ?? 0);
                    $netProfit    = $loan->loan_amount - $effPrincipal - $discAmt - $refAmt;
                @endphp
                <div class="col-md-3 mb-2">
                    <span class="text-muted">{{ $loan->principal_amount > 0 ? 'Principal:' : 'Est. Principal (80%):' }}</span>
                    <strong>{{ money($effPrincipal) }}</strong>
                </div>
                @if($discAmt > 0)
                    <div class="col-md-3 mb-2">
                        <span class="text-muted">Discount Given:</span>
                        <strong class="text-warning-emphasis">{{ money($discAmt) }}</strong>
                    </div>
                @endif
                @if($refAmt > 0)
                    <div class="col-md-3 mb-2">
                        <span class="text-muted">Referral Bonus:</span>
                        <strong class="text-info-emphasis">{{ money($refAmt) }}</strong>
                        @if($loan->referrerCustomer)
                            <span class="text-muted small">
                                → <a href="{{ route('customers.show', $loan->referrerCustomer) }}" class="text-decoration-none">{{ party_name($loan->referrerCustomer) }}</a>
                            </span>
                        @endif
                    </div>
                @endif
                <div class="col-md-3 mb-2"><span class="text-muted">Total Cash Out:</span> <strong>{{ money($loan->totalCashOut()) }}</strong></div>
                <div class="col-md-3 mb-2"><span class="text-muted">Est. Net Profit:</span> <strong class="{{ $netProfit >= 0 ? 'text-success' : 'text-danger' }}">{{ money($netProfit) }}</strong></div>
                @if($loan->incentive_note)
                    <div class="col-12 mb-2"><span class="text-muted">Incentive Note:</span> <span>{{ $loan->incentive_note }}</span></div>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top no-print">
                @if($loan->status !== 'completed')
                    <form action="{{ route('loans.complete', $loan) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Mark loan {{ $loan->ledger_no }} as completed?')">
                        @csrf
                        <button class="btn btn-outline-success btn-sm"><i class="bi bi-check2-circle me-1"></i>Mark Completed</button>
                    </form>
                @endif
                @if($loan->status !== 'inactive')
                    <form action="{{ route('loans.inactivate', $loan) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Mark loan {{ $loan->ledger_no }} inactive? It will be excluded from party balance.')">
                        @csrf
                        <button class="btn btn-outline-warning btn-sm"><i class="bi bi-pause-circle me-1"></i>Mark Inactive</button>
                    </form>
                @else
                    <form action="{{ route('loans.reactivate', $loan) }}" method="POST" class="d-inline">
                        @csrf
                        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-play-circle me-1"></i>Reactivate Loan</button>
                    </form>
                @endif
                <form action="{{ route('loans.destroy', $loan) }}" method="POST" class="d-inline ms-auto"
                      onsubmit="return confirm('Delete loan {{ $loan->ledger_no }}? All its transactions, discount & referral bonus will be deleted permanently.')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash3 me-1"></i>Delete Loan</button>
                </form>
            </div>
        </div>
    </div>

    @if($loan->status === 'active')
        <div class="card mb-3 no-print">
            <div class="card-body">
                <h6 class="fw-bold mb-2"><i class="bi bi-cash-coin text-success me-1"></i> Quick Collect Payment</h6>
                <form action="{{ route('collections.collect', $loan) }}" method="POST" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-sm-3">
                        <label class="form-label small mb-1">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount"
                               value="{{ old('amount', $suggestedPay > 0 ? number_format($suggestedPay, 2, '.', '') : '') }}"
                               class="form-control form-control-sm" required>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small mb-1">Method</label>
                        <select name="payment_method" class="form-select form-select-sm">
                            @foreach(['cash','upi','bank','card','cheque'] as $m)
                                <option value="{{ $m }}">{{ ucfirst($m) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label small mb-1">Date</label>
                        <input type="date" name="transaction_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-sm-3 d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-sm flex-grow-1">
                            <i class="bi bi-check-lg me-1"></i> Collect
                        </button>
                        @if($loan->remaining > 0.009)
                            <button type="button" class="btn btn-soft btn-sm" title="Fill full remaining balance"
                                    onclick="this.closest('form').querySelector('[name=amount]').value='{{ number_format($loan->remaining, 2, '.', '') }}'">
                                Full
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card" id="collections">
        <div class="card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history me-1"></i> Transaction &amp; Collection History</h6>
            {{-- Mobile Card List (< 768px) --}}
            <div class="d-md-none">
                @forelse($transactions as $txn)
                    <div class="py-2 border-bottom">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}" style="font-size:.64rem">{{ ucfirst($txn->transaction_type) }}</span>
                                    <span class="small text-muted tabular-nums">{{ $txn->transaction_no }}</span>
                                </div>
                                <div class="small text-muted tabular-nums mt-1">
                                    {{ $txn->transaction_date->format('d M Y') }} · {{ ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))->format('h:i A') }} · <span class="text-uppercase">{{ $txn->payment_method }}</span>
                                </div>
                                @if($txn->note)
                                    <div class="small text-muted text-truncate">{{ $txn->note }}</div>
                                @endif
                            </div>
                            <div class="fw-bold tabular-nums text-nowrap {{ $txn->transaction_type === 'credit' ? 'text-danger' : 'text-success' }}">
                                {{ money($txn->amount) }}
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-1 no-print">
                            @include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => route('loans.show', $loan), 'compact' => true])
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">No transactions yet.</div>
                @endforelse
            </div>

            {{-- Desktop Table (>= 768px) --}}
            <div class="d-none d-md-block table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Txn No</th>
                            <th>Type</th>
                            <th>Method</th>
                            <th>Note</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $txn)
                            <tr>
                                <td class="small tabular-nums">
                                    <div class="fw-medium">{{ $txn->transaction_date->format('d M Y') }}</div>
                                    <div class="text-muted" style="font-size:.7rem">{{ ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))->format('h:i A') }}</div>
                                </td>
                                <td class="small text-muted">{{ $txn->transaction_no }}</td>
                                <td><span class="badge bg-{{ $txn->transaction_type === 'credit' ? 'danger' : ($txn->transaction_type === 'payment' ? 'success' : 'warning') }}">{{ ucfirst($txn->transaction_type) }}</span></td>
                                <td class="small text-uppercase">{{ $txn->payment_method }}</td>
                                <td class="small">{{ $txn->note ?? '—' }}</td>
                                <td class="text-end fw-semibold">{{ money($txn->amount) }}</td>
                                <td class="no-print">@include('transactions._row-actions', ['txn' => $txn, 'redirectTo' => route('loans.show', $loan)])</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No transactions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
