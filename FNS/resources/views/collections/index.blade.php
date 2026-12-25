@extends('layouts.app')
@section('title', 'Daily Collection')

@section('content')
    <x-page-header title="Daily Collection" subtitle="Record collections grouped by area" icon="bi-cash-coin">
        <button type="button" id="gpsTrackBtn" class="btn btn-outline-secondary btn-sm" title="Enable/refresh collector GPS tracking">
            <i class="bi bi-geo-alt me-1"></i> <span id="gpsTrackLabel">GPS Off</span>
        </button>
        <a href="{{ route('reports.today-collections') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-geo-alt me-1"></i> Today's Route &amp; Map
        </a>
        <a href="{{ route('loans.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Loan
        </a>
        <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i> Reset
        </a>
    </x-page-header>

    {{-- ── Sync banner if any imported non-loan credits haven't been converted ── --}}
    @if(($pendingLoanMigrationCount ?? 0) > 0)
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="small">
                <i class="bi bi-exclamation-circle-fill me-1"></i>
                <strong>{{ $pendingLoanMigrationCount }} imported customer(s)</strong> need to be synced into loan ledgers for Daily Collection.
            </div>
            <form method="POST" action="{{ route('collections.sync-loans') }}" data-no-pjax>
                @csrf
                <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                    <i class="bi bi-arrow-repeat me-1"></i> Sync to Daily Collection
                </button>
            </form>
        </div>
    @endif

    {{-- ── Mobile compact summary bar (keeps loan cards above the fold) ── --}}
    <div class="d-flex d-md-none align-items-center justify-content-between gap-2 bg-white border rounded-3 px-3 py-2 mb-2 shadow-sm">
        <div class="d-flex align-items-center gap-3 small min-w-0">
            <div><span class="text-muted">Today:</span> <strong class="text-brand" id="dcMobileTodayVal">{{ money($summary['todays_collection']) }}</strong></div>
            <div><span class="text-muted">Active:</span> <strong>{{ $summary['active_loans'] }}</strong></div>
        </div>
        <button type="button" class="btn btn-soft btn-sm flex-shrink-0 py-1 px-2"
                data-bs-toggle="collapse" data-bs-target="#dcSummaryCollapse"
                aria-expanded="false" aria-controls="dcSummaryCollapse">
            <i class="bi bi-bar-chart-line me-1"></i>Summary
        </button>
    </div>

    {{-- ── Summary cards (compact strip on md+, collapsible on mobile) ── --}}
    <div class="collapse dc-summary-collapse mb-2" id="dcSummaryCollapse">
        <div class="summary-grid dc-summary-compact">
            <x-summary-tile id="sumGiven"       :value="money($summary['total_given'])"       label="Total Loan Given"        tone="blue"    icon="bi-cash-stack" />
            <x-summary-tile id="sumCollected"   :value="money($summary['total_collected'])"   label="Total Collected"         tone="success" icon="bi-cash-coin" />
            <x-summary-tile id="sumOutstanding" :value="money($summary['total_outstanding'])" label="Total Outstanding"       tone="danger"  icon="bi-wallet2" />
            <x-summary-tile id="sumToday"          :value="money($summary['todays_collection'])"  label="Today's Collection"      tone="brand"   icon="bi-calendar-check" />
            <x-summary-tile id="sumTodayGiven"     :value="money($summary['todays_given'])"       label="Today's Given"           tone="blue"    icon="bi-cash-coin" />
            <x-summary-tile id="sumTodayCashGiven" :value="money($summary['todays_cash_given'])"  label="Today's Cash Out"        tone="warning" icon="bi-box-arrow-up-right" hint="Principal + Disc + Ref" />
            <x-summary-tile id="sumTodayCashHand"  :value="money($summary['todays_cash_in_hand'])" label="Today Cash in Hand"    :tone="$summary['todays_cash_in_hand'] >= 0 ? 'success' : 'danger'" icon="bi-safe2" hint="Collection − Cash Out" />
            <x-summary-tile id="sumTodayRem"       :value="money($summary['todays_remaining'])"   label="Today's Remaining"       tone="warning" icon="bi-hourglass-split" />
            <x-summary-tile id="sumActiveCust"  :value="$summary['active_customers']"          label="Active Customers"        tone="violet"  icon="bi-people" />
            <x-summary-tile id="sumActiveLoans" :value="$summary['active_loans']"             label="Active Loans"            tone="muted"   icon="bi-journal-text" />
            <x-summary-tile id="sumCompleted"   :value="$summary['completed_loans']"          label="Completed Loans"         tone="success" icon="bi-check2-circle" />
        </div>
    </div>

    {{-- ── Compact filter bar (Transactions-style) ───────────────── --}}
    @php
        $dcHasAdvanced = request()->filled('mobile') || request()->filled('txn_no')
            || request()->filled('due_date') || request()->filled('collection_date')
            || request()->filled('loan_min') || request()->filled('loan_max')
            || request()->filled('remaining_min') || request()->filled('remaining_max');
    @endphp
    <form method="GET" id="collectionFilter" class="khata-filter-area dc-compact-filter mb-2" data-no-pjax>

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
        <div class="khata-filter-inline mt-1">
            <select name="area_ids[]" class="form-select">
                <option value="">All Areas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @selected(in_array($area->id, $selectedAreaIds))>
                        {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                    </option>
                @endforeach
            </select>

            <select name="status[]" class="form-select">
                <option value="" @selected(empty($selectedStatuses) && ! $missingFilter)>All Statuses</option>
                @foreach(['active'=>'Active','completed'=>'Completed','inactive'=>'Inactive'] as $val=>$lbl)
                    <option value="{{ $val }}" @selected(in_array($val, $selectedStatuses))>{{ $lbl }}</option>
                @endforeach
                <option value="missing" @selected($missingFilter)>Missing</option>
            </select>

            <select name="collection_type[]" class="form-select">
                <option value="">Any Type</option>
                @foreach(['weekly'=>'Weekly','daily'=>'Daily','monthly'=>'Monthly'] as $val=>$lbl)
                    <option value="{{ $val }}" @selected(in_array($val, $selectedTypes))>{{ $lbl }}</option>
                @endforeach
            </select>

            <select name="rating[]" class="form-select">
                <option value="">Any Rating</option>
                @foreach(['Excellent','Good','Average','Poor'] as $band)
                    <option value="{{ $band }}" @selected(in_array($band, $selectedRatings))>{{ $band }}</option>
                @endforeach
            </select>

            @php $dcSort = request('sort', 'route'); @endphp
            <select name="sort" class="form-select" title="Order By">
                <option value="route"          @selected($dcSort === 'route')>Route Order (Area)</option>
                <option value="recent"         @selected($dcSort === 'recent')>Recent First</option>
                <option value="oldest"         @selected($dcSort === 'oldest')>Oldest First</option>
                <option value="remaining_desc" @selected($dcSort === 'remaining_desc')>Remaining High → Low</option>
                <option value="remaining_asc"  @selected($dcSort === 'remaining_asc')>Remaining Low → High</option>
                <option value="name_asc"       @selected($dcSort === 'name_asc')>Name A → Z</option>
            </select>

            <input type="date" name="from" value="{{ request('from') }}" class="form-control dc-filter-date">
            <input type="date" name="to"   value="{{ request('to') }}"   class="form-control dc-filter-date">

            <label class="form-check d-flex align-items-center gap-1 mb-0" style="white-space:nowrap">
                <input type="checkbox" class="form-check-input mt-0" name="due_today" value="1"
                       @checked(request()->boolean('due_today'))>
                <span class="small text-muted">Due / Overdue</span>
            </label>

            <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#dcMoreFilters"
                    aria-expanded="{{ $dcHasAdvanced ? 'true' : 'false' }}" title="More filters">
                <i class="bi bi-sliders me-1"></i>More
            </button>

            <button class="btn btn-brand btn-sm ms-auto dc-filter-submit">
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
    @php
        $dcTodayTarget = max(0.01, (float) $summary['todays_collection'] + (float) $summary['todays_remaining']);
        $dcTodayPct    = min(100, (int) round(((float) $summary['todays_collection'] / $dcTodayTarget) * 100));
    @endphp
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1 px-1 dc-controls-bar">
        <span class="small text-muted tabular-nums">
            Showing <strong id="visibleRowCount">0</strong> of <strong id="totalRowCount">0</strong> loans
        </span>
        <div class="d-flex align-items-center gap-2 flex-wrap flex-md-nowrap dc-entry-date-bar" id="dcEntryDateBar">
            <label for="dcGlobalEntryDate" class="small fw-semibold text-muted mb-0 d-flex align-items-center gap-1" style="white-space:nowrap">
                <i class="bi bi-calendar-event text-brand"></i> Entry Date:
            </label>
            <input type="date" id="dcGlobalEntryDate"
                   value="{{ today()->toDateString() }}"
                   max="{{ today()->toDateString() }}"
                   class="form-control form-control-sm dc-entry-date-input"
                   aria-label="Global collection entry date">
            <div class="btn-group btn-group-sm" role="group" aria-label="Quick entry date">
                <button type="button" class="btn btn-brand" id="dcDateTodayBtn">Today</button>
                <button type="button" class="btn btn-soft" id="dcDateYesterdayBtn">Yesterday</button>
            </div>
        </div>
        <div class="d-none d-lg-flex align-items-center gap-2 period-summary-pill tabular-nums">
            <span id="dcTodayProgressText">Today Progress: <strong>{{ $dcTodayPct }}%</strong> ({{ money($summary['todays_collection']) }} collected · {{ money($summary['todays_remaining']) }} left)</span>
            <div class="mini-progress" style="width:90px;margin:0"><div class="mini-progress__fill" id="dcTodayProgressFill" style="width:{{ $dcTodayPct }}%"></div></div>
        </div>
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
                            <td class="fw-bold text-brand grand-total-today tabular-nums" title="Today's collected total across displayed loans">
                                <span class="small text-muted fw-normal me-1">Today:</span><span class="grand-total-today-val">{{ money($grandTotals['today_collected']) }}</span>
                            </td>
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
    /* ── Compact header, KPI strip & filter chrome (md+) ────────── */
    @media (min-width: 768px) {
        .page-header { margin-bottom: .4rem !important; gap: .6rem !important; }
        .page-header__titles { display: flex; align-items: baseline; gap: .6rem; flex-wrap: nowrap; min-width: 0; }
        .page-header__title { font-size: 1.05rem !important; white-space: nowrap; }
        .page-header__subtitle { font-size: .72rem !important; margin: 0 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .dc-summary-compact {
            display: grid !important;
            grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
            gap: .38rem !important;
        }
        .dc-summary-compact > :last-child {
            grid-column: span 2;
        }
        @media (max-width: 1199.98px) {
            .dc-summary-compact {
                grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)) !important;
            }
            .dc-summary-compact > :last-child {
                grid-column: auto;
            }
        }
        .dc-summary-compact .summary-tile {
            padding: .34rem .55rem !important;
            min-height: 0 !important;
            gap: .45rem !important;
            border-radius: .55rem !important;
        }
        .dc-summary-compact .summary-tile__icon {
            width: 24px !important;
            height: 24px !important;
            font-size: .78rem !important;
            flex-shrink: 0;
        }
        .dc-summary-compact .summary-tile__value {
            font-size: .84rem !important;
            line-height: 1.15 !important;
        }
        .dc-summary-compact .summary-tile__label {
            font-size: .56rem !important;
            line-height: 1.15 !important;
            margin-top: 1px !important;
        }
        .dc-summary-compact .summary-tile__hint {
            display: none !important;
        }

        .dc-compact-filter {
            padding: .4rem .65rem !important;
        }
        .dc-compact-filter .khata-search-row { margin-bottom: 0 !important; }
        .dc-compact-filter .form-control,
        .dc-compact-filter .form-select,
        .dc-compact-filter .btn-sm {
            height: 30px !important;
            min-height: 30px !important;
            font-size: .75rem !important;
            padding-top: .15rem !important;
            padding-bottom: .15rem !important;
        }
        .dc-compact-filter .input-group-text {
            height: 30px !important;
            padding: .15rem .5rem !important;
        }
        .dc-controls-bar .dc-entry-date-bar {
            padding: .15rem .45rem !important;
        }
        .dc-controls-bar .dc-entry-date-input,
        .dc-controls-bar .btn-sm {
            height: 28px !important;
            min-height: 28px !important;
            font-size: .74rem !important;
            padding-top: .12rem !important;
            padding-bottom: .12rem !important;
        }
        .dc-controls-bar .period-summary-pill {
            padding: .2rem .6rem !important;
            font-size: .72rem !important;
        }
    }

    /* ── Scrollable table container ──────────────────────────────── */
    .collection-scroll-wrap {
        overflow: auto;
        max-height: calc(100svh - 215px);
        min-height: 380px;
    }
    .coll-row-highlight > td {
        background: #ecfdf5 !important;
        transition: background 1.4s ease;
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

    @media (min-width: 768px) {
        .dc-summary-collapse { display: block !important; height: auto !important; visibility: visible !important; }
    }

    /* ── Sticky first column ─────────────────────────────────────── */
    .collection-table th.col-sticky,
    .collection-table td.col-sticky {
        position: sticky;
        left: 0;
        z-index: 2;
        background: #fff;
        min-width: 140px;
        max-width: 185px;
    }
    .collection-table td.col-sticky > a {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 170px;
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
    .collection-table td, .collection-table th { vertical-align: middle; white-space: nowrap; padding: .36rem .48rem; font-size: .82rem; }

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
    .collect-th { min-width: 215px; }
    .collect-input { min-width: 82px; flex: 1 1 auto; }
    .collect-date-input {
        width: 118px;
        height: 24px;
        min-height: 24px;
        padding: .1rem .35rem;
        font-size: .7rem;
        color: #475569;
        background: #f8fafc;
        border-color: #e2e8f0;
    }
    .collect-date-input.is-backdated {
        background: #fffbeb;
        border-color: #f59e0b;
        color: #92400e;
        font-weight: 600;
    }
    .dc-entry-date-bar {
        padding: .25rem .55rem;
        border-radius: .6rem;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .dc-entry-date-bar.is-backdated {
        background: #fffbeb;
        border-color: #f59e0b;
    }
    .dc-entry-date-input { max-width: 142px; }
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

    .dc-filter-date   { max-width: 140px; }
    .dc-filter-submit { border-radius: 20px; padding: .28rem .85rem; }

    /* ── Mobile native-card collection layout ───────────────────── */
    @media (max-width: 767.98px) {
        .dc-filter-date { max-width: none; flex: 1 1 calc(50% - .3rem); min-width: 130px; }
        .dc-filter-submit { flex: 1 1 100%; justify-content: center; padding: .42rem .9rem; }

        .collection-scroll-wrap {
            overflow: visible;
            max-height: none;
            min-height: 0;
            background: #f1f5f9;
            padding: .25rem 0 .4rem;
        }
        .collection-table,
        .collection-table thead,
        .collection-table tbody { display: block; width: 100%; }

        .collection-table thead tr:first-child { display: none; }

        .collection-table thead tr.grand-total-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .35rem .5rem;
            padding: .65rem .75rem;
            background: #f0f4f8;
            border-bottom: 1px solid #e2e8f0;
            position: static;
        }
        .collection-table thead tr.grand-total-row th,
        .collection-table thead tr.grand-total-row td {
            position: static !important;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding: .1rem 0 !important;
            border: 0 !important;
            background: transparent !important;
            white-space: normal;
            min-width: 0 !important;
            width: auto !important;
            max-width: none !important;
        }
        .collection-table thead tr.grand-total-row .col-sticky { grid-column: 1 / 3; }
        .collection-table thead tr.grand-total-row .col-sticky::after { display: none; }
        .collection-table thead tr.grand-total-row td:nth-child(2) { display: none; }
        .collection-table thead tr.grand-total-row .grand-total-count {
            grid-column: 3;
            grid-row: 1;
            align-items: flex-end;
            text-align: right !important;
            font-weight: 600;
        }
        .collection-table thead tr.grand-total-row .grand-total-paid::before { content: 'PAID'; font-size: .62rem; font-weight: 700; color: #64748b; }
        .collection-table thead tr.grand-total-row .grand-total-loan::before { content: 'LOAN'; font-size: .62rem; font-weight: 700; color: #64748b; }
        .collection-table thead tr.grand-total-row .grand-total-remaining::before { content: 'REMAINING'; font-size: .62rem; font-weight: 700; color: #64748b; }

        .collection-table tbody tr.collection-area-row {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .25rem .5rem;
            margin: .65rem .55rem .3rem;
            padding: .55rem .75rem;
            background: var(--tint-slate);
            border-radius: .7rem;
            border: 1px solid #dbe4f0;
        }
        .collection-table tbody tr.collection-area-row > td {
            display: block;
            position: static !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            white-space: normal;
            min-width: 0 !important;
            width: auto !important;
            max-width: none !important;
            text-align: left !important;
        }
        .collection-table tbody tr.collection-area-row > td.area-sticky {
            grid-column: 1 / -1;
            font-size: .84rem;
            margin-bottom: .1rem;
        }
        .collection-table tbody tr.collection-area-row > td.area-sticky::after { display: none; }
        .collection-table tbody tr.collection-area-row > td:nth-child(2),
        .collection-table tbody tr.collection-area-row > td:last-child { display: none; }
        .collection-table tbody tr.collection-area-row > td.area-paid::before { content: 'Paid: '; color: #64748b; font-weight: 500; font-size: .7rem; }
        .collection-table tbody tr.collection-area-row > td.area-loan::before { content: 'Loan: '; color: #64748b; font-weight: 500; font-size: .7rem; }
        .collection-table tbody tr.collection-area-row > td.area-remaining::before { content: 'Bal: '; color: #64748b; font-weight: 500; font-size: .7rem; }
        .collection-table tbody tr.collection-area-row > td.area-paid,
        .collection-table tbody tr.collection-area-row > td.area-loan,
        .collection-table tbody tr.collection-area-row > td.area-remaining { font-size: .74rem; }

        .collection-table tbody tr[data-loan] {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .45rem .5rem;
            margin: .45rem .55rem;
            padding: .8rem;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: .85rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        }
        .collection-table tbody tr[data-loan] > td {
            display: block;
            position: static !important;
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
            white-space: normal;
            min-width: 0 !important;
            width: auto !important;
            max-width: none !important;
        }
        .collection-table tbody tr[data-loan] > td.col-sticky::after { display: none; }
        .collection-table tbody tr[data-loan] > td.coll-cell-cust {
            grid-column: 1 / 3;
            grid-row: 1;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-cust a {
            font-size: .95rem;
            line-height: 1.25;
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-actions {
            grid-column: 3;
            grid-row: 1;
            justify-self: end;
            align-self: start;
            text-align: right;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-status {
            grid-column: 1 / 2;
            grid-row: 2;
            align-self: center;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-rating {
            grid-column: 2 / 4;
            grid-row: 2;
            text-align: right;
            align-self: center;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-stat {
            text-align: left !important;
            background: #f8fafc !important;
            border-radius: .5rem;
            padding: .35rem .5rem !important;
            font-size: .8rem;
            font-weight: 600;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-stat::before {
            content: attr(data-label);
            display: block;
            font-size: .62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #64748b;
            margin-bottom: .1rem;
        }
        .collection-table tbody tr[data-loan] > td.coll-cell-collect {
            grid-column: 1 / -1;
            padding-top: .45rem !important;
            border-top: 1px dashed #e2e8f0 !important;
        }
        .collection-table tbody tr[data-loan] .collect-form { width: 100%; }
        .collection-table tbody tr[data-loan] .collect-input {
            flex: 1 1 auto;
            width: auto !important;
            max-width: none !important;
            min-height: 38px;
            font-size: .95rem;
        }
        .collection-table tbody tr[data-loan] .collect-form button[type="submit"] {
            min-width: 44px;
            min-height: 38px;
        }
        .collection-table tbody tr[data-loan] .collect-date-input {
            width: auto;
            max-width: 152px;
            height: 34px;
            min-height: 34px;
            font-size: 14px;
            padding: .2rem .45rem;
        }
        .dc-entry-date-bar { width: 100%; justify-content: space-between; }
        .dc-entry-date-input { flex: 1 1 140px; max-width: none; min-height: 38px !important; font-size: 15px !important; }
        .collection-table tbody tr[data-loan] > td.coll-cell-collect .today-badge {
            font-size: .68rem;
            padding: .22rem .5rem;
            margin-top: .4rem;
        }
        .collection-table tbody tr:not([data-loan]):not(.collection-area-row) { display: block; }
        .collection-table tbody tr:not([data-loan]):not(.collection-area-row) > td {
            display: block;
            width: 100%;
            white-space: normal;
        }
        .collection-table tbody tr.has-today-entry[data-loan] {
            background: #f0fdf4 !important;
            border-color: #bbf7d0 !important;
            border-left: 4px solid #16a34a !important;
        }
        .collection-table tbody tr.has-multiple-entries[data-loan] {
            background: #fffbeb !important;
            border-color: #fde68a !important;
            border-left: 4px solid #d97706 !important;
        }
        .collection-table tbody tr.has-new-loan[data-loan]:not(.has-today-entry):not(.has-multiple-entries) {
            background: #eff6ff !important;
            border-color: #bfdbfe !important;
            border-left: 4px solid #2563eb !important;
        }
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

    // ── Area collapse / expand (persisted per sheet + date in localStorage) ──
    var collSheetId = @json(\App\Support\SheetContext::activeId());
    var collTodayKey = @json(today()->toDateString());
    var COLLAPSED_STORE_KEY = 'fns:collCollapsed:s' + collSheetId + ':' + collTodayKey;

    function readCollapsedAreaKeys() {
        try {
            var raw = localStorage.getItem(COLLAPSED_STORE_KEY);
            var arr = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(arr) ? arr : []);
        } catch (_) {
            return new Set();
        }
    }

    function writeCollapsedAreaKeys(set) {
        try {
            localStorage.setItem(COLLAPSED_STORE_KEY, JSON.stringify(Array.from(set)));
        } catch (_) {}
    }

    function setAreaCollapsed(groupId, collapse, persist) {
        var areaRow = document.querySelector('[data-area-toggle="' + groupId + '"]');
        var chevron = areaRow && areaRow.querySelector('.area-chevron');
        var areaKey = areaRow ? (areaRow.dataset.areaKey || '') : '';
        document.querySelectorAll('[data-area-group="' + groupId + '"]').forEach(function (r) {
            r.classList.toggle('area-row-hidden', collapse);
        });
        if (chevron) chevron.classList.toggle('is-collapsed', collapse);

        if (persist !== false && areaKey) {
            var set = readCollapsedAreaKeys();
            if (collapse) set.add(areaKey);
            else set.delete(areaKey);
            writeCollapsedAreaKeys(set);
        }
    }

    function hasActiveTextSearch() {
        if (!filterForm) return false;
        var names = ['customer', 'mobile', 'txn_no'];
        for (var i = 0; i < names.length; i++) {
            var inp = filterForm.querySelector('[name="' + names[i] + '"]');
            if (inp && String(inp.value || '').trim() !== '') return true;
        }
        return false;
    }

    function applySavedCollapsedAreas() {
        if (hasActiveTextSearch()) return;
        var set = readCollapsedAreaKeys();
        if (!set.size) return;
        document.querySelectorAll('.collection-area-toggle').forEach(function (areaRow) {
            var key = areaRow.dataset.areaKey || '';
            if (key && set.has(key)) {
                setAreaCollapsed(areaRow.dataset.areaToggle, true, false);
            }
        });
    }

    function initAreaToggles() {
        document.querySelectorAll('.collection-area-toggle:not([data-toggle-bound])').forEach(function (areaRow) {
            areaRow.dataset.toggleBound = '1';
            areaRow.addEventListener('click', function () {
                var groupId = areaRow.dataset.areaToggle;
                var chevron = areaRow.querySelector('.area-chevron');
                var isCollapsed = chevron && chevron.classList.contains('is-collapsed');
                setAreaCollapsed(groupId, !isCollapsed, true);
                updateCounts();
            });
        });
    }
    initAreaToggles();

    document.getElementById('expandAllBtn') && document.getElementById('expandAllBtn').addEventListener('click', function () {
        document.querySelectorAll('[data-area-toggle]').forEach(function (r) {
            setAreaCollapsed(r.dataset.areaToggle, false, false);
        });
        writeCollapsedAreaKeys(new Set());
        updateCounts();
    });

    document.getElementById('collapseAllBtn') && document.getElementById('collapseAllBtn').addEventListener('click', function () {
        var allKeys = new Set();
        document.querySelectorAll('[data-area-toggle]').forEach(function (r) {
            setAreaCollapsed(r.dataset.areaToggle, true, false);
            if (r.dataset.areaKey) allKeys.add(r.dataset.areaKey);
        });
        writeCollapsedAreaKeys(allKeys);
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
    var gtTodayVal  = document.querySelector('.grand-total-today-val');
    var gtPaid      = document.querySelector('.grand-total-paid');
    var gtRemaining = document.querySelector('.grand-total-remaining');

    function syncTodayProgressUi(todayDelta) {
        var todayTotal = parseMoney(tiles.today);
        var remTotal   = parseMoney(tiles.todayRem);
        var mobEl      = document.getElementById('dcMobileTodayVal');
        if (mobEl) mobEl.textContent = money(todayTotal);

        if (typeof todayDelta === 'number' && Math.abs(todayDelta) > 0.0001) {
            var gtEl = document.querySelector('.grand-total-today-val');
            if (gtEl) setMoney(gtEl, Math.max(0, parseMoney(gtEl) + todayDelta));
        }

        var progText = document.getElementById('dcTodayProgressText');
        var progFill = document.getElementById('dcTodayProgressFill');
        if (progText || progFill) {
            var denom = Math.max(0.01, todayTotal + remTotal);
            var pct   = Math.min(100, Math.round((todayTotal / denom) * 100));
            if (progText) {
                progText.innerHTML = 'Today Progress: <strong>' + pct + '%</strong> (' + money(todayTotal) + ' collected · ' + money(remTotal) + ' left)';
            }
            if (progFill) progFill.style.width = pct + '%';
        }
    }

    // ── Non-blocking collector GPS cache (auto-attaches if permitted; button enables on-demand) ──
    var collectorCoords = null;
    var gpsBtn   = document.getElementById('gpsTrackBtn');
    var gpsLabel = document.getElementById('gpsTrackLabel');

    function setGpsUi(state) {
        if (!gpsBtn || !gpsLabel) return;
        gpsBtn.classList.remove('btn-outline-secondary', 'btn-outline-success', 'btn-outline-danger');
        if (state === 'on') {
            gpsBtn.classList.add('btn-outline-success');
            gpsLabel.textContent = 'GPS Ready';
        } else if (state === 'denied') {
            gpsBtn.classList.add('btn-outline-danger');
            gpsLabel.textContent = 'GPS Blocked';
        } else {
            gpsBtn.classList.add('btn-outline-secondary');
            gpsLabel.textContent = 'Enable GPS';
        }
    }

    function refreshCollectorGps(showAlert) {
        if (!navigator.geolocation) {
            if (showAlert) alert('Geolocation is not supported by this browser.');
            return;
        }
        navigator.geolocation.getCurrentPosition(function (pos) {
            collectorCoords = {
                lat: pos.coords.latitude.toFixed(8),
                lng: pos.coords.longitude.toFixed(8)
            };
            setGpsUi('on');
        }, function (err) {
            setGpsUi(err && err.code === 1 ? 'denied' : 'off');
            if (showAlert) alert('Could not get GPS location. Make sure site uses HTTPS and Location is allowed.');
        }, { enableHighAccuracy: true, timeout: 6000, maximumAge: 120000 });
    }

    gpsBtn && gpsBtn.addEventListener('click', function () { refreshCollectorGps(true); });

    if (navigator.geolocation && navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(function (res) {
            if (res.state === 'granted') {
                refreshCollectorGps(false);
            } else if (res.state === 'denied') {
                setGpsUi('denied');
            } else {
                setGpsUi('off');
            }
        }).catch(function () { setGpsUi('off'); });
    } else {
        setGpsUi('off');
    }

    // ── Global Entry Date bar (syncs all non-overridden row dates) ──
    var todayIso = @json(today()->toDateString());
    var yesterdayIso = @json(today()->subDay()->toDateString());
    var globalDateInput = document.getElementById('dcGlobalEntryDate');
    var entryDateBar = document.getElementById('dcEntryDateBar');
    var todayPresetBtn = document.getElementById('dcDateTodayBtn');
    var yesterdayPresetBtn = document.getElementById('dcDateYesterdayBtn');

    function updateEntryDateChrome() {
        if (!globalDateInput) return;
        var val = globalDateInput.value || todayIso;
        var isBackdated = val !== todayIso;
        entryDateBar && entryDateBar.classList.toggle('is-backdated', isBackdated);
        if (todayPresetBtn) {
            todayPresetBtn.className = 'btn ' + (val === todayIso ? 'btn-brand' : 'btn-soft');
        }
        if (yesterdayPresetBtn) {
            yesterdayPresetBtn.className = 'btn ' + (val === yesterdayIso ? 'btn-brand' : 'btn-soft');
        }
    }

    function syncRowDatesFromGlobal(forceAll) {
        if (!globalDateInput) return;
        var val = globalDateInput.value || todayIso;
        document.querySelectorAll('.collect-date-input').forEach(function (inp) {
            if (forceAll || !inp.dataset.manualDate) {
                inp.value = val;
            }
            inp.classList.toggle('is-backdated', (inp.value || todayIso) !== todayIso);
        });
        updateEntryDateChrome();
    }

    globalDateInput && globalDateInput.addEventListener('change', function () {
        if (!globalDateInput.value || globalDateInput.value > todayIso) {
            globalDateInput.value = todayIso;
        }
        syncRowDatesFromGlobal(true);
    });
    todayPresetBtn && todayPresetBtn.addEventListener('click', function () {
        if (!globalDateInput) return;
        globalDateInput.value = todayIso;
        syncRowDatesFromGlobal(true);
    });
    yesterdayPresetBtn && yesterdayPresetBtn.addEventListener('click', function () {
        if (!globalDateInput) return;
        globalDateInput.value = yesterdayIso;
        syncRowDatesFromGlobal(true);
    });
    updateEntryDateChrome();

    // ── Inline collection forms ───────────────────────────────────
    function initCollectForms() {
        document.querySelectorAll('.collect-date-input:not([data-date-bound])').forEach(function (inp) {
            inp.dataset.dateBound = '1';
            inp.addEventListener('change', function () {
                if (!inp.value || inp.value > todayIso) {
                    inp.value = todayIso;
                }
                inp.dataset.manualDate = '1';
                inp.classList.toggle('is-backdated', inp.value !== todayIso);
            });
        });

        document.querySelectorAll('.collect-form:not([data-collect-bound])').forEach(function (form) {
            form.dataset.collectBound = '1';
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var input     = form.querySelector('.collect-input');
                var dateInput = form.querySelector('.collect-date-input');
                var amount    = parseFloat(input.value);
                if (!amount || amount <= 0) { input.focus(); return; }

                var txnDate = (dateInput && dateInput.value) ? dateInput.value : (globalDateInput && globalDateInput.value ? globalDateInput.value : todayIso);

                form.classList.add('is-saving');
                var body = new FormData();
                body.append('amount', amount);
                body.append('payment_method', 'cash');
                body.append('transaction_date', txnDate);
                if (collectorCoords) {
                    body.append('collector_lat', collectorCoords.lat);
                    body.append('collector_lng', collectorCoords.lng);
                }

                fetch(form.dataset.action, {
                    method:  'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body:    body,
                })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    var row = document.getElementById('loan-row-' + data.loan.id);
                    if (row && typeof window.__fnsSaveListState === 'function') {
                        window.__fnsSaveListState(row);
                    }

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
                    if (data.is_today) {
                        setMoney(tiles.today,    parseMoney(tiles.today)    + data.amount);
                        setMoney(tiles.todayRem, Math.max(0, parseMoney(tiles.todayRem) - data.amount));
                        syncTodayProgressUi(data.amount);
                    }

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
                        if (badge && newCount > 0) {
                            badge.className = 'today-badge ' + (newCount > 1 ? 'today-badge--warn' : 'today-badge--ok');
                            badge.innerHTML = (newCount > 1
                                ? '<i class="bi bi-exclamation-triangle-fill"></i><span>' + newCount + '× today</span>'
                                : '<i class="bi bi-check-circle-fill"></i><span>Collected today</span>')
                                + '<span class="today-badge-amt">' + money(newAmount) + '</span>';
                        }
                    }

                    row.classList.add('row-flash');
                    setTimeout(function () { row.classList.remove('row-flash'); }, 1000);
                    if (window.showToast) {
                        var dateNote = data.is_today ? '' : ' (' + (data.date_label || txnDate) + ')';
                        window.showToast('Collected ' + money(data.amount) + dateNote + (data.loan.completed ? ' · Loan completed!' : ''), 'success');
                    }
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
            var gtTodayEl = document.querySelector('.grand-total-today-val');
            var gtPaidEl  = document.querySelector('.grand-total-paid');
            var gtLoanEl  = document.querySelector('.grand-total-loan');
            var gtRemEl   = document.querySelector('.grand-total-remaining');
            var gtCntEl   = document.querySelector('.grand-total-count');
            if (gtTodayEl && data.grandTotals.today_collected !== undefined) gtTodayEl.textContent = data.grandTotals.today_collected;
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
            setTile('sumToday',          data.summary.todays_collection);
            setTile('sumTodayGiven',     data.summary.todays_given);
            setTile('sumTodayCashGiven', data.summary.todays_cash_given);
            setTile('sumTodayCashHand',  data.summary.todays_cash_in_hand);
            setTile('sumTodayRem',       data.summary.todays_remaining);
            setTile('sumActiveCust',  String(data.summary.active_customers));
            setTile('sumActiveLoans', String(data.summary.active_loans));
            if (data.summary.completed_loans !== undefined) {
                setTile('sumCompleted', String(data.summary.completed_loans));
            }
            syncTodayProgressUi(0);

            // Reflect URL in address bar
            history.pushState({}, '', url);

            // Re-init dynamic behaviors for new rows
            initAreaToggles();
            applySavedCollapsedAreas();
            initCollectForms();
            syncRowDatesFromGlobal(false);
            updateCounts();
        })
        .catch(function () { collTbody.style.opacity = ''; });
    }

    // Bind filter form events
    filterForm && filterForm.querySelectorAll('select, input[type=checkbox]').forEach(function (s) {
        s.addEventListener('change', applyCollectionFilter);
    });
    filterForm && filterForm.querySelectorAll('input[type=date], input[type=number]').forEach(function (i) {
        i.addEventListener('change', applyCollectionFilter);
    });
    filterForm && filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        applyCollectionFilter();
    });

    // Quick-fill installment pill click
    collTbody && collTbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.quick-inst-btn');
        if (!btn) return;
        var cell = btn.closest('[data-collect-cell]');
        var inp = cell ? cell.querySelector('.collect-input') : null;
        if (inp) {
            inp.value = btn.dataset.amount;
            inp.focus();
        }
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
        function entryEditInner(amount, dateVal) {
            var d = dateVal || todayIso;
            return '<div class="d-flex flex-column gap-1 flex-grow-1">'
                 + '<input type="number" step="0.01" min="0.01" class="form-control form-control-sm coll-entry-input" value="' + amount + '">'
                 + '<input type="date" max="' + todayIso + '" class="form-control form-control-sm coll-entry-date" value="' + d + '">'
                 + '</div>'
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
                     + ' data-entry-date="' + (e.date || todayIso) + '"'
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
                var activeDate = (globalDateInput && globalDateInput.value) ? globalDateInput.value : todayIso;
                var form = document.createElement('form');
                form.className = 'collect-form';
                form.dataset.action = collBase + '/' + data.loan.id + '/collect';
                form.innerHTML = '<input type="hidden" name="_token" value="' + csrf + '">'
                    + '<div class="d-flex gap-1 align-items-center">'
                    + '<input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm collect-input" placeholder="0.00">'
                    + '<button type="submit" class="btn btn-success btn-sm px-2" title="Save"><i class="bi bi-check-lg"></i></button>'
                    + '</div>'
                    + '<div class="collect-subrow d-flex align-items-center justify-content-between gap-2 mt-1">'
                    + '<span></span>'
                    + '<input type="date" name="transaction_date" value="' + activeDate + '" max="' + todayIso + '" class="form-control form-control-sm collect-date-input" title="Collection entry date">'
                    + '</div>';
                cell.insertBefore(form, cell.firstChild);
                initCollectForms();
                syncRowDatesFromGlobal(false);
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
            syncTodayProgressUi(-amount);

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
                syncTodayProgressUi(delta);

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
            e.stopPropagation();

            // ── Enter edit mode ──
            if (e.target.closest('.coll-entry-edit')) {
                entryEl.classList.add('coll-entry--editing');
                entryEl.innerHTML = entryEditInner(entryEl.dataset.entryAmt, entryEl.dataset.entryDate);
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
                var saveBtn  = e.target.closest('.coll-entry-save');
                var input    = entryEl.querySelector('.coll-entry-input');
                var dateInp  = entryEl.querySelector('.coll-entry-date');
                var newAmt   = parseFloat(input.value);
                var newDate  = (dateInp && dateInp.value) ? dateInp.value : (entryEl.dataset.entryDate || todayIso);
                if (!newAmt || newAmt <= 0) { input.focus(); return; }
                var oldAmt   = parseFloat(entryEl.dataset.entryAmt) || 0;
                var movedOffToday = newDate !== todayIso;
                var wasCompleted = rowIsCompleted();
                saveBtn.disabled = true;

                var fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('amount', newAmt);
                fd.append('transaction_date', newDate);

                fetch(collBase + '/entries/' + entryEl.dataset.entryId, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd,
                })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    applyRowUpdate(data);
                    if (movedOffToday) {
                        adjustSummaryAfterEdit(-oldAmt, wasCompleted, data.loan);
                        entryEl.remove();
                        if (!body.querySelector('.coll-entry')) closePop();
                        else positionPop(currentBadge);
                    } else {
                        adjustSummaryAfterEdit(newAmt - oldAmt, wasCompleted, data.loan);
                        entryEl.dataset.entryAmt = newAmt;
                        entryEl.dataset.entryDate = newDate;
                        entryEl.classList.remove('coll-entry--editing');
                        entryEl.innerHTML = entryDisplayInner(newAmt, entryEl.dataset.entryNo, entryEl.dataset.entryTime);
                        positionPop(currentBadge);
                    }
                    if (window.showToast) window.showToast('Entry updated (' + money(newAmt) + (movedOffToday ? ' · ' + newDate : '') + ')', 'success');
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
                    if (window.showToast) window.showToast('Entry deleted (' + money(amount) + ')', 'info');
                })
                .catch(function () { btn.disabled = false; alert('Failed to delete entry. Please try again.'); });
                return;
            }
        });

        document.addEventListener('click', function (e) {
            if (pop.style.display !== 'block') return;
            if (!document.body.contains(e.target)) return;
            if (!pop.contains(e.target) && !e.target.closest('[data-today-badge]')) closePop();
        });
        window.addEventListener('resize', closePop);
        document.addEventListener('scroll', closePop, true);
    })();

    // ── Shared lightweight floating Action Menu for Daily Collection rows ──
    (function () {
        var menu = document.createElement('div');
        menu.id = 'collSharedActionMenu';
        menu.className = 'dropdown-menu shadow-lg border';
        menu.style.cssText = 'position:fixed;z-index:1085;min-width:215px;display:none;margin:0;';
        document.body.appendChild(menu);

        var collUrl = '{{ route('collections.index') }}';
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var lastCollLoanId = '';
        var lastCollCustId = '';

        function saveCollectionListState(triggerEl) {
            try {
                var row = triggerEl && triggerEl.closest ? triggerEl.closest('tr[data-loan]') : null;
                var lid = (row && row.dataset.loan) || (triggerEl && triggerEl.dataset && triggerEl.dataset.loanId) || lastCollLoanId || '';
                var cid = (row && row.dataset.customer) || (triggerEl && triggerEl.dataset && triggerEl.dataset.custId) || lastCollCustId || '';
                if (lid) lastCollLoanId = String(lid);
                if (cid) lastCollCustId = String(cid);
                var wrap = document.querySelector('.collection-scroll-wrap');
                sessionStorage.setItem('fns:collState:' + (location.pathname + location.search), JSON.stringify({
                    loanId: String(lid),
                    customerId: String(cid),
                    scrollTop: wrap ? wrap.scrollTop : 0,
                    windowScrollY: window.scrollY || 0
                }));
            } catch (_) {}
        }

        function restoreCollectionListState() {
            // Always restore collapsed areas FIRST so scrollTop and row positions match!
            applySavedCollapsedAreas();
            updateCounts();

            var saved = null;
            try {
                var raw = sessionStorage.getItem('fns:collState:' + (location.pathname + location.search));
                if (raw) saved = JSON.parse(raw);
            } catch (_) {}
            if (!saved) return false;

            if (saved.loanId) lastCollLoanId = String(saved.loanId);
            if (saved.customerId) lastCollCustId = String(saved.customerId);

            var targetRow = saved.loanId
                ? document.getElementById('loan-row-' + saved.loanId)
                : (saved.customerId ? document.querySelector('tr[data-customer="' + saved.customerId + '"]') : null);

            if (targetRow) {
                var areaGrp = targetRow.dataset.areaGroup;
                var areaKey = targetRow.dataset.areaKey || '';
                if (areaGrp && targetRow.classList.contains('area-row-hidden') && !readCollapsedAreaKeys().has(areaKey)) {
                    setAreaCollapsed(areaGrp, false, false);
                    updateCounts();
                }
            }

            var wrap = document.querySelector('.collection-scroll-wrap');
            if (wrap && typeof saved.scrollTop === 'number' && saved.scrollTop > 0) {
                wrap.scrollTop = saved.scrollTop;
            }
            if (typeof saved.windowScrollY === 'number' && saved.windowScrollY > 0) {
                window.scrollTo(0, saved.windowScrollY);
            }
            if (targetRow && !targetRow.classList.contains('area-row-hidden')) {
                if (!(saved.scrollTop > 0) && !(saved.windowScrollY > 0)) {
                    targetRow.scrollIntoView({ block: 'center' });
                }
                targetRow.classList.add('coll-row-highlight');
                setTimeout(function () { targetRow.classList.remove('coll-row-highlight'); }, 2200);
            }
            return Boolean((saved.scrollTop && saved.scrollTop > 0) || (saved.windowScrollY && saved.windowScrollY > 0) || targetRow);
        }

        // Persist scroll position smoothly while scrolling & before leaving / submitting menu actions
        var scrollSaveTimer = null;
        var collWrapEl = document.querySelector('.collection-scroll-wrap');
        collWrapEl && collWrapEl.addEventListener('scroll', function () {
            clearTimeout(scrollSaveTimer);
            scrollSaveTimer = setTimeout(function () { saveCollectionListState(null); }, 150);
        }, { passive: true });
        if (window.__fnsCollPagehide) {
            window.removeEventListener('pagehide', window.__fnsCollPagehide);
        }
        window.__fnsCollPagehide = function () {
            if (location.pathname === '/collections') saveCollectionListState(null);
        };
        window.addEventListener('pagehide', window.__fnsCollPagehide);
        menu.addEventListener('click', function () { saveCollectionListState(null); }, true);
        menu.addEventListener('submit', function () { saveCollectionListState(null); }, true);
        collTbody && collTbody.addEventListener('click', function (e) {
            var trig = e.target.closest('a[href], [data-change-area], [data-change-flag], .collect-input');
            if (trig) saveCollectionListState(trig);
        }, true);

        window.__fnsSaveListState = saveCollectionListState;
        window.__fnsRestoreListState = restoreCollectionListState;

        function closeMenu() { menu.style.display = 'none'; }

        function buildHtml(d) {
            var lid = d.loanId, cid = d.custId, did = d.disbursalId, st = d.status;
            var html = ''
                + '<a class="dropdown-item" href="/loans/create?customer_id=' + cid + '"><i class="bi bi-plus-circle me-2"></i>Add New Loan</a>'
                + '<a class="dropdown-item" href="/loans/' + lid + '/edit"><i class="bi bi-pencil me-2"></i>Edit Loan Details</a>';
            if (did) {
                html += '<a class="dropdown-item" href="/transactions/' + did + '/edit?redirect_to=' + encodeURIComponent(collUrl) + '"><i class="bi bi-receipt me-2"></i>Edit Disbursal Txn</a>';
            }
            html += '<a class="dropdown-item" href="/ledgers/' + lid + '"><i class="bi bi-journal-text me-2"></i>Ledger Statement</a>'
                + '<a class="dropdown-item" href="/loans/' + lid + '"><i class="bi bi-clock-history me-2"></i>Transaction History</a>'
                + '<a class="dropdown-item" href="/loans/' + lid + '#collections"><i class="bi bi-list-check me-2"></i>Collection History</a>'
                + '<hr class="dropdown-divider">';
            if (st !== 'completed') {
                html += '<form action="/loans/' + lid + '/complete" method="POST" data-no-pjax onsubmit="return confirm(\'Mark this loan as completed?\')">'
                    + '<input type="hidden" name="_token" value="' + csrfToken + '">'
                    + '<button class="dropdown-item text-success"><i class="bi bi-check2-circle me-2"></i>Mark Completed</button></form>';
            }
            if (st !== 'inactive') {
                html += '<form action="/loans/' + lid + '/inactivate" method="POST" data-no-pjax onsubmit="return confirm(\'Mark this loan inactive? It will be excluded from balances.\')">'
                    + '<input type="hidden" name="_token" value="' + csrfToken + '">'
                    + '<button class="dropdown-item text-warning"><i class="bi bi-pause-circle me-2"></i>Mark Inactive</button></form>';
            } else {
                html += '<form action="/loans/' + lid + '/reactivate" method="POST" data-no-pjax>'
                    + '<input type="hidden" name="_token" value="' + csrfToken + '">'
                    + '<button class="dropdown-item text-primary"><i class="bi bi-play-circle me-2"></i>Reactivate</button></form>';
            }
            html += '<form action="/loans/' + lid + '" method="POST" data-no-pjax onsubmit="return confirm(\'Delete this loan and all its transactions, discount & referral bonus permanently?\')">'
                + '<input type="hidden" name="_token" value="' + csrfToken + '">'
                + '<input type="hidden" name="_method" value="DELETE">'
                + '<button class="dropdown-item text-danger"><i class="bi bi-trash3 me-2"></i>Delete Loan</button></form>';
            return html;
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.coll-action-trigger');
            if (!btn) {
                if (!menu.contains(e.target)) closeMenu();
                return;
            }
            lastCollLoanId = btn.dataset.loanId || '';
            lastCollCustId = btn.dataset.custId || '';
            e.preventDefault();
            e.stopPropagation();
            menu.innerHTML = buildHtml(btn.dataset);
            menu.style.display = 'block';
            var r = btn.getBoundingClientRect();
            var mw = menu.offsetWidth || 215, mh = menu.offsetHeight || 240;
            var left = Math.max(8, Math.min(r.right - mw, window.innerWidth - mw - 8));
            var top  = (r.bottom + 4 + mh > window.innerHeight - 10) ? Math.max(8, r.top - mh - 4) : (r.bottom + 4);
            menu.style.left = left + 'px';
            menu.style.top  = top + 'px';
        });
        window.addEventListener('resize', closeMenu);
        document.addEventListener('scroll', closeMenu, true);
        restoreCollectionListState();
    })();
})();
</script>
@endpush
