@extends('layouts.app')
@section('title', 'New Loan')

@section('content')
    @php
        $loanCreateFallback = $presetCustomer ? route('customers.show', $presetCustomer) : route('collections.index');
        $loanCreateBack = safe_return_url($loanCreateFallback);
    @endphp
    <x-page-header title="New Loan" subtitle="Disburse a loan to a customer" icon="bi-cash-stack">
        <a href="{{ $loanCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ $loanCreateFallback }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('loans.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" id="loanCustomerSelect" class="form-select @error('customer_id') is-invalid @enderror" required>
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $presetCustomer)==$c->id)>{{ party_name($c) }} ({{ $c->customer_code }})</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Loan Amount Given <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="loanAmountInput" value="{{ old('amount') }}" class="form-control @error('amount') is-invalid @enderror" required>
                        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Actual Principal</label>
                        <input type="number" step="0.01" min="0" name="principal" value="{{ old('principal') }}" class="form-control @error('principal') is-invalid @enderror" placeholder="Optional">
                        @error('principal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">For profit reporting only. Customer repays the given amount.</div>
                    </div>

                    {{-- Live Customer Credit Insight + Installment Preview --}}
                    <div class="col-12 d-none" id="loanInsightBox">
                        <div class="p-3 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background:#f8fafc;border:1px solid #e2e8f0">
                            <div class="d-flex flex-wrap align-items-center gap-3 small">
                                <span>
                                    Rating: <strong id="insRating">—</strong>
                                    <span class="text-muted" id="insPct"></span>
                                </span>
                                <span>Recommended Limit: <strong class="text-brand" id="insLimit">—</strong></span>
                                <span>Active Loans: <strong id="insActive">0</strong> (<span class="text-danger" id="insOutstanding">—</span>)</span>
                                <span>Completed: <strong class="text-success" id="insCompleted">0</strong></span>
                            </div>
                            <div class="small fw-semibold text-primary d-none" id="insInstallmentWrap">
                                Est. Installment: <span id="insInstallment">—</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Collection Type <span class="text-danger">*</span></label>
                        <select name="collection_type" id="loanCollectionType" class="form-select" required>
                            <option value="weekly"  @selected(old('collection_type','weekly')==='weekly')>Weekly (10 installments)</option>
                            <option value="daily"   @selected(old('collection_type')==='daily')>Daily (100 installments)</option>
                            <option value="monthly" @selected(old('collection_type')==='monthly')>Monthly (max 6 installments)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Period (days) <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="1000" name="period_days" id="loanPeriodDays" value="{{ old('period_days', 70) }}" class="form-control @error('period_days') is-invalid @enderror" required>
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
                    <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg me-1"></i> Create Loan</button>
                    <a href="{{ $presetCustomer ? route('customers.show', $presetCustomer) : route('collections.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const insights  = @json($customerInsights ?? []);
    const currSym   = @json(currency_symbol());
    const custSel   = document.getElementById('loanCustomerSelect');
    const amtInput  = document.getElementById('loanAmountInput');
    const typeSel   = document.getElementById('loanCollectionType');
    const daysInput = document.getElementById('loanPeriodDays');
    const box       = document.getElementById('loanInsightBox');

    function updateInsight() {
        const cid = custSel ? custSel.value : '';
        const info = cid ? insights[cid] : null;
        const amt = parseFloat(amtInput ? amtInput.value : 0) || 0;
        const cType = typeSel ? typeSel.value : 'weekly';
        const days = Math.max(1, parseInt(daysInput ? daysInput.value : 70, 10) || 70);

        if (!info && amt <= 0) {
            box && box.classList.add('d-none');
            return;
        }
        box && box.classList.remove('d-none');

        if (info) {
            document.getElementById('insRating').textContent = info.rating_label;
            document.getElementById('insPct').textContent = info.rating_percent !== null ? '(' + info.rating_percent + '%)' : '';
            document.getElementById('insLimit').textContent = info.recommended_limit;
            document.getElementById('insActive').textContent = info.active_loans;
            document.getElementById('insOutstanding').textContent = info.outstanding;
            document.getElementById('insCompleted').textContent = info.completed_loans;
        }

        const instWrap = document.getElementById('insInstallmentWrap');
        if (amt > 0) {
            let divisor = days;
            let unit = 'day';
            if (cType === 'weekly') {
                divisor = 10;
                unit = 'week (10 inst.)';
            } else if (cType === 'monthly') {
                divisor = Math.min(6, Math.max(1, Math.ceil(days / 30)));
                unit = 'month (max 6 inst.)';
            }
            const inst = (amt / divisor).toFixed(2);
            document.getElementById('insInstallment').textContent = currSym + inst + ' / ' + unit;
            instWrap && instWrap.classList.remove('d-none');
        } else {
            instWrap && instWrap.classList.add('d-none');
        }
    }

    typeSel && typeSel.addEventListener('change', function () {
        if (daysInput) {
            const cur = parseInt(daysInput.value, 10);
            if ([70, 100, 180].includes(cur) || !cur) {
                daysInput.value = typeSel.value === 'weekly' ? 70 : (typeSel.value === 'monthly' ? 180 : 100);
            }
        }
        updateInsight();
    });

    custSel && custSel.addEventListener('change', updateInsight);
    amtInput && amtInput.addEventListener('input', updateInsight);
    daysInput && daysInput.addEventListener('input', updateInsight);
    updateInsight();
})();
</script>
@endpush
