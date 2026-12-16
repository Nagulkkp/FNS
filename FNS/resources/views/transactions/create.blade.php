@extends('layouts.app')
@section('title', 'New Transaction')

@section('content')
    @php $backUrl = $redirectTo ?: safe_return_url(route('transactions.index')); @endphp
    <x-page-header title="Record Transaction" icon="bi-plus-circle">
        <a href="{{ $backUrl }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('transactions.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('transactions.store') }}" method="POST">
                @csrf
                @if($redirectTo)
                    <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
                @endif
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
                        <select name="customer_id" id="customerSelect" class="form-select @error('customer_id') is-invalid @enderror">
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $presetCustomer)==$c->id)>{{ party_name($c) }} ({{ $c->customer_code }})</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-8 d-none" id="supplierWrap">
                        <label class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
                            <option value="">Select supplier</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" @selected(old('supplier_id', $presetSupplier)==$s->id)>{{ party_name($s) }} ({{ $s->supplier_code }})</option>
                            @endforeach
                        </select>
                        @error('supplier_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-12 d-none" id="ledgerWrap">
                        <label class="form-label">Target Loan / Ledger</label>
                        <select name="ledger_id" id="ledgerSelect" class="form-select">
                            <option value="">Auto (Primary Ledger)</option>
                        </select>
                        <div class="form-text">Choose a specific active loan when recording a payment, or leave on Auto for general ledger entries.</div>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label">Transaction Type <span class="text-danger">*</span></label>
                        <div class="seg-pills seg-pills--3 mb-1" id="txnTypePills">
                            <button type="button" class="seg-pill-btn" data-txn-type="payment">Collected (IN)</button>
                            <button type="button" class="seg-pill-btn" data-txn-type="credit">Given (OUT)</button>
                            <button type="button" class="seg-pill-btn" data-txn-type="debit">Adj.</button>
                        </div>
                        <select name="transaction_type" id="txnTypeSelect" class="form-select visually-hidden" tabindex="-1" aria-label="Transaction Type">
                            <option value="credit" @selected(old('transaction_type', $presetType)==='credit')>Credit (You Gave)</option>
                            <option value="debit" @selected(old('transaction_type', $presetType)==='debit')>Debit (Adjustment)</option>
                            <option value="payment" @selected(old('transaction_type', $presetType)==='payment')>Payment (You Got)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold tabular-nums">₹</span>
                            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control fw-bold tabular-nums @error('amount') is-invalid @enderror" required>
                        </div>
                        @error('amount') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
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
                    <div class="col-12">
                        <input type="hidden" name="collector_lat" id="collectorLatInput" value="{{ old('collector_lat') }}">
                        <input type="hidden" name="collector_lng" id="collectorLngInput" value="{{ old('collector_lng') }}">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" id="captureCollectorGpsBtn" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-geo-alt me-1"></i> Capture My GPS Location
                            </button>
                            <span id="collectorGpsStatus" class="small text-muted">
                                Optional: records collector coordinates when logging a payment.
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-brand">Save Transaction</button>
                    <a href="{{ $backUrl }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const typeSel     = document.getElementById('ledgerType');
    const custSel     = document.getElementById('customerSelect');
    const txnTypeSel  = document.getElementById('txnTypeSelect');
    const ledgerWrap  = document.getElementById('ledgerWrap');
    const ledgerSel   = document.getElementById('ledgerSelect');
    const ledgersMap  = @json($customerLedgers ?? []);
    const presetLdg   = @json(old('ledger_id', $presetLedger ?? null));

    function populateLedgers() {
        const isCustomer = typeSel.value === 'customer';
        const cid = custSel ? custSel.value : '';
        const list = (isCustomer && cid && ledgersMap[cid]) ? ledgersMap[cid] : [];

        if (!isCustomer || !list.length) {
            ledgerWrap.classList.add('d-none');
            ledgerSel.innerHTML = '<option value="">Auto (Primary Ledger)</option>';
            return;
        }

        ledgerWrap.classList.remove('d-none');
        ledgerSel.innerHTML = '<option value="">Auto (Primary Ledger)</option>';
        let activeLoanId = null;

        list.forEach(function (item) {
            const opt = document.createElement('option');
            opt.value = item.id;
            opt.textContent = item.label;
            ledgerSel.appendChild(opt);
            if (item.is_loan && item.status === 'active' && !activeLoanId) {
                activeLoanId = String(item.id);
            }
        });

        if (presetLdg && list.some(i => String(i.id) === String(presetLdg))) {
            ledgerSel.value = String(presetLdg);
        } else if ((txnTypeSel.value === 'payment' || txnTypeSel.value === 'debit') && activeLoanId) {
            ledgerSel.value = activeLoanId;
        }
    }

    function toggleParty() {
        const isCustomer = typeSel.value === 'customer';
        document.getElementById('customerWrap').classList.toggle('d-none', !isCustomer);
        document.getElementById('supplierWrap').classList.toggle('d-none', isCustomer);
        populateLedgers();
    }

    typeSel.addEventListener('change', toggleParty);
    custSel && custSel.addEventListener('change', populateLedgers);
    txnTypeSel && txnTypeSel.addEventListener('change', populateLedgers);
    toggleParty();

    // Segmented pills synced to #txnTypeSelect
    const txnTypePills = document.querySelectorAll('[data-txn-type]');
    function syncTxnPills() {
        const val = txnTypeSel ? txnTypeSel.value : 'payment';
        txnTypePills.forEach(function (btn) {
            const match = btn.dataset.txnType === val;
            btn.classList.toggle('is-in', match && val === 'payment');
            btn.classList.toggle('is-out', match && val === 'credit');
            btn.classList.toggle('is-adj', match && val === 'debit');
        });
    }
    txnTypePills.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!txnTypeSel) return;
            txnTypeSel.value = btn.dataset.txnType;
            syncTxnPills();
            populateLedgers();
        });
    });
    syncTxnPills();

    // Optional collector GPS capture
    const gpsBtn = document.getElementById('captureCollectorGpsBtn');
    const gpsStatus = document.getElementById('collectorGpsStatus');
    const cLat = document.getElementById('collectorLatInput');
    const cLng = document.getElementById('collectorLngInput');
    function fillGps(silent) {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(function (pos) {
            if (cLat) cLat.value = pos.coords.latitude.toFixed(8);
            if (cLng) cLng.value = pos.coords.longitude.toFixed(8);
            if (gpsStatus) gpsStatus.innerHTML = '<span class="text-success tabular-nums"><i class="bi bi-check-circle-fill me-1"></i>GPS captured (' + cLat.value + ', ' + cLng.value + ')</span>';
            if (!silent) window.showToast && window.showToast('GPS coordinates captured.', 'info');
        }, function () {
            if (!silent && gpsStatus) gpsStatus.innerHTML = '<span class="text-danger">Unable to retrieve GPS location.</span>';
        }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    }
    gpsBtn && gpsBtn.addEventListener('click', function () { fillGps(false); });
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(function (res) {
            if (res.state === 'granted') fillGps(true);
        }).catch(function () {});
    }
})();
</script>
@endpush
