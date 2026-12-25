@extends('layouts.app')
@section('title', 'Simple Collection')

@push('styles')
<style>
    .sc-shell {
        max-width: 720px;
        margin: 0 auto;
        padding-bottom: 5.5rem;
    }
    .sc-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: .9rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        overflow: hidden;
    }
    /* Khatabook-style top tabs */
    .sc-tabs {
        display: flex;
        border-bottom: 1px solid #e5e7eb;
        padding: 0 .75rem;
        gap: .25rem;
        background: #fff;
    }
    .sc-tab {
        position: relative;
        flex: 1 1 0;
        border: 0;
        background: transparent;
        padding: .85rem .5rem;
        font-size: .88rem;
        font-weight: 600;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .38rem;
        cursor: pointer;
        white-space: nowrap;
        transition: color .15s ease;
    }
    .sc-tab.is-active {
        color: #1d4ed8;
    }
    .sc-tab.is-active::after {
        content: '';
        position: absolute;
        left: 12%;
        right: 12%;
        bottom: -1px;
        height: 2.5px;
        background: #1d4ed8;
        border-radius: 999px;
    }
    .sc-tab__count {
        font-size: .7rem;
        font-weight: 700;
        padding: .1rem .42rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }
    .sc-tab.is-active .sc-tab__count {
        background: #dbeafe;
        color: #1d4ed8;
    }

    /* Compact summary strip */
    .sc-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem .85rem;
        padding: .75rem .9rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
    }
    .sc-summary__metrics {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .35rem .95rem;
        font-size: .83rem;
        color: #475569;
    }
    .sc-summary__metrics strong {
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .sc-report-btn {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .42rem .75rem;
        border-radius: .55rem;
        border: 1px solid #bfdbfe;
        background: #fff;
        color: #1d4ed8;
        font-size: .8rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        min-height: 36px;
    }
    .sc-report-btn:hover { background: #eff6ff; color: #1e40af; }

    /* Khatabook-style 3-control bar */
    .sc-controls {
        padding: .75rem .9rem;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
        display: grid;
        grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr) minmax(0, 1fr);
        gap: .55rem;
    }
    .sc-field-label {
        display: block;
        font-size: .72rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: .25rem;
    }
    .sc-search-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .sc-search-wrap i.bi-search {
        position: absolute;
        left: .68rem;
        color: #64748b;
        font-size: .84rem;
        pointer-events: none;
    }
    .sc-search-input {
        width: 100%;
        height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: .55rem;
        padding: .4rem 2rem .4rem 2.1rem;
        font-size: 16px;
        background: #fff;
        color: #0f172a;
    }
    .sc-search-input:focus,
    .sc-select:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .14);
    }
    .sc-clear-btn {
        position: absolute;
        right: .35rem;
        width: 28px;
        height: 28px;
        border: 0;
        background: transparent;
        color: #94a3b8;
        display: none;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    .sc-clear-btn.show { display: inline-flex; }
    .sc-select {
        width: 100%;
        height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: .55rem;
        padding: .35rem .55rem;
        font-size: .84rem;
        color: #0f172a;
        background: #fff;
    }
    @media (max-width: 575.98px) {
        .sc-controls {
            grid-template-columns: 1fr 1fr;
            gap: .5rem;
        }
        .sc-control--search {
            grid-column: 1 / -1;
        }
        .sc-select {
            font-size: 15px;
        }
    }

    /* List header & clean Khatabook rows */
    .sc-list-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .48rem .9rem;
        background: #f8fafc;
        border-bottom: 1px solid #e5e7eb;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .05em;
        color: #64748b;
        text-transform: uppercase;
    }
    .sc-list {
        background: #fff;
    }
    .sc-row {
        width: 100%;
        border: 0;
        border-bottom: 1px solid #f1f5f9;
        background: #fff;
        padding: .78rem .9rem;
        display: flex;
        align-items: center;
        gap: .75rem;
        text-align: left;
        cursor: pointer;
        transition: background .12s ease;
    }
    .sc-row:hover, .sc-row:active { background: #f8fafc; }
    .sc-row.is-paid-today { background: #f0fdf4; border-left: 3px solid #16a34a; }
    .sc-row.is-paid-today:hover { background: #dcfce7; }
    .sc-row.is-new-loan { background: #eff6ff; border-left: 3px solid #2563eb; }
    .sc-row.is-new-loan:hover { background: #dbeafe; }
    .sc-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .sc-row__main {
        flex: 1 1 auto;
        min-width: 0;
    }
    .sc-row__name {
        font-size: .92rem;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sc-row__sub {
        font-size: .74rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 1px;
    }
    .sc-row__sub .is-paid-text {
        color: #059669;
        font-weight: 600;
    }
    .sc-row__sub .is-overdue-text {
        color: #dc2626;
        font-weight: 600;
    }
    .sc-row__sub .is-loan-text {
        color: #1d4ed8;
        font-weight: 600;
    }
    .sc-row__amt {
        text-align: right;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }
    .sc-row__val {
        font-size: .94rem;
        font-weight: 700;
        line-height: 1.2;
    }
    .sc-row__val.is-due { color: #dc2626; }
    .sc-row__val.is-done { color: #059669; }
    .sc-row__val.is-zero { color: #475569; }
    .sc-row__cap {
        font-size: .61rem;
        font-weight: 700;
        letter-spacing: .04em;
        color: #64748b;
        text-transform: uppercase;
        margin-top: 2px;
    }

    /* Sticky bottom bar (like Khatabook's Bulk Upload + Add Customer) */
    .sc-bottom-bar {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 66px;
        z-index: 1020;
        display: flex;
        justify-content: center;
        gap: .65rem;
        padding: .6rem .9rem;
        background: rgba(255, 255, 255, .96);
        backdrop-filter: blur(8px);
        border-top: 1px solid #e2e8f0;
        box-shadow: 0 -4px 16px rgba(15, 23, 42, .06);
    }
    @media (min-width: 1024px) {
        .sc-bottom-bar {
            bottom: 0;
            left: 250px;
        }
    }
    .sc-bottom-bar .btn {
        border-radius: .6rem;
        font-weight: 600;
        font-size: .85rem;
        min-height: 40px;
        padding: .45rem 1.1rem;
        display: inline-flex;
        align-items: center;
        gap: .35rem;
    }
    .sc-btn-primary {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #fff;
    }
    .sc-btn-primary:hover { background: #1e40af; border-color: #1e40af; color: #fff; }
    .sc-btn-outline {
        background: #fff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
    }
    .sc-btn-outline:hover { background: #eff6ff; color: #1e40af; }

    /* Bottom sheet styling */
    .sc-sheet-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .45rem;
    }
    .sc-sheet-stat {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: .55rem;
        padding: .42rem .5rem;
        text-align: center;
    }
    .sc-sheet-stat__lbl {
        font-size: .6rem;
        font-weight: 700;
        letter-spacing: .04em;
        color: #64748b;
        text-transform: uppercase;
    }
    .sc-sheet-stat__val {
        font-size: .84rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: #0f172a;
    }
    .sc-entry-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .5rem .65rem;
        border: 1px solid #e2e8f0;
        border-radius: .55rem;
        background: #f8fafc;
        margin-bottom: .4rem;
    }
</style>
@endpush

@section('content')
<div class="sc-shell">
    <div class="sc-card">
        {{-- Top Tabs (All default so paid customers & today's loans stay visible) --}}
        <div class="sc-tabs" role="tablist">
            <button type="button" class="sc-tab is-active" data-sc-tab="all" role="tab" aria-selected="true">
                All <span class="sc-tab__count" id="scCountAll">0</span>
            </button>
            <button type="button" class="sc-tab" data-sc-tab="pending" role="tab" aria-selected="false">
                Pending <span class="sc-tab__count" id="scCountPending">0</span>
            </button>
            <button type="button" class="sc-tab" data-sc-tab="collected" role="tab" aria-selected="false">
                Paid <span class="sc-tab__count" id="scCountCollected">0</span>
            </button>
            <button type="button" class="sc-tab" data-sc-tab="loans" role="tab" aria-selected="false">
                Loan <span class="sc-tab__count" id="scCountLoans">0</span>
            </button>
        </div>

        {{-- Summary Strip + View Report --}}
        <div class="sc-summary">
            <div class="sc-summary__metrics">
                <span>Today: <strong class="text-success" id="scSumToday">{{ $currency }}0</strong> <i class="bi bi-arrow-down-left text-success"></i></span>
                <span>Given: <strong class="text-primary" id="scSumGiven">{{ $currency }}0</strong> <i class="bi bi-arrow-up-right text-primary"></i></span>
                <span>Pending: <strong class="text-danger" id="scSumPending">{{ $currency }}0</strong></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-soft py-1 px-2" id="scGpsBtn" style="min-height:34px;font-size:.74rem" title="GPS for collection tracking">
                    <i class="bi bi-geo-alt"></i> <span id="scGpsLabel">GPS</span>
                </button>
                <a href="{{ route('reports.today-collections') }}" class="sc-report-btn">
                    <i class="bi bi-file-earmark-text"></i> View Report
                </a>
            </div>
        </div>

        {{-- 3-Control Search / Filter / Sort Bar --}}
        <div class="sc-controls">
            <div class="sc-control--search">
                <label class="sc-field-label" for="scSearchInput">Search for customers</label>
                <div class="sc-search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="search" id="scSearchInput" class="sc-search-input" placeholder="Name or Phone Number" autocomplete="off">
                    <button type="button" id="scClearSearch" class="sc-clear-btn" aria-label="Clear search">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <div>
                <label class="sc-field-label" for="scFilterSelect">Filter By</label>
                <select id="scFilterSelect" class="sc-select" data-no-search>
                    <option value="">All (No Nill)</option>
                    <option value="due_today">Due Today</option>
                    <option value="overdue">Overdue</option>
                    <option value="missing">Nill / Missing</option>
                    <option value="include_nill">Include Nill</option>
                    @foreach($areas as $area)
                        <option value="area:{{ $area->id }}">{{ $area->code }}{{ $area->name ? ' — ' . $area->name : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="sc-field-label" for="scSortSelect">Sort By</label>
                <select id="scSortSelect" class="sc-select" data-no-search>
                    <option value="route">Route Order</option>
                    <option value="recent">Recent Activity</option>
                    <option value="name">Name A → Z</option>
                    <option value="high">Amount High → Low</option>
                    <option value="low">Amount Low → High</option>
                </select>
            </div>
        </div>

        {{-- Column Header --}}
        <div class="sc-list-head">
            <span>Name</span>
            <span>Amount</span>
        </div>

        {{-- Rows Container --}}
        <div class="sc-list" id="scListBody"></div>

        {{-- Load More --}}
        <div class="text-center py-3 border-top bg-light d-none" id="scMoreWrap">
            <button type="button" class="btn btn-soft btn-sm px-4" id="scMoreBtn">Show More</button>
            <div class="small text-muted mt-1" id="scMoreInfo"></div>
        </div>
    </div>
</div>

{{-- Sticky Action Footer --}}
<div class="sc-bottom-bar">
    <a href="{{ route('collections.index') }}" class="btn sc-btn-outline">
        <i class="bi bi-table"></i> Full Table
    </a>
    <a href="{{ route('loans.create') }}" class="btn sc-btn-primary">
        <i class="bi bi-plus-lg"></i> New Loan
    </a>
</div>

{{-- Tap-Row Quick Collect Bottom Sheet --}}
<div class="modal fade modal-drawer" id="scCollectModal" tabindex="-1" aria-labelledby="scModalName" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <div class="min-w-0">
                    <h6 class="modal-title fw-bold text-truncate mb-0" id="scModalName">Customer</h6>
                    <div class="small text-muted text-truncate" id="scModalMeta"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-3 py-3">
                <div class="sc-sheet-stats mb-3">
                    <div class="sc-sheet-stat">
                        <div class="sc-sheet-stat__lbl">Loan</div>
                        <div class="sc-sheet-stat__val" id="scStatLoan">—</div>
                    </div>
                    <div class="sc-sheet-stat">
                        <div class="sc-sheet-stat__lbl">Paid</div>
                        <div class="sc-sheet-stat__val text-success" id="scStatPaid">—</div>
                    </div>
                    <div class="sc-sheet-stat">
                        <div class="sc-sheet-stat__lbl">Remaining</div>
                        <div class="sc-sheet-stat__val text-danger" id="scStatRem">—</div>
                    </div>
                </div>

                <div class="d-flex gap-2 mb-3 flex-wrap">
                    <a href="#" id="scLinkCust" class="btn btn-brand btn-sm flex-grow-1" data-sc-close-modal><i class="bi bi-person-lines-fill me-1"></i>All Loans / Profile</a>
                    <a href="#" id="scLinkLoan" class="btn btn-soft btn-sm flex-grow-1" data-sc-close-modal><i class="bi bi-cash-stack me-1"></i>This Loan</a>
                    <a href="#" id="scLinkEditLoan" class="btn btn-outline-primary btn-sm d-none" data-sc-close-modal><i class="bi bi-pencil me-1"></i>Edit Loan</a>
                    <a href="#" id="scLinkNav" target="_blank" rel="external noopener" data-no-pjax class="btn btn-outline-primary btn-sm d-none"><i class="bi bi-cursor-fill"></i></a>
                </div>
                <div id="scNewLoanBanner" class="alert alert-primary py-2 px-3 small mb-3 d-none"></div>

                <form id="scCollectForm">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1" for="scAmtInput">Collection Amount</label>
                        <div class="input-group">
                            <span class="input-group-text fw-bold">{{ $currency }}</span>
                            <input type="number" step="0.01" min="0.01" id="scAmtInput" class="form-control fw-bold" placeholder="0.00" required inputmode="decimal">
                        </div>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-soft btn-sm flex-grow-1" id="scPresetInst">Inst</button>
                            <button type="button" class="btn btn-outline-success btn-sm flex-grow-1" id="scPresetFull">Full</button>
                        </div>
                    </div>

                    <div class="row g-2 mb-2 mt-1">
                        <div class="col-7">
                            <label class="form-label small fw-semibold mb-1" for="scDateInput">Date</label>
                            <input type="date" id="scDateInput" class="form-control form-control-sm" value="{{ $todayIso }}" max="{{ $todayIso }}">
                        </div>
                        <div class="col-5 d-flex align-items-end gap-1">
                            <button type="button" class="btn btn-brand btn-sm flex-grow-1 px-1" id="scDateToday">Today</button>
                            <button type="button" class="btn btn-soft btn-sm flex-grow-1 px-1" id="scDateYest">Yest.</button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Method</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="scMethod" id="scM_cash" value="cash" checked>
                            <label class="btn btn-outline-secondary btn-sm" for="scM_cash">Cash</label>
                            <input type="radio" class="btn-check" name="scMethod" id="scM_upi" value="upi">
                            <label class="btn btn-outline-secondary btn-sm" for="scM_upi">UPI</label>
                            <input type="radio" class="btn-check" name="scMethod" id="scM_bank" value="bank">
                            <label class="btn btn-outline-secondary btn-sm" for="scM_bank">Bank</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-bold py-2" id="scSaveBtn">
                        <i class="bi bi-check-circle me-1"></i> Save Collection
                    </button>
                    <div class="text-center mt-2 small text-muted" id="scModalGpsHint">
                        <i class="bi bi-geo-alt"></i> Location will be saved automatically when GPS is enabled.
                    </div>
                </form>

                {{-- Today's Entries (Edit / Delete inline) --}}
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-bold text-muted mb-2">
                        <i class="bi bi-clock-history me-1"></i> Today's Entries
                    </div>
                    <div id="scEntriesBox" class="small text-muted">No entries today.</div>
                </div>

                {{-- All Customer Loans (Active + Completed) --}}
                <div class="mt-3 pt-3 border-top">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="small fw-bold text-muted">
                            <i class="bi bi-journals me-1"></i> All Customer Loans (<span id="scAllLoansCount">0</span>)
                        </div>
                        <a href="#" id="scViewAllLoansLink" class="small fw-semibold text-decoration-none" data-sc-close-modal>Full Profile →</a>
                    </div>
                    <div id="scAllLoansBox"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const ROWS = @json($rows);
    const CURRENCY = @json($currency);
    const TODAY_ISO = @json($todayIso);
    const YEST_ISO = @json($yesterdayIso);
    const SIMPLE_RETURN_TO = encodeURIComponent(@json(route('collections.simple')));
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const PAGE_STEP = 60;
    const customerLoansCache = new Map();

    // Compute repeated URLs client-side from numeric IDs (cuts payload by >60%)
    const rowLoanUrl = (r) => `/loans/${r.id}?return_to=${SIMPLE_RETURN_TO}`;
    const rowEditLoanUrl = (r) => `/loans/${r.id}/edit?return_to=${SIMPLE_RETURN_TO}`;
    const rowCustomerUrl = (r) => r.customer_id ? `/customers/${r.customer_id}?from=collections&return_to=${SIMPLE_RETURN_TO}` : '#';
    const rowCollectUrl = (r) => `/collections/${r.id}/collect`;
    const rowEntriesUrl = (r) => `/collections/${r.id}/today-entries`;
    const rowNavUrl = (r) => (r.lat !== null && r.lng !== null) ? `https://www.google.com/maps/dir/?api=1&destination=${r.lat},${r.lng}` : '';

    const PASTELS = [
        ['#dcfce7', '#15803d'],
        ['#fce7f3', '#be185d'],
        ['#e0e7ff', '#4338ca'],
        ['#ffedd5', '#c2410c'],
        ['#e0f2fe', '#0369a1'],
        ['#f3e8ff', '#7e22ce'],
    ];

    const state = {
        tab: 'all',
        search: '',
        filter: '',
        sort: 'route',
        limit: PAGE_STEP,
        activeLoan: null,
        coords: null,
    };

    const $ = (id) => document.getElementById(id);
    const listBody = $('scListBody');
    if (!listBody) return;

    function fmt(n) {
        const val = Math.abs(Number(n) || 0);
        return CURRENCY + val.toLocaleString('en-IN', { maximumFractionDigits: 2, minimumFractionDigits: val % 1 ? 2 : 0 });
    }

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function agoLabel(iso) {
        if (!iso) return '';
        const d1 = new Date(TODAY_ISO + 'T00:00:00');
        const d2 = new Date(iso + 'T00:00:00');
        const days = Math.round((d1 - d2) / 86400000);
        if (days <= 0) return 'today';
        if (days === 1) return 'a day ago';
        if (days < 30) return `${days} days ago`;
        const mo = Math.floor(days / 30);
        return mo === 1 ? '1 month ago' : `${mo} months ago`;
    }

    function avatarStyle(row) {
        if (row.today_count > 0) return ['#dcfce7', '#15803d'];
        if (row.today_disbursed > 0) return ['#dbeafe', '#1d4ed8'];
        if (row.is_overdue) return ['#fee2e2', '#b91c1c'];
        const idx = Math.abs((row.customer_id || row.id) % PASTELS.length);
        return PASTELS[idx];
    }

    function matchesFilter(row) {
        const f = state.filter;
        const hasSearch = state.search.length > 0;
        if (f === 'missing') return row.is_missing;
        if (f === 'include_nill') return true;
        if (f === 'due_today') return !row.is_missing && row.is_due_today;
        if (f === 'overdue') return !row.is_missing && row.is_overdue;
        if (f.startsWith('area:')) {
            const aid = parseInt(f.slice(5), 10);
            return row.area_id === aid && (hasSearch || !row.is_missing);
        }
        return hasSearch || !row.is_missing;
    }

    function matchesSearch(row) {
        if (!state.search) return true;
        const q = state.search.toLowerCase();
        return row.name.toLowerCase().includes(q)
            || row.phone.toLowerCase().includes(q)
            || row.area_code.toLowerCase().includes(q)
            || row.ledger_no.toLowerCase().includes(q);
    }

    function sortRows(arr) {
        return arr.slice().sort((a, b) => {
            switch (state.sort) {
                case 'name':
                    return a.name.localeCompare(b.name);
                case 'high':
                    return (b.remaining - a.remaining) || a.name.localeCompare(b.name);
                case 'low':
                    return (a.remaining - b.remaining) || a.name.localeCompare(b.name);
                case 'recent':
                    return (b.last_date || '').localeCompare(a.last_date || '') || (b.id - a.id);
                default: // exact Daily Collection route order
                    return (a.route_idx - b.route_idx);
            }
        });
    }

    function updateSummaryAndCounts(base) {
        const pendingRows = base.filter((r) => r.status === 'active' && r.remaining > 0.009 && r.today_count === 0);
        const collectedRows = base.filter((r) => r.today_count > 0);
        const loanRows = base.filter((r) => r.today_disbursed > 0);
        const todaySum = base.reduce((s, r) => s + (Number(r.today_amount) || 0), 0);
        const givenSum = base.reduce((s, r) => s + (Number(r.today_disbursed) || 0), 0);
        const pendingSum = pendingRows.reduce((s, r) => s + (Number(r.remaining) || 0), 0);

        $('scCountAll').textContent = base.length;
        $('scCountPending').textContent = pendingRows.length;
        $('scCountCollected').textContent = collectedRows.length;
        $('scCountLoans').textContent = loanRows.length;
        $('scSumToday').textContent = fmt(todaySum);
        $('scSumGiven').textContent = fmt(givenSum);
        $('scSumPending').textContent = fmt(pendingSum);
    }

    function render() {
        const base = ROWS.filter((r) => matchesFilter(r) && matchesSearch(r));
        updateSummaryAndCounts(base);

        let visible = base;
        if (state.tab === 'pending') {
            visible = base.filter((r) => r.status === 'active' && r.remaining > 0.009 && r.today_count === 0);
        } else if (state.tab === 'collected') {
            visible = base.filter((r) => r.today_count > 0);
        } else if (state.tab === 'loans') {
            visible = base.filter((r) => r.today_disbursed > 0);
        }

        visible = sortRows(visible);
        const sliced = visible.slice(0, state.limit);

        if (sliced.length === 0) {
            listBody.innerHTML = `<div class="text-center text-muted py-5 px-3">
                <i class="bi bi-inbox" style="font-size:2rem;opacity:.35"></i>
                <div class="small mt-2">No customers match this view.</div>
            </div>`;
        } else {
            listBody.innerHTML = sliced.map((r) => {
                const [bg, fg] = avatarStyle(r);
                const letter = (r.name || '?').charAt(0).toUpperCase();
                let subParts = [];
                if (r.area_code) subParts.push(esc(r.area_code));
                if (r.today_count > 0) {
                    subParts.push(`<span class="is-paid-text"><i class="bi bi-check-circle-fill"></i> Paid ${fmt(r.today_amount)} today</span>`);
                }
                if (r.today_disbursed > 0) {
                    subParts.push(`<span class="is-loan-text"><i class="bi bi-plus-circle-fill"></i> Loan ${fmt(r.today_disbursed)} today</span>`);
                }
                if (r.today_count === 0 && r.today_disbursed === 0) {
                    if (r.is_overdue) {
                        subParts.push(`<span class="is-overdue-text">Overdue</span>`);
                    } else {
                        const ago = agoLabel(r.last_date);
                        if (ago) subParts.push(esc(ago));
                    }
                }
                if (r.is_missing) subParts.push('Nill');

                const rowCls = r.today_count > 0 ? 'is-paid-today' : (r.today_disbursed > 0 ? 'is-new-loan' : '');
                const valClass = r.remaining <= 0.009 ? 'is-zero' : (r.today_count > 0 ? 'is-done' : 'is-due');
                const capText = r.remaining <= 0.009 ? 'SETTLED' : (r.today_count > 0 ? 'REMAINING' : (r.today_disbursed > 0 ? 'NEW LOAN' : "YOU'LL GET"));

                return `<button type="button" class="sc-row ${rowCls}" data-loan-id="${r.id}">
                    <span class="sc-avatar" style="background:${bg};color:${fg}">${esc(letter)}</span>
                    <span class="sc-row__main">
                        <span class="sc-row__name d-block">${esc(r.name)}</span>
                        <span class="sc-row__sub d-block">${subParts.join(' &middot; ') || esc(r.type)}</span>
                    </span>
                    <span class="sc-row__amt">
                        <span class="sc-row__val d-block ${valClass}">${r.remaining <= 0.009 ? CURRENCY + '0' : fmt(r.remaining)}</span>
                        <span class="sc-row__cap d-block">${capText}</span>
                    </span>
                </button>`;
            }).join('');
        }

        const moreWrap = $('scMoreWrap');
        if (visible.length > sliced.length) {
            moreWrap.classList.remove('d-none');
            $('scMoreInfo').textContent = `Showing ${sliced.length} of ${visible.length}`;
        } else {
            moreWrap.classList.add('d-none');
        }
    }

    // Tabs
    document.querySelectorAll('[data-sc-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-sc-tab]').forEach((b) => {
                b.classList.toggle('is-active', b === btn);
                b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
            });
            state.tab = btn.dataset.scTab;
            state.limit = PAGE_STEP;
            render();
        });
    });

    // Search / Filter / Sort
    const searchInput = $('scSearchInput');
    const clearBtn = $('scClearSearch');
    let searchTimer = null;
    searchInput.addEventListener('input', () => {
        clearBtn.classList.toggle('show', searchInput.value.trim().length > 0);
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.search = searchInput.value.trim();
            state.limit = PAGE_STEP;
            render();
        }, 120);
    });
    clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        clearBtn.classList.remove('show');
        state.search = '';
        state.limit = PAGE_STEP;
        render();
        searchInput.focus();
    });
    $('scFilterSelect').addEventListener('change', (e) => {
        state.filter = e.target.value;
        state.limit = PAGE_STEP;
        render();
    });
    $('scSortSelect').addEventListener('change', (e) => {
        state.sort = e.target.value;
        render();
    });
    $('scMoreBtn').addEventListener('click', () => {
        state.limit += PAGE_STEP;
        render();
    });

    // GPS tracking (silent check + button toggle + live save hint)
    function updateGpsHint() {
        const hint = $('scModalGpsHint');
        if (!hint) return;
        if (state.coords) {
            hint.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-geo-alt-fill"></i> GPS Ready (${state.coords.lat.toFixed(5)}, ${state.coords.lng.toFixed(5)}) — will be saved with this entry</span>`;
        } else {
            hint.innerHTML = `<i class="bi bi-geo-alt"></i> Location will be captured automatically when GPS is enabled.`;
        }
    }
    function setGpsState(label, cls) {
        $('scGpsLabel').textContent = label;
        const b = $('scGpsBtn');
        b.classList.remove('btn-soft', 'btn-outline-success', 'btn-outline-danger');
        b.classList.add(cls);
        updateGpsHint();
    }
    function getGpsPromise(timeoutMs = 5000) {
        return new Promise((resolve) => {
            if (!navigator.geolocation) return resolve(null);
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    state.coords = {
                        lat: Number(pos.coords.latitude.toFixed(8)),
                        lng: Number(pos.coords.longitude.toFixed(8)),
                    };
                    setGpsState('GPS Ready', 'btn-outline-success');
                    resolve(state.coords);
                },
                () => {
                    if (!state.coords) setGpsState('GPS Off', 'btn-outline-danger');
                    resolve(null);
                },
                { enableHighAccuracy: true, timeout: timeoutMs, maximumAge: 60000 }
            );
        });
    }
    function captureGps() { getGpsPromise(8000); }
    $('scGpsBtn').addEventListener('click', captureGps);
    if (navigator.permissions?.query) {
        navigator.permissions.query({ name: 'geolocation' }).then((p) => {
            if (p.state === 'granted') captureGps();
        }).catch(() => {});
    }

    // Modal logic
    const modalEl = $('scCollectModal');
    const modal = () => bootstrap.Modal.getOrCreateInstance(modalEl);

    function syncModalStats(row) {
        $('scModalName').textContent = row.name;
        $('scModalMeta').textContent = [row.area_code, row.ledger_no, row.type].filter(Boolean).join(' · ');
        $('scStatLoan').textContent = fmt(row.loan_amount);
        $('scStatPaid').textContent = fmt(row.paid_amount);
        $('scStatRem').textContent = fmt(row.remaining);
        $('scPresetInst').textContent = `Inst: ${fmt(row.installment)}`;
        $('scPresetFull').textContent = `Full: ${fmt(row.remaining)}`;
        $('scLinkLoan').href = rowLoanUrl(row);
        $('scLinkCust').href = rowCustomerUrl(row);
        const viewAllLink = $('scViewAllLoansLink');
        if (viewAllLink) viewAllLink.href = rowCustomerUrl(row);
        loadCustomerAllLoans(row);
        const editLoanBtn = $('scLinkEditLoan');
        const newLoanBanner = $('scNewLoanBanner');
        if (row.today_disbursed > 0) {
            editLoanBtn.href = rowEditLoanUrl(row);
            editLoanBtn.classList.remove('d-none');
            newLoanBanner.innerHTML = `<i class="bi bi-plus-circle-fill me-1"></i> <strong>New loan given today:</strong> ${fmt(row.today_disbursed)} (${esc(row.ledger_no)})`;
            newLoanBanner.classList.remove('d-none');
        } else {
            editLoanBtn.classList.add('d-none');
            newLoanBanner.classList.add('d-none');
        }
        const navBtn = $('scLinkNav');
        const navUrl = rowNavUrl(row);
        if (navUrl) {
            navBtn.href = navUrl;
            navBtn.classList.remove('d-none');
        } else {
            navBtn.classList.add('d-none');
        }
    }

    async function loadTodayEntries(row) {
        const box = $('scEntriesBox');
        box.innerHTML = '<div class="small text-muted">Loading…</div>';
        try {
            const res = await fetch(rowEntriesUrl(row), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            const entries = data.entries || [];
            if (!entries.length) {
                box.innerHTML = '<div class="small text-muted">No entries recorded today.</div>';
                return;
            }
            box.innerHTML = entries.map((e) => {
                const gpsBadge = e.has_location && e.location_url
                    ? `<a href="${esc(e.location_url)}" target="_blank" rel="external noopener" data-no-pjax class="badge bg-success-subtle text-success-emphasis text-decoration-none ms-1" style="font-size:.6rem"><i class="bi bi-geo-alt-fill"></i> GPS Saved</a>`
                    : `<span class="badge bg-secondary-subtle text-secondary-emphasis ms-1" style="font-size:.6rem">No GPS</span>`;
                return `
                <div class="sc-entry-item" data-entry-id="${e.id}">
                    <div class="min-w-0">
                        <div class="fw-bold tabular-nums">${fmt(e.amount)} <span class="text-muted fw-normal text-uppercase" style="font-size:.66rem">${esc(e.method || 'cash')}</span>${gpsBadge}</div>
                        <div class="text-muted" style="font-size:.68rem">${esc(e.time)}</div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="min-height:30px" data-sc-edit="${e.id}" data-amt="${e.amount}" data-date="${esc(e.date)}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" style="min-height:30px" data-sc-del="${e.id}" title="Delete"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            `;
            }).join('');
        } catch {
            box.innerHTML = '<div class="small text-danger">Failed to load today entries.</div>';
        }
    }

    function paintCustomerAllLoans(row, list) {
        $('scAllLoansCount').textContent = list.length;
        const box = $('scAllLoansBox');
        if (!box) return;
        if (!list.length) {
            box.innerHTML = '<div class="small text-muted">No loan history found.</div>';
            return;
        }
        box.innerHTML = list.map((l) => {
            const isCurrent = l.id === row.id;
            const st = isCurrent ? row.status : l.status;
            const stLabel = isCurrent ? row.status_label : l.status_label;
            const badgeCls = st === 'completed'
                ? 'bg-success-subtle text-success-emphasis'
                : (stLabel === 'Overdue' ? 'bg-danger-subtle text-danger-emphasis' : (st === 'inactive' ? 'bg-secondary-subtle text-secondary-emphasis' : 'bg-primary-subtle text-primary-emphasis'));
            const remVal = isCurrent ? row.remaining : l.remaining;
            const paidVal = isCurrent ? row.paid_amount : l.paid_amount;
            return `<a href="${esc(l.url)}" data-sc-close-modal class="sc-entry-item text-decoration-none text-dark ${isCurrent ? 'border-primary bg-primary-subtle bg-opacity-25' : ''}">
                <div class="min-w-0">
                    <div class="fw-bold tabular-nums" style="font-size:.82rem">
                        ${esc(l.ledger_no)}
                        <span class="badge ${badgeCls} ms-1" style="font-size:.58rem">${esc(stLabel)}</span>
                        ${isCurrent ? '<span class="badge bg-primary ms-1" style="font-size:.56rem">Current</span>' : ''}
                    </div>
                    <div class="text-muted tabular-nums" style="font-size:.68rem">${esc(l.start_date)} · Loan ${fmt(l.loan_amount)} · Paid ${fmt(paidVal)}</div>
                </div>
                <div class="text-end flex-shrink-0 tabular-nums">
                    <div class="fw-bold ${remVal > 0.009 ? 'text-danger' : 'text-success'}" style="font-size:.8rem">${fmt(remVal)}</div>
                    <div class="text-muted" style="font-size:.56rem">${remVal > 0.009 ? 'LEFT' : 'DONE'}</div>
                </div>
            </a>`;
        }).join('');
    }

    async function loadCustomerAllLoans(row) {
        const box = $('scAllLoansBox');
        if (!box || !row.customer_id) return;
        const cached = customerLoansCache.get(row.customer_id);
        if (cached) {
            paintCustomerAllLoans(row, cached);
            return;
        }
        $('scAllLoansCount').textContent = '…';
        box.innerHTML = '<div class="small text-muted">Loading loan history…</div>';
        try {
            const res = await fetch(`/collections/customers/${row.customer_id}/loans`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json();
            const list = data.loans || [];
            customerLoansCache.set(row.customer_id, list);
            if (state.activeLoan && state.activeLoan.customer_id === row.customer_id) {
                paintCustomerAllLoans(state.activeLoan, list);
            }
        } catch {
            if (state.activeLoan && state.activeLoan.customer_id === row.customer_id) {
                box.innerHTML = '<div class="small text-danger">Failed to load loan history.</div>';
            }
        }
    }

    // Ensure modal & backdrop close cleanly before navigating to Loan Details / Profile
    modalEl.addEventListener('click', (e) => {
        if (e.target.closest('[data-sc-close-modal]')) {
            const inst = bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
            document.querySelectorAll('.modal-backdrop').forEach((b) => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        }
    });

    listBody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-loan-id]');
        if (!btn) return;
        const id = parseInt(btn.dataset.loanId, 10);
        const row = ROWS.find((r) => r.id === id);
        if (!row) return;
        state.activeLoan = row;
        syncModalStats(row);
        $('scAmtInput').value = row.remaining > 0.009 ? (row.installment > 0 ? row.installment : row.remaining) : '';
        $('scDateInput').value = TODAY_ISO;
        $('scDateToday').className = 'btn btn-brand btn-sm flex-grow-1 px-1';
        $('scDateYest').className = 'btn btn-soft btn-sm flex-grow-1 px-1';
        $('scM_cash').checked = true;
        modal().show();
        loadTodayEntries(row);
    });

    $('scPresetInst').addEventListener('click', () => {
        if (state.activeLoan) $('scAmtInput').value = state.activeLoan.installment;
    });
    $('scPresetFull').addEventListener('click', () => {
        if (state.activeLoan) $('scAmtInput').value = state.activeLoan.remaining;
    });
    $('scDateToday').addEventListener('click', () => {
        $('scDateInput').value = TODAY_ISO;
        $('scDateToday').className = 'btn btn-brand btn-sm flex-grow-1 px-1';
        $('scDateYest').className = 'btn btn-soft btn-sm flex-grow-1 px-1';
    });
    $('scDateYest').addEventListener('click', () => {
        $('scDateInput').value = YEST_ISO;
        $('scDateYest').className = 'btn btn-brand btn-sm flex-grow-1 px-1';
        $('scDateToday').className = 'btn btn-soft btn-sm flex-grow-1 px-1';
    });

    $('scCollectForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const row = state.activeLoan;
        if (!row) return;
        const amount = parseFloat($('scAmtInput').value);
        if (!(amount > 0)) return;

        const saveBtn = $('scSaveBtn');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

        const method = document.querySelector('input[name="scMethod"]:checked')?.value || 'cash';
        if (!state.coords && navigator.geolocation) {
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Getting GPS…';
            await getGpsPromise(3500);
            saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
        }
        const payload = {
            amount,
            payment_method: method,
            transaction_date: $('scDateInput').value || TODAY_ISO,
        };
        if (state.coords) {
            payload.collector_lat = state.coords.lat;
            payload.collector_lng = state.coords.lng;
        }

        try {
            const res = await fetch(rowCollectUrl(row), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': CSRF,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Could not save collection');
            }

            row.paid_amount = Number(data.loan.paid);
            row.remaining = Number(data.loan.remaining);
            row.status = data.loan.status;
            row.status_label = data.loan.status_label;
            row.today_count = Number(data.today.count);
            row.today_amount = Number(data.today.amount);
            row.last_date = data.transaction_date;

            customerLoansCache.delete(row.customer_id);
            syncModalStats(row);
            render();
            loadTodayEntries(row);
            window.showToast?.(`Collected ${fmt(amount)} from ${row.name}`, 'success');
            if (row.remaining <= 0.009) {
                modal().hide();
            } else {
                $('scAmtInput').value = row.installment > 0 ? Math.min(row.installment, row.remaining) : row.remaining;
            }
        } catch (err) {
            window.showToast?.(err.message || 'Save failed', 'danger');
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Save Collection';
        }
    });

    // Inline Edit / Delete inside Today's Entries
    $('scEntriesBox').addEventListener('click', async (e) => {
        const row = state.activeLoan;
        if (!row) return;

        const delBtn = e.target.closest('[data-sc-del]');
        if (delBtn) {
            const id = delBtn.dataset.scDel;
            if (!confirm('Delete this collection entry? Balance will be recalculated.')) return;
            try {
                const res = await fetch(`/collections/entries/${id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Delete failed');
                row.paid_amount = Number(data.loan.paid);
                row.remaining = Number(data.loan.remaining);
                row.status = data.loan.status;
                row.status_label = data.loan.status_label;
                row.today_count = Number(data.today.count);
                row.today_amount = Number(data.today.amount);
                customerLoansCache.delete(row.customer_id);
                syncModalStats(row);
                render();
                loadTodayEntries(row);
                window.showToast?.('Entry deleted', 'success');
            } catch (err) {
                window.showToast?.(err.message || 'Delete failed', 'danger');
            }
            return;
        }

        const editBtn = e.target.closest('[data-sc-edit]');
        if (editBtn) {
            const id = editBtn.dataset.scEdit;
            const curAmt = editBtn.dataset.amt;
            const curDate = editBtn.dataset.date || TODAY_ISO;
            const nextVal = prompt('Enter updated collection amount:', curAmt);
            if (nextVal === null) return;
            const amt = parseFloat(nextVal);
            if (!(amt > 0)) {
                window.showToast?.('Please enter a valid positive amount', 'danger');
                return;
            }
            try {
                const res = await fetch(`/collections/entries/${id}`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': CSRF,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ amount: amt, transaction_date: curDate }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Update failed');
                row.paid_amount = Number(data.loan.paid);
                row.remaining = Number(data.loan.remaining);
                row.status = data.loan.status;
                row.status_label = data.loan.status_label;
                row.today_count = Number(data.today.count);
                row.today_amount = Number(data.today.amount);
                customerLoansCache.delete(row.customer_id);
                syncModalStats(row);
                render();
                loadTodayEntries(row);
                window.showToast?.('Entry updated', 'success');
            } catch (err) {
                window.showToast?.(err.message || 'Update failed', 'danger');
            }
        }
    });

    render();
})();
</script>
@endpush
