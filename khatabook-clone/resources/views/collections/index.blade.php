@extends('layouts.app')
@section('title', 'Daily Collection')

@section('content')
    <x-page-header title="Daily Collection" subtitle="Record collections grouped by area" icon="bi-cash-coin">
        <a href="{{ route('loans.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Loan
        </a>
        <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Reset
        </a>
    </x-page-header>

    {{-- ── Summary cards ─────────────────────────────────────────── --}}
    <div class="summary-grid mb-3">
        <x-summary-tile id="sumGiven"       :value="money($summary['total_given'])"       label="Total Loan Given"        tone="blue"    icon="bi-cash-stack" />
        <x-summary-tile id="sumCollected"   :value="money($summary['total_collected'])"   label="Total Collected"         tone="success" icon="bi-cash-coin" />
        <x-summary-tile id="sumOutstanding" :value="money($summary['total_outstanding'])" label="Total Outstanding"       tone="danger"  icon="bi-wallet2" />
        <x-summary-tile id="sumToday"       :value="money($summary['todays_collection'])" label="Today's Collection"      tone="brand"   icon="bi-calendar-check" />
        <x-summary-tile id="sumTodayGiven"  :value="money($summary['todays_given'])"      label="Today's Given"           tone="blue"    icon="bi-cash-coin" />
        <x-summary-tile id="sumTodayRem"    :value="money($summary['todays_remaining'])"  label="Today's Remaining"       tone="warning" icon="bi-hourglass-split" />
        <x-summary-tile id="sumActiveCust"  :value="$summary['active_customers']"          label="Active Customers"        tone="violet"  icon="bi-people" />
        <x-summary-tile id="sumActiveLoans" :value="$summary['active_loans']"             label="Active Loans"            tone="muted"   icon="bi-journal-text" />
        <x-summary-tile id="sumCompleted"   :value="$summary['completed_loans']"          label="Completed Loans"         tone="success" icon="bi-check2-circle" />
    </div>

    {{-- ── Compact filter bar (Transactions-style) ───────────────── --}}
    @php
        $dcHasAdvanced = request()->filled('mobile') || request()->filled('txn_no')
            || request()->filled('due_date') || request()->filled('collection_date')
            || request()->filled('loan_min') || request()->filled('loan_max')
            || request()->filled('remaining_min') || request()->filled('remaining_max');
    @endphp
    <form method="GET" id="collectionFilter" class="khata-filter-area mb-3" data-no-pjax>

        {{-- Search row --}}
        <div class="khata-search-row">
            <div class="input-group input-group-sm flex-grow-1">
                <span class="input-group-text bg-white border-end-0" style="border-radius:.5rem 0 0 .5rem">
                    <i class="bi bi-search text-muted"></i>
                </span>
                <input type="text" name="customer" value="{{ request('customer') }}"
                       class="form-control border-start-0 ps-0"
                       style="border-radius:0 .5rem .5rem 0"
                       placeholder="Search customer name…">
            </div>
            <button class="btn btn-brand btn-sm" title="Search"><i class="bi bi-search"></i></button>
            <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
        </div>

        {{-- Primary filters inline in one row --}}
        <div class="khata-filter-inline mt-2">
            <select name="area_ids[]" class="form-select">
                <option value="">All Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected(in_array($area->id, $selectedAreaIds))>
                        {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                    </option>
                @endforeach
            </select>

            <select name="status[]" class="form-select @if($hasNameSearch) border-brand @endif"
                    title="{{ $hasNameSearch ? 'Showing all statuses — name search active' : '' }}">
                <option value="">{{ $hasNameSearch ? 'All Statuses' : 'Any Status' }}</option>
                @foreach(['active'=>'Active','completed'=>'Completed','inactive'=>'Inactive'] as $val=>$lbl)
                    <option value="{{ $val }}" @selected(!$hasNameSearch && in_array($val, $selectedStatuses))>{{ $lbl }}</option>
                @endforeach
                <option value="missing" @selected(!$hasNameSearch && $missingFilter)>
                    <i class="bi bi-exclamation-triangle-fill"></i> Missing
                </option>
            </select>

            <select name="collection_type[]" class="form-select">
                <option value="">Any Type</option>
                @foreach(['daily'=>'Daily','weekly'=>'Weekly'] as $val=>$lbl)
                    <option value="{{ $val }}" @selected(in_array($val, $selectedTypes))>{{ $lbl }}</option>
                @endforeach
            </select>

            <select name="rating[]" class="form-select">
                <option value="">Any Rating</option>
                @foreach(['Excellent','Good','Average','Poor'] as $band)
                    <option value="{{ $band }}" @selected(in_array($band, $selectedRatings))>{{ $band }}</option>
                @endforeach
            </select>

            <input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:140px">
            <input type="date" name="to"   value="{{ request('to') }}"   class="form-control" style="max-width:140px">

            <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#dcMoreFilters"
                    aria-expanded="{{ $dcHasAdvanced ? 'true' : 'false' }}" title="More filters">
                <i class="bi bi-sliders me-1"></i>More
            </button>

            <button class="btn btn-brand btn-sm ms-auto" style="border-radius:20px;padding:.2rem .75rem">
                <i class="bi bi-funnel me-1"></i>Filter
            </button>
        </div>

        {{-- Advanced filters (collapsed by default) --}}
        <div class="collapse {{ $dcHasAdvanced ? 'show' : '' }} mt-2" id="dcMoreFilters">
            <div class="khata-filter-inline">
                <input type="text" name="mobile" value="{{ request('mobile') }}" class="form-control" style="max-width:140px" placeholder="Mobile">
                <input type="text" name="txn_no" value="{{ request('txn_no') }}" class="form-control" style="max-width:150px" placeholder="Loan / Txn No">
                <label class="d-flex align-items-center gap-1 mb-0"><span class="text-muted small">Due</span>
                    <input type="date" name="due_date" value="{{ request('due_date') }}" class="form-control" style="max-width:150px"></label>
                <label class="d-flex align-items-center gap-1 mb-0"><span class="text-muted small">Collected</span>
                    <input type="date" name="collection_date" value="{{ request('collection_date') }}" class="form-control" style="max-width:150px"></label>
                <input type="number" step="0.01" name="loan_min" value="{{ request('loan_min') }}" class="form-control" style="max-width:110px" placeholder="Loan ≥">
                <input type="number" step="0.01" name="loan_max" value="{{ request('loan_max') }}" class="form-control" style="max-width:110px" placeholder="Loan ≤">
                <input type="number" step="0.01" name="remaining_min" value="{{ request('remaining_min') }}" class="form-control" style="max-width:120px" placeholder="Remain ≥">
                <input type="number" step="0.01" name="remaining_max" value="{{ request('remaining_max') }}" class="form-control" style="max-width:120px" placeholder="Remain ≤">
            </div>
        </div>
    </form>

    {{-- ── Table controls ───────────────────────────────────────── --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 px-1">
        <span class="small text-muted">
            Showing <strong id="visibleRowCount">0</strong> of <strong id="totalRowCount">0</strong> loans
        </span>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-soft btn-sm" id="collapseAllBtn" title="Collapse all areas">
                <i class="bi bi-arrows-collapse me-1"></i><span class="d-none d-sm-inline">Collapse All</span>
            </button>
            <button type="button" class="btn btn-soft btn-sm" id="expandAllBtn" title="Expand all areas">
                <i class="bi bi-arrows-expand me-1"></i><span class="d-none d-sm-inline">Expand All</span>
            </button>
        </div>
    </div>

    {{-- ── Grouped collection grid ───────────────────────────────── --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="collection-scroll-wrap">
                <table class="table table-hover align-middle mb-0 collection-table">
                    <thead class="table-light">
                        {{-- Column labels --}}
                        <tr>
                            <th class="col-sticky">Customer</th>
                            <th class="collect-th">Collect</th>
                            <th class="text-end">Paid</th>
                            <th class="text-end">Loan Amt</th>
                            <th class="text-end">Remaining</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                        {{-- Grand-total row --}}
                        <tr class="grand-total-row">
                            <th class="col-sticky grand-total-label">
                                <span class="text-uppercase" style="letter-spacing:.04em;font-size:.68rem">Grand Total</span>
                            </th>
                            <td>—</td>
                            <td class="text-end fw-bold text-success grand-total-paid">{{ money($grandTotals['paid']) }}</td>
                            <td class="text-end fw-bold grand-total-loan">{{ money($grandTotals['loan']) }}</td>
                            <td class="text-end fw-bold grand-total-remaining">{{ money($grandTotals['remaining']) }}</td>
                            <td colspan="3" class="text-muted text-end grand-total-count" style="font-size:.8rem">{{ $grandTotals['count'] }} loan(s)</td>
                        </tr>
                    </thead>
                    <tbody id="collectionTbody">
                        @include('collections._tbody')
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    /* ── Scrollable table container ──────────────────────────────── */
    .collection-scroll-wrap {
        overflow: auto;
        max-height: calc(100svh - 360px);
        min-height: 280px;
    }

    /* ── Sticky header ───────────────────────────────────────────── */
    .collection-table thead th,
    .collection-table thead td {
        position: sticky;
        top: 0;
        z-index: 3;
        background: #f8f9fa;
    }
    /* Second header row (grand total) drops below first; JS sets exact top */
    .collection-table thead tr:nth-child(2) th,
    .collection-table thead tr:nth-child(2) td {
        top: 41px; /* fallback; overridden by JS */
        background: #f0f4f8;
        border-top: 1px solid rgba(0,0,0,.07);
    }

    /* ── Sticky first column ─────────────────────────────────────── */
    .collection-table th.col-sticky,
    .collection-table td.col-sticky {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #fff;
        min-width: 160px;
    }
    /* thead col-sticky: top + left → highest z-index */
    .collection-table thead th.col-sticky {
        z-index: 5;
        background: #f8f9fa;
    }
    .collection-table thead tr:nth-child(2) th.col-sticky {
        background: #f0f4f8;
        z-index: 5;
    }
    /* Area sticky cell background matches area row */
    .collection-table td.area-sticky {
        background: var(--tint-slate);
    }
    .collection-table tr:hover td.area-sticky { background: var(--tint-slate); filter: brightness(.97); }
    /* Shadow separator */
    .collection-table th.col-sticky::after,
    .collection-table td.col-sticky::after {
        content: '';
        position: absolute;
        top: 0; right: -8px; bottom: 0; width: 8px;
        background: linear-gradient(to right, rgba(0,0,0,.06), transparent);
        pointer-events: none;
    }
    .collection-table tr:hover td.col-sticky:not(.area-sticky) { background: #f5f9ff; }

    /* ── Area group rows ─────────────────────────────────────────── */
    .collection-area-row td { background: var(--tint-slate); color: var(--ink-slate); font-size: .8rem; letter-spacing: .02em; }
    .collection-table td, .collection-table th { vertical-align: middle; white-space: nowrap; }

    /* ── Area toggle ─────────────────────────────────────────────── */
    .collection-area-toggle { cursor: pointer; user-select: none; }
    .collection-area-toggle:hover > td { filter: brightness(.97); }
    .area-chevron { display: inline-block; transition: transform .2s ease; }
    .area-chevron.is-collapsed { transform: rotate(-90deg); }

    /* ── Grand total row ─────────────────────────────────────────── */
    .grand-total-row th,
    .grand-total-row td { font-size: .78rem; padding-top: .5rem !important; padding-bottom: .5rem !important; }
    .grand-total-label { color: var(--muted); }

    /* ── Collect column + input ─────────────────────────────────── */
    .collect-th { min-width: 175px; }
    .collect-input { min-width: 100px; width: 100px; }
    .collect-form.is-saving { opacity: .5; pointer-events: none; }

    /* ── Row animations ──────────────────────────────────────────── */
    .row-flash { animation: rowFlash 1s ease; }
    @keyframes rowFlash { 0% { background: var(--tint-green); } 100% { background: transparent; } }

    /* ── Hidden-row states ───────────────────────────────────────── */
    .area-row-hidden { display: none !important; }

    /* ── Multiselect dropdown ────────────────────────────────────── */
    .ms-opt-row:hover { background: var(--tint-slate); }
    .ms-menu { border-color: rgba(0,0,0,.12) !important; }
    .ms-toggle { font-size: .875rem; }
    .border-brand { border-color: var(--brand) !important; }

    /* ── Mobile tweaks ───────────────────────────────────────────── */
    @media (max-width: 575.98px) {
        /* Collect column: shrink to give the input more breathing room */
        .collect-th { min-width: 0; width: 54vw; }
        .collect-input { min-width: 0; width: calc(54vw - 52px); max-width: 160px; }

        /* Customer column: hard cap at 44% of viewport, truncate long names */
        .collection-table th.col-sticky,
        .collection-table td.col-sticky {
            min-width: 0 !important;
            width: 44vw;
            max-width: 44vw;
        }
        .collection-table td.col-sticky a,
        .collection-table td.col-sticky .text-muted {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: calc(44vw - 1rem);
            display: block;
        }

        /* Today badge smaller on mobile */
        .today-badge { font-size: .6rem; padding: .1rem .35rem; margin-top: .2rem; }

        .collection-scroll-wrap { max-height: calc(100svh - 300px); }
    }

    /* ── Today entry row indicators ──────────────────────────────── */
    tr.has-today-entry > td              { background: #f0fdf4 !important; }
    tr.has-today-entry:hover > td        { background: #dcfce7 !important; }
    tr.has-today-entry > td.col-sticky   { background: #f0fdf4 !important; }
    tr.has-today-entry:hover > td.col-sticky { background: #dcfce7 !important; }
    tr.has-today-entry > td:first-child  { border-left: 3px solid #16a34a; }

    tr.has-multiple-entries > td             { background: #fffbeb !important; }
    tr.has-multiple-entries:hover > td       { background: #fef3c7 !important; }
    tr.has-multiple-entries > td.col-sticky  { background: #fffbeb !important; }
    tr.has-multiple-entries:hover > td.col-sticky { background: #fef3c7 !important; }
    tr.has-multiple-entries > td:first-child { border-left: 3px solid #d97706; }

    /* New loan disbursed today — blue accent, distinct from green collections */
    tr.has-new-loan > td              { background: #eff6ff !important; }
    tr.has-new-loan:hover > td        { background: #dbeafe !important; }
    tr.has-new-loan > td.col-sticky   { background: #eff6ff !important; }
    tr.has-new-loan:hover > td.col-sticky { background: #dbeafe !important; }
    tr.has-new-loan > td:first-child  { border-left: 3px solid #2563eb; }
    /* If a loan was both collected AND newly given today, keep the collection (green) accent */
    tr.has-today-entry.has-new-loan > td,
    tr.has-multiple-entries.has-new-loan > td { background: #f0fdf4 !important; }
    tr.has-today-entry.has-new-loan > td:first-child,
    tr.has-multiple-entries.has-new-loan > td:first-child { border-left: 3px solid #16a34a; }

    .today-badge {
        display: inline-flex;
        align-items: center;
        gap: .28rem;
        font-size: .67rem;
        font-weight: 600;
        margin-top: .3rem;
        padding: .18rem .48rem;
        border-radius: .3rem;
        white-space: nowrap;
        line-height: 1.5;
    }
    .today-badge--ok   { background: #dcfce7; color: #15803d; }
    .today-badge--warn { background: #fef3c7; color: #b45309; }
    .today-badge--new  { background: #dbeafe; color: #1d4ed8; }
    .today-badge--none { display: none !important; }
    .today-badge-amt   { font-weight: 700; }
    .today-badge--ok, .today-badge--warn { cursor: pointer; }
    .today-badge--ok:hover, .today-badge--warn:hover { filter: brightness(.96); }

    /* ── Today entries edit/delete popover ───────────────────────── */
    .coll-entries-pop {
        position: fixed;
        z-index: 1080;
        min-width: 240px;
        max-width: 320px;
        background: #fff;
        border: 1px solid rgba(0,0,0,.12);
        border-radius: .6rem;
        box-shadow: 0 8px 28px rgba(0,0,0,.16);
        padding: .35rem;
        display: none;
    }
    .coll-entries-pop__title {
        font-size: .68rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .04em; color: #6b7280; padding: .3rem .5rem .25rem;
    }
    .coll-entry {
        display: flex; align-items: center; gap: .5rem;
        padding: .35rem .5rem; border-radius: .4rem;
    }
    .coll-entry:hover { background: #f8fafc; }
    .coll-entry__amt  { font-weight: 700; font-size: .85rem; color: #15803d; }
    .coll-entry__time { font-size: .68rem; color: #9ca3af; }
    .coll-entry__acts { margin-left: auto; display: flex; gap: .25rem; }
    .coll-entry-input { flex: 1; min-width: 0; max-width: 130px; }
    .coll-entries-empty { padding: .6rem .5rem; font-size: .78rem; color: #9ca3af; text-align: center; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const fmt  = new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const money = v => '₹' + fmt.format(v);

    // ── Fix second sticky thead row top offset ────────────────────
    (function () {
        var firstRow = document.querySelector('.collection-table thead tr:first-child');
        if (!firstRow) return;
        var h = Math.round(firstRow.getBoundingClientRect().height);
        document.querySelectorAll('.collection-table thead tr:nth-child(2) th, .collection-table thead tr:nth-child(2) td').forEach(function (cell) {
            cell.style.top = h + 'px';
        });
    })();

    // ── Multi-select dropdowns ────────────────────────────────────
    document.querySelectorAll('.ms-wrap').forEach(function (wrap) {
        var toggle   = wrap.querySelector('.ms-toggle');
        var menu     = wrap.querySelector('.ms-menu');
        var allChk   = wrap.querySelector('.ms-all-chk');
        var opts     = Array.from(wrap.querySelectorAll('.ms-opt'));
        var display  = wrap.querySelector('.ms-display');
        var chevron  = wrap.querySelector('.ms-chevron');
        var placeholder = wrap.dataset.msPlaceholder || 'All';

        function updateDisplay() {
            var checked = opts.filter(function (o) { return o.checked; });
            if (checked.length === 0) {
                display.textContent = placeholder;
            } else if (checked.length === 1) {
                display.textContent = checked[0].closest('label').textContent.trim();
            } else {
                display.textContent = checked.length + ' selected';
            }
        }

        function openMenu() {
            menu.style.display = '';
            chevron.style.transform = 'rotate(180deg)';
        }
        function closeMenu() {
            menu.style.display = 'none';
            chevron.style.transform = '';
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            menu.style.display === 'none' ? openMenu() : closeMenu();
        });

        allChk && allChk.addEventListener('change', function () {
            if (allChk.checked) {
                opts.forEach(function (o) { o.checked = false; });
            }
            updateDisplay();
        });

        opts.forEach(function (o) {
            o.addEventListener('change', function () {
                if (allChk) allChk.checked = opts.every(function (x) { return !x.checked; });
                updateDisplay();
            });
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) closeMenu();
        });

        updateDisplay();
    });

    // ── Area collapse / expand ────────────────────────────────────
    function setAreaCollapsed(groupId, collapse) {
        var areaRow = document.querySelector('[data-area-toggle="' + groupId + '"]');
        var chevron = areaRow && areaRow.querySelector('.area-chevron');
        document.querySelectorAll('[data-area-group="' + groupId + '"]').forEach(function (r) {
            r.classList.toggle('area-row-hidden', collapse);
        });
        if (chevron) chevron.classList.toggle('is-collapsed', collapse);
    }

    function initAreaToggles() {
        document.querySelectorAll('.collection-area-toggle:not([data-toggle-bound])').forEach(function (areaRow) {
            areaRow.dataset.toggleBound = '1';
            areaRow.addEventListener('click', function () {
                var groupId = areaRow.dataset.areaToggle;
                var chevron = areaRow.querySelector('.area-chevron');
                var isCollapsed = chevron && chevron.classList.contains('is-collapsed');
                setAreaCollapsed(groupId, !isCollapsed);
                updateCounts();
            });
        });
    }
    initAreaToggles();

    document.getElementById('expandAllBtn') && document.getElementById('expandAllBtn').addEventListener('click', function () {
        document.querySelectorAll('[data-area-toggle]').forEach(function (r) {
            setAreaCollapsed(r.dataset.areaToggle, false);
        });
        updateCounts();
    });

    document.getElementById('collapseAllBtn') && document.getElementById('collapseAllBtn').addEventListener('click', function () {
        document.querySelectorAll('[data-area-toggle]').forEach(function (r) {
            setAreaCollapsed(r.dataset.areaToggle, true);
        });
        updateCounts();
    });

    // ── Row count display ─────────────────────────────────────────
    function allLoanRows() {
        return Array.from(document.querySelectorAll('tr[data-loan]'));
    }

    function updateCounts() {
        var rows    = allLoanRows();
        var total   = rows.length;
        var hidden  = rows.filter(function (r) { return r.classList.contains('area-row-hidden'); }).length;
        var visible = total - hidden;

        var visEl = document.getElementById('visibleRowCount');
        var totEl = document.getElementById('totalRowCount');
        if (visEl) visEl.textContent = visible;
        if (totEl) totEl.textContent = total;

        var showMoreBtn = document.getElementById('showMoreBtn');
        var showLessBtn = document.getElementById('showLessBtn');
        if (showMoreBtn) showMoreBtn.style.display = 'none';
        if (showLessBtn) showLessBtn.style.display = 'none';
    }

    updateCounts();

    // ── Summary tile helpers ──────────────────────────────────────
    var tiles = {
        collected:   document.querySelector('#sumCollected .summary-tile__value'),
        outstanding: document.querySelector('#sumOutstanding .summary-tile__value'),
        today:       document.querySelector('#sumToday .summary-tile__value'),
        todayRem:    document.querySelector('#sumTodayRem .summary-tile__value'),
        activeLoans: document.querySelector('#sumActiveLoans .summary-tile__value'),
        completed:   document.querySelector('#sumCompleted .summary-tile__value'),
    };
    var parseMoney = function (el) { return parseFloat((el && el.textContent || '0').replace(/[^0-9.\-]/g, '')) || 0; };
    var setMoney   = function (el, v) { if (el) el.textContent = money(v); };
    var setInt     = function (el, v) { if (el) el.textContent = v; };

    // Grand-total cells (in thead — stay in DOM across filter refreshes)
    var gtPaid      = document.querySelector('.grand-total-paid');
    var gtRemaining = document.querySelector('.grand-total-remaining');

    // ── Inline collection forms ───────────────────────────────────
    function initCollectForms() {
        document.querySelectorAll('.collect-form:not([data-collect-bound])').forEach(function (form) {
            form.dataset.collectBound = '1';
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var input  = form.querySelector('.collect-input');
                var amount = parseFloat(input.value);
                if (!amount || amount <= 0) { input.focus(); return; }

                form.classList.add('is-saving');
                var body = new FormData();
                body.append('amount', amount);
                body.append('payment_method', 'cash');

                fetch(form.dataset.action, {
                    method:  'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body:    body,
                })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    var row = document.getElementById('loan-row-' + data.loan.id);

                    row.querySelector('[data-paid]').textContent = money(data.loan.paid);

                    var rem = row.querySelector('[data-remaining]');
                    rem.textContent = money(data.loan.remaining);
                    rem.classList.toggle('is-zero', data.loan.remaining <= 0.009);

                    row.querySelector('[data-status]').innerHTML =
                        '<span class="badge-soft badge-soft--' + (data.loan.completed ? 'success' : 'blue') + '">'
                        + data.loan.status_label + '</span>';

                    var rateCell = row.querySelector('[data-rating]');
                    if (rateCell && data.rating && data.rating.percent !== null) {
                        var pctEl = rateCell.querySelector('.rating-pct');
                        if (pctEl) pctEl.textContent = data.rating.percent + '%';
                    }

                    // Update summary tiles
                    setMoney(tiles.collected,   parseMoney(tiles.collected)   + data.amount);
                    setMoney(tiles.outstanding, Math.max(0, parseMoney(tiles.outstanding) - data.amount));
                    setMoney(tiles.today,       parseMoney(tiles.today)       + data.amount);
                    setMoney(tiles.todayRem,    Math.max(0, parseMoney(tiles.todayRem)    - data.amount));

                    // Update grand total paid / remaining
                    gtPaid      = document.querySelector('.grand-total-paid');
                    gtRemaining = document.querySelector('.grand-total-remaining');
                    if (gtPaid)      { setMoney(gtPaid,      parseMoney(gtPaid)      + data.amount); }
                    if (gtRemaining) { setMoney(gtRemaining, Math.max(0, parseMoney(gtRemaining) - data.amount)); }

                    if (data.loan.completed) {
                        setInt(tiles.activeLoans, Math.max(0, (parseInt(tiles.activeLoans && tiles.activeLoans.textContent) || 0) - 1));
                        setInt(tiles.completed,            (parseInt(tiles.completed && tiles.completed.textContent)    || 0) + 1);
                        var dash = document.createElement('span');
                        dash.className = 'text-muted small';
                        dash.textContent = '—';
                        form.replaceWith(dash);
                    } else {
                        input.value = '';
                    }

                    // Update today entry badge
                    if (data.today) {
                        var newCount  = data.today.count;
                        var newAmount = data.today.amount;
                        row.dataset.todayCount  = newCount;
                        row.dataset.todayAmount = newAmount;
                        row.classList.remove('has-today-entry', 'has-multiple-entries');
                        if (newCount > 1)      row.classList.add('has-multiple-entries');
                        else if (newCount > 0) row.classList.add('has-today-entry');
                        var badge = row.querySelector('[data-today-badge]');
                        if (badge) {
                            badge.className = 'today-badge ' + (newCount > 1 ? 'today-badge--warn' : 'today-badge--ok');
                            badge.innerHTML = (newCount > 1
                                ? '<i class="bi bi-exclamation-triangle-fill"></i><span>' + newCount + '× today</span>'
                                : '<i class="bi bi-check-circle-fill"></i><span>Collected today</span>')
                                + '<span class="today-badge-amt">' + money(newAmount) + '</span>';
                        }
                    }

                    row.classList.add('row-flash');
                    setTimeout(function () { row.classList.remove('row-flash'); }, 1000);
                })
                .catch(function () { alert('Failed to record collection. Please try again.'); })
                .finally(function () { form.classList.remove('is-saving'); });
            });
        });
    }
    initCollectForms();

    // ── AJAX filter (no full-page reload) ────────────────────────
    var filterForm  = document.getElementById('collectionFilter');
    var collTbody   = document.getElementById('collectionTbody');
    var collBaseUrl = @json(route('collections.index'));

    function applyCollectionFilter() {
        if (!filterForm || !collTbody) return;
        var qs  = new URLSearchParams(new FormData(filterForm)).toString();
        var url = collBaseUrl + (qs ? '?' + qs : '');

        collTbody.style.opacity = '.4';

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            collTbody.innerHTML = data.tbody;
            collTbody.style.opacity = '';

            // Update grand total row
            var gtPaidEl = document.querySelector('.grand-total-paid');
            var gtLoanEl = document.querySelector('.grand-total-loan');
            var gtRemEl  = document.querySelector('.grand-total-remaining');
            var gtCntEl  = document.querySelector('.grand-total-count');
            if (gtPaidEl) gtPaidEl.textContent = data.grandTotals.paid;
            if (gtLoanEl) gtLoanEl.textContent = data.grandTotals.loan;
            if (gtRemEl)  gtRemEl.textContent  = data.grandTotals.remaining;
            if (gtCntEl)  gtCntEl.textContent  = data.grandTotals.count;

            // Update summary tiles
            var setTile = function (id, val) {
                var el = document.querySelector('#' + id + ' .summary-tile__value');
                if (el) el.textContent = val;
            };
            setTile('sumGiven',       data.summary.total_given);
            setTile('sumCollected',   data.summary.total_collected);
            setTile('sumOutstanding', data.summary.total_outstanding);
            setTile('sumToday',       data.summary.todays_collection);
            setTile('sumTodayGiven',  data.summary.todays_given);
            setTile('sumTodayRem',    data.summary.todays_remaining);
            setTile('sumActiveCust',  String(data.summary.active_customers));
            setTile('sumActiveLoans', String(data.summary.active_loans));

            // Reflect URL in address bar
            history.pushState({}, '', url);

            // Re-init dynamic behaviors for new rows
            initAreaToggles();
            initCollectForms();
            updateCounts();
        })
        .catch(function () { collTbody.style.opacity = ''; });
    }

    // Bind filter form events
    filterForm && filterForm.querySelectorAll('select').forEach(function (s) {
        s.addEventListener('change', applyCollectionFilter);
    });
    filterForm && filterForm.querySelectorAll('input[type=date], input[type=number]').forEach(function (i) {
        i.addEventListener('change', applyCollectionFilter);
    });
    filterForm && filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        applyCollectionFilter();
    });

    // ── Today's-entry edit / delete popover ──────────────────────
    (function () {
        var collBase     = @json(url('collections'));
        var pop          = document.createElement('div');
        pop.className    = 'coll-entries-pop';
        pop.innerHTML    = '<div class="coll-entries-pop__title">Today\'s collections</div><div class="coll-entries-pop__body"></div>';
        document.body.appendChild(pop);
        var body         = pop.querySelector('.coll-entries-pop__body');
        var currentLoan  = null;
        var currentBadge = null;

        function closePop() { pop.style.display = 'none'; currentLoan = null; currentBadge = null; }

        function positionPop(badge) {
            var r = badge.getBoundingClientRect();
            pop.style.display = 'block';
            var pw = pop.offsetWidth, ph = pop.offsetHeight;
            var left = r.left;
            var top  = r.bottom + 6;
            if (left + pw > window.innerWidth - 8)  left = window.innerWidth - pw - 8;
            if (top + ph > window.innerHeight - 8)  top = r.top - ph - 6;
            pop.style.left = Math.max(4, left) + 'px';
            pop.style.top  = Math.max(4, top) + 'px';
        }

        function entryDisplayInner(amount, no, time) {
            return '<div><div class="coll-entry__amt">' + money(amount) + '</div>'
                 + '<div class="coll-entry__time">' + no + ' · ' + time + '</div></div>'
                 + '<div class="coll-entry__acts">'
                 + '<button type="button" class="btn btn-soft btn-sm px-2 coll-entry-edit" title="Edit"><i class="bi bi-pencil"></i></button>'
                 + '<button type="button" class="btn btn-outline-danger btn-sm px-2 coll-entry-del" title="Delete"><i class="bi bi-trash3"></i></button>'
                 + '</div>';
        }
        function entryEditInner(amount) {
            return '<input type="number" step="0.01" min="0.01" class="form-control form-control-sm coll-entry-input" value="' + amount + '">'
                 + '<div class="coll-entry__acts">'
                 + '<button type="button" class="btn btn-success btn-sm px-2 coll-entry-save" title="Save"><i class="bi bi-check-lg"></i></button>'
                 + '<button type="button" class="btn btn-soft btn-sm px-2 coll-entry-cancel" title="Cancel"><i class="bi bi-x-lg"></i></button>'
                 + '</div>';
        }
        function renderEntries(entries) {
            if (!entries.length) {
                body.innerHTML = '<div class="coll-entries-empty">No collections today.</div>';
                return;
            }
            body.innerHTML = entries.map(function (e) {
                return '<div class="coll-entry" data-entry-id="' + e.id + '" data-entry-amt="' + e.amount + '"'
                     + ' data-entry-no="' + e.no + '" data-entry-time="' + e.time + '">'
                     + entryDisplayInner(e.amount, e.no, e.time) + '</div>';
            }).join('');
        }

        // Update the loan row cells from a JSON payload (delete response).
        function applyRowUpdate(data) {
            var row = document.getElementById('loan-row-' + data.loan.id);
            if (!row) return;

            row.querySelector('[data-paid]').textContent = money(data.loan.paid);
            var rem = row.querySelector('[data-remaining]');
            rem.textContent = money(data.loan.remaining);
            rem.classList.toggle('is-zero', data.loan.remaining <= 0.009);
            row.querySelector('[data-status]').innerHTML =
                '<span class="badge-soft badge-soft--' + (data.loan.completed ? 'success' : 'blue') + '">' + data.loan.status_label + '</span>';

            var rateCell = row.querySelector('[data-rating]');
            if (rateCell && data.rating && data.rating.percent !== null) {
                var pctEl = rateCell.querySelector('.rating-pct');
                if (pctEl) pctEl.textContent = data.rating.percent + '%';
            }

            // Today badge
            row.dataset.todayCount  = data.today.count;
            row.dataset.todayAmount = data.today.amount;
            row.classList.remove('has-today-entry', 'has-multiple-entries');
            if (data.today.count > 1)      row.classList.add('has-multiple-entries');
            else if (data.today.count > 0) row.classList.add('has-today-entry');
            var badge = row.querySelector('[data-today-badge]');
            if (badge) {
                if (data.today.count > 0) {
                    badge.className = 'today-badge ' + (data.today.count > 1 ? 'today-badge--warn' : 'today-badge--ok');
                    badge.innerHTML = (data.today.count > 1
                        ? '<i class="bi bi-exclamation-triangle-fill"></i><span>' + data.today.count + '× today</span>'
                        : '<i class="bi bi-check-circle-fill"></i><span>Collected today</span>')
                        + '<span class="today-badge-amt">' + money(data.today.amount) + '</span>';
                } else {
                    badge.className = 'today-badge today-badge--none';
                    badge.innerHTML = '';
                }
            }

            // Keep the collect cell in sync with the loan's status:
            //  • active   → ensure the collect input exists (deletion/edit re-opened it)
            //  • completed → swap the input for a dash (edit pushed it to full payment)
            var cell = row.querySelector('[data-collect-cell]');
            if (data.loan.active && cell && !cell.querySelector('.collect-form')) {
                var dash = cell.querySelector('.text-muted.small');
                if (dash) dash.remove();
                var form = document.createElement('form');
                form.className = 'collect-form d-flex gap-1';
                form.dataset.action = collBase + '/' + data.loan.id + '/collect';
                form.innerHTML = '<input type="hidden" name="_token" value="' + csrf + '">'
                    + '<input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm collect-input" placeholder="0.00">'
                    + '<button type="submit" class="btn btn-success btn-sm px-2" title="Save"><i class="bi bi-check-lg"></i></button>';
                cell.insertBefore(form, cell.firstChild);
                initCollectForms();
            } else if (data.loan.completed && cell) {
                var cform = cell.querySelector('.collect-form');
                if (cform) {
                    var d = document.createElement('span');
                    d.className = 'text-muted small';
                    d.textContent = '—';
                    cform.replaceWith(d);
                }
            }

            row.classList.add('row-flash');
            setTimeout(function () { row.classList.remove('row-flash'); }, 1000);
        }

        function adjustSummaryAfterDelete(amount, reverted) {
            setMoney(tiles.collected,   Math.max(0, parseMoney(tiles.collected)   - amount));
            setMoney(tiles.outstanding,             parseMoney(tiles.outstanding) + amount);
            setMoney(tiles.today,       Math.max(0, parseMoney(tiles.today)       - amount));
            setMoney(tiles.todayRem,                parseMoney(tiles.todayRem)    + amount);

            var gp = document.querySelector('.grand-total-paid');
            var gr = document.querySelector('.grand-total-remaining');
            if (gp) setMoney(gp, Math.max(0, parseMoney(gp) - amount));
            if (gr) setMoney(gr,             parseMoney(gr) + amount);

            if (reverted) {
                setInt(tiles.activeLoans, (parseInt(tiles.activeLoans && tiles.activeLoans.textContent) || 0) + 1);
                setInt(tiles.completed,   Math.max(0, (parseInt(tiles.completed && tiles.completed.textContent) || 0) - 1));
            }
        }

        function adjustSummaryAfterEdit(delta, wasCompleted, loan) {
            if (Math.abs(delta) > 0.0001) {
                setMoney(tiles.collected,   Math.max(0, parseMoney(tiles.collected)   + delta));
                setMoney(tiles.outstanding, Math.max(0, parseMoney(tiles.outstanding) - delta));
                setMoney(tiles.today,       Math.max(0, parseMoney(tiles.today)       + delta));
                setMoney(tiles.todayRem,    Math.max(0, parseMoney(tiles.todayRem)    - delta));

                var gp = document.querySelector('.grand-total-paid');
                var gr = document.querySelector('.grand-total-remaining');
                if (gp) setMoney(gp, Math.max(0, parseMoney(gp) + delta));
                if (gr) setMoney(gr, Math.max(0, parseMoney(gr) - delta));
            }

            var becameCompleted = !wasCompleted && loan.completed;
            var reverted        = wasCompleted && loan.active;
            if (becameCompleted) {
                setInt(tiles.activeLoans, Math.max(0, (parseInt(tiles.activeLoans && tiles.activeLoans.textContent) || 0) - 1));
                setInt(tiles.completed,            (parseInt(tiles.completed && tiles.completed.textContent) || 0) + 1);
            } else if (reverted) {
                setInt(tiles.activeLoans, (parseInt(tiles.activeLoans && tiles.activeLoans.textContent) || 0) + 1);
                setInt(tiles.completed,   Math.max(0, (parseInt(tiles.completed && tiles.completed.textContent) || 0) - 1));
            }
        }

        // Open popover when a today-badge is clicked
        collTbody.addEventListener('click', function (e) {
            var badge = e.target.closest('[data-today-badge]');
            if (!badge || badge.classList.contains('today-badge--none')) return;
            e.stopPropagation();
            var row = badge.closest('tr[data-loan]');
            if (!row) return;
            var loanId = row.dataset.loan;

            if (currentLoan === loanId && pop.style.display === 'block') { closePop(); return; }
            currentLoan  = loanId;
            currentBadge = badge;

            body.innerHTML = '<div class="coll-entries-empty"><span class="spinner-border spinner-border-sm"></span></div>';
            positionPop(badge);

            fetch(collBase + '/' + loanId + '/today-entries', {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
            .then(function (data) {
                renderEntries(data.entries);
                positionPop(badge);
            })
            .catch(function () { closePop(); });
        });

        function rowIsCompleted() {
            var row = document.getElementById('loan-row-' + currentLoan);
            return row ? /badge-soft--success/.test(row.querySelector('[data-status]').innerHTML) : false;
        }

        // Edit / delete an entry inline within the popover (no page navigation)
        body.addEventListener('click', function (e) {
            var entryEl = e.target.closest('.coll-entry');
            if (!entryEl) return;

            // ── Enter edit mode ──
            if (e.target.closest('.coll-entry-edit')) {
                entryEl.classList.add('coll-entry--editing');
                entryEl.innerHTML = entryEditInner(entryEl.dataset.entryAmt);
                var inp = entryEl.querySelector('.coll-entry-input');
                if (inp) { inp.focus(); inp.select(); }
                positionPop(currentBadge);
                return;
            }

            // ── Cancel edit ──
            if (e.target.closest('.coll-entry-cancel')) {
                entryEl.classList.remove('coll-entry--editing');
                entryEl.innerHTML = entryDisplayInner(entryEl.dataset.entryAmt, entryEl.dataset.entryNo, entryEl.dataset.entryTime);
                positionPop(currentBadge);
                return;
            }

            // ── Save edit ──
            if (e.target.closest('.coll-entry-save')) {
                var saveBtn = e.target.closest('.coll-entry-save');
                var input   = entryEl.querySelector('.coll-entry-input');
                var newAmt  = parseFloat(input.value);
                if (!newAmt || newAmt <= 0) { input.focus(); return; }
                var oldAmt  = parseFloat(entryEl.dataset.entryAmt) || 0;
                var wasCompleted = rowIsCompleted();
                saveBtn.disabled = true;

                var fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('amount', newAmt);

                fetch(collBase + '/entries/' + entryEl.dataset.entryId, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd,
                })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    applyRowUpdate(data);
                    adjustSummaryAfterEdit(newAmt - oldAmt, wasCompleted, data.loan);
                    entryEl.dataset.entryAmt = newAmt;
                    entryEl.classList.remove('coll-entry--editing');
                    entryEl.innerHTML = entryDisplayInner(newAmt, entryEl.dataset.entryNo, entryEl.dataset.entryTime);
                    positionPop(currentBadge);
                })
                .catch(function () { saveBtn.disabled = false; alert('Failed to update entry. Please try again.'); });
                return;
            }

            // ── Delete ──
            if (e.target.closest('.coll-entry-del')) {
                var btn     = e.target.closest('.coll-entry-del');
                var amount  = parseFloat(entryEl.dataset.entryAmt) || 0;
                if (!confirm('Delete this collection entry (' + money(amount) + ')? Balances will be recalculated.')) return;

                btn.disabled = true;
                var delWasCompleted = rowIsCompleted();

                fetch(collBase + '/entries/' + entryEl.dataset.entryId, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    applyRowUpdate(data);
                    adjustSummaryAfterDelete(amount, delWasCompleted && data.loan.active);
                    entryEl.remove();
                    if (!body.querySelector('.coll-entry')) closePop();
                    else positionPop(currentBadge);
                })
                .catch(function () { btn.disabled = false; alert('Failed to delete entry. Please try again.'); });
                return;
            }
        });

        document.addEventListener('click', function (e) {
            if (pop.style.display !== 'block') return;
            if (!pop.contains(e.target) && !e.target.closest('[data-today-badge]')) closePop();
        });
        window.addEventListener('resize', closePop);
        document.addEventListener('scroll', closePop, true);
    })();
})();
</script>
@endpush
