{{-- Mobile Quick Search Modal --}}
<div class="modal fade modal-bottom-sheet modal-drawer" id="quickSearchModal" tabindex="-1" aria-labelledby="quickSearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="sheet-drag-handle d-md-none"></div>
            <div class="modal-header border-0 pb-1">
                <h6 class="modal-title fw-bold" id="quickSearchModalLabel">
                    <i class="bi bi-search text-brand me-1"></i> Quick Search
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-1">
                <form action="{{ route('customers.index') }}" method="GET" id="mobileQuickSearchForm">
                    <div class="input-group mb-2">
                        <input type="text" name="search" id="mobileQuickSearchInput" class="form-control"
                               placeholder="Search customer name, phone, code…" required>
                        <button type="submit" class="btn btn-brand">Go</button>
                    </div>
                </form>
                <div class="d-flex gap-2 flex-wrap mt-2">
                    <a href="{{ route('customers.index') }}" class="btn btn-soft btn-sm flex-grow-1" data-bs-dismiss="modal">All Customers</a>
                    <a href="{{ route('transactions.index') }}" class="btn btn-soft btn-sm flex-grow-1" data-bs-dismiss="modal">Transactions</a>
                    <a href="{{ route('reports.today-collections') }}" class="btn btn-soft btn-sm flex-grow-1" data-bs-dismiss="modal">Route Map</a>
                </div>
            </div>
        </div>
    </div>
</div>

@can('manage-transactions')
{{-- Global Quick Entry / Collect Drawer (slide-up bottom sheet on mobile, right slide-over drawer on desktop) --}}
<div class="modal fade modal-bottom-sheet modal-drawer" id="quickCollectModal" tabindex="-1" aria-labelledby="quickCollectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="sheet-drag-handle d-md-none"></div>
            <div class="modal-header pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="quickCollectModalLabel">
                        <i class="bi bi-lightning-charge-fill text-brand me-1"></i> Quick Entry
                    </h6>
                    <div class="small text-muted" id="qcGpsStatus">
                        <i class="bi bi-geo-alt"></i> Capturing GPS &amp; timestamp…
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{-- Step 1 & 2 Form --}}
                <form id="quickCollectForm" data-no-pjax>
                    <input type="hidden" name="customer_id" id="qcCustomerId">
                    <input type="hidden" name="transaction_type" id="qcTxnType" value="payment">
                    <input type="hidden" name="collector_lat" id="qcLat">
                    <input type="hidden" name="collector_lng" id="qcLng">

                    <div class="mb-3">
                        <label class="form-label fw-semibold mb-1">Entry Type</label>
                        <div class="seg-pills" id="qcTypePills">
                            <button type="button" class="seg-pill-btn is-in" data-qc-type="payment">
                                <x-lucide name="arrow-down-left" size="15" /> Collected (IN)
                            </button>
                            <button type="button" class="seg-pill-btn" data-qc-type="credit">
                                <x-lucide name="arrow-up-right" size="15" /> Given (OUT)
                            </button>
                        </div>
                    </div>

                    <hr class="my-2 opacity-50">

                    <div class="mb-3">
                        <label class="form-label fw-semibold mb-1">1. Select Customer</label>
                        <div class="input-group mb-2">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="qcSearchInput" class="form-control"
                                   placeholder="Type name, phone, or code…" autocomplete="off">
                        </div>
                        <div id="qcSelectedBadge" class="alert alert-success py-2 px-3 small d-none mb-2 d-flex justify-content-between align-items-center">
                            <div>
                                <strong id="qcSelectedName"></strong>
                                <div class="text-muted tabular-nums" style="font-size:.75rem" id="qcSelectedMeta"></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="qcChangeCustBtn">Change</button>
                        </div>
                        <div id="qcCustomerList" class="list-group" style="max-height:190px;overflow-y:auto;"></div>
                    </div>

                    <hr class="my-2 opacity-50">

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold mb-0" for="qcAmountInput">2. Amount</label>
                            <button type="button" id="qcUseSuggestedBtn" class="btn btn-link btn-sm p-0 text-decoration-none d-none tabular-nums"></button>
                        </div>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light fw-bold text-secondary tabular-nums">₹</span>
                            <input type="number" step="0.01" min="0.01" inputmode="decimal"
                                   name="amount" id="qcAmountInput" class="form-control fw-bold tabular-nums"
                                   placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold mb-1" for="qcDateInput">3. Date</label>
                        <div class="d-flex gap-2 align-items-center">
                            <input type="date" name="transaction_date" id="qcDateInput"
                                   value="{{ now()->toDateString() }}"
                                   max="{{ now()->toDateString() }}"
                                   class="form-control flex-grow-1" style="min-height:44px" required>
                            <button type="button" id="qcTodayBtn" class="btn btn-brand btn-sm px-3" style="min-height:44px">Today</button>
                            <button type="button" id="qcYesterdayBtn" class="btn btn-soft btn-sm px-3" style="min-height:44px">Yesterday</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold mb-1">Method</label>
                        <div class="d-flex gap-2">
                            @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'bank' => 'Bank'] as $val => $lbl)
                                <input type="radio" class="btn-check" name="payment_method" id="qcMethod_{{ $val }}" value="{{ $val }}" @checked($val === 'cash')>
                                <label class="btn btn-outline-secondary flex-grow-1 d-flex align-items-center justify-content-center" for="qcMethod_{{ $val }}" style="min-height:44px">
                                    {{ $lbl }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <button type="submit" id="qcSubmitBtn" class="btn btn-brand w-100 fw-semibold" style="min-height:48px">
                        <i class="bi bi-check-circle-fill me-1"></i> Save Collection
                    </button>
                </form>

                {{-- Success state with instant WhatsApp Receipt --}}
                <div id="qcSuccessView" class="text-center py-2 d-none">
                    <div class="mb-2 text-success" style="font-size:2.5rem"><i class="bi bi-check-circle-fill"></i></div>
                    <h6 class="fw-bold mb-1" id="qcDoneTitle">Entry Saved!</h6>
                    <p class="small text-muted mb-3 tabular-nums" id="qcDoneDetails"></p>
                    <div class="d-grid gap-2">
                        <a href="#" id="qcWhatsappBtn" target="_blank" rel="external noopener" data-no-pjax
                           class="btn btn-success fw-semibold d-none" style="min-height:46px">
                            <i class="bi bi-whatsapp me-1"></i> Send WhatsApp Receipt
                        </a>
                        <button type="button" id="qcAnotherBtn" class="btn btn-brand" style="min-height:46px">
                            Record Another
                        </button>
                        <button type="button" class="btn btn-soft" data-bs-dismiss="modal" style="min-height:44px">
                            Done
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endcan
