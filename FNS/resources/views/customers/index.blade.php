@extends('layouts.app')
@section('title', 'Customers')

@section('content')
@php
    $sortBy  = request('sort_by', '');
    $sortDir = request('sort_dir', 'asc');
@endphp

<x-page-header title="Customers" subtitle="Manage customers, balances and collections" icon="bi-people">
    <a href="{{ route('reports.index') }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-file-bar-graph me-1"></i> View Report
    </a>
    <a href="{{ route('customers.create') }}" class="btn btn-brand btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Add Customer
    </a>
</x-page-header>

{{-- ── Khatabook-style two-panel split (desktop) ── --}}
<div class="khata-split-view list-expanded">

    {{-- ══ LEFT PANEL: customer list ══ --}}
    <div class="khata-list-col">

        {{-- Tabs + compact headline totals (single row on desktop) --}}
        <div class="khata-tabs">
            <a href="{{ route('customers.index', request()->except('page')) }}" class="khata-tab active">
                Customers <span class="khata-tab-badge" id="khataTabBadge">{{ $customers->total() }}</span>
            </a>
            <a href="{{ route('suppliers.index') }}" class="khata-tab">Suppliers</a>

            <div class="khata-tabs-totals d-none d-md-flex align-items-center gap-3 ms-auto pe-2">
                <div class="khata-total-item">
                    <span class="khata-total-label">You'll Give</span>
                    <span class="khata-total-val text-danger tabular-nums" id="khataYoullGive">{{ money($youllGiveTotal) }}</span>
                    <i class="bi bi-arrow-down-left text-danger" style="font-size:.75rem"></i>
                </div>
                <div class="khata-total-item">
                    <span class="khata-total-label">You'll Get</span>
                    <span class="khata-total-val text-success tabular-nums" id="khataYoullGet">{{ money($youllGetTotal) }}</span>
                    <i class="bi bi-arrow-up-right text-success" style="font-size:.75rem"></i>
                </div>
                <a href="{{ route('customers.report', request()->only(['area_id', 'trust_flag', 'unpaid_filter', 'unpaid_since'])) }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-outline-secondary btn-sm py-0 px-2 khata-report-btn" style="height:26px;line-height:24px">
                    <i class="bi bi-file-bar-graph me-1"></i>Collectability Report
                </a>
            </div>

            <button type="button" class="btn-icon btn-icon-view khata-list-expand-btn d-none d-lg-inline-flex"
                    onclick="toggleExpandList(this)" title="Expand List" style="margin:.2rem .4rem .2rem 0;flex-shrink:0">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
        </div>

        {{-- Totals bar (compact single-line KPI strip; mobile shows Give/Get here too) --}}
        <div class="khata-totals">
            <div class="d-flex d-md-none align-items-center justify-content-between w-100 gap-2">
                <div class="khata-total-item">
                    <span class="khata-total-label">You'll Give</span>
                    <span class="khata-total-val text-danger tabular-nums">{{ money($youllGiveTotal) }}</span>
                    <i class="bi bi-arrow-down-left text-danger" style="font-size:.75rem"></i>
                </div>
                <div class="khata-total-item">
                    <span class="khata-total-label">You'll Get</span>
                    <span class="khata-total-val text-success tabular-nums">{{ money($youllGetTotal) }}</span>
                    <i class="bi bi-arrow-up-right text-success" style="font-size:.75rem"></i>
                </div>
            </div>
            @if(!empty($headerBreakdown))
                <div class="d-flex align-items-center gap-1 khata-breakdown-strip" style="font-size:.7rem">
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle tabular-nums" title="Will Pay (Trusted active)">
                        <i class="bi bi-shield-check me-1"></i>Will Pay: <strong id="khataReliableTotal">{{ money($headerBreakdown['reliable_amount'] ?? 0) }}</strong> (<span id="khataReliableCount">{{ $headerBreakdown['reliable_count'] ?? 0 }}</span>)
                    </span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle tabular-nums" title="Chance to Pay (Delayed / irregular)">
                        <i class="bi bi-hourglass-split me-1"></i>Chance: <strong id="khataChanceTotal">{{ money($headerBreakdown['chance_amount'] ?? 0) }}</strong> (<span id="khataChanceCount">{{ $headerBreakdown['chance_count'] ?? 0 }}</span>)
                    </span>
                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle tabular-nums" title="Won't Pay / Missing (Nill)">
                        <i class="bi bi-slash-circle me-1"></i>Won't Pay: <strong id="khataNotPayableTotal">{{ money($headerBreakdown['not_payable_amount'] ?? 0) }}</strong> (<span id="khataNotPayableCount">{{ $headerBreakdown['not_payable_count'] ?? 0 }}</span>)
                    </span>
                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle tabular-nums" title="Realistic Collectable = Will Pay + Chance">
                        <i class="bi bi-cash-coin me-1"></i>Active Collectable: <strong id="khataActiveCollectable">{{ money($headerBreakdown['active_collectable_amount'] ?? 0) }}</strong>
                    </span>
                </div>
            @endif
        </div>

        {{-- Compact single-row search + inline Added Date (xl+) + collapsible Alpine filter popover/sheet --}}
        @php
            $custFilterCount = collect([
                request('area_id'),
                request('filter'),
                request('trust_flag'),
                request('unpaid_filter'),
                request('unpaid_since'),
                request('from'),
                request('to'),
                $sortBy ?: null,
                request()->boolean('missing') ? '1' : null,
                $showHidden ? '1' : null,
                $hiddenOnly ? '1' : null,
            ])->filter(fn ($v) => $v !== null && $v !== '')->count();
        @endphp
        <form method="GET" action="{{ route('customers.index') }}" id="customerFilterForm"
              x-data="{ open: false }"
              @keydown.escape.window="open = false"
              class="khata-filter-area compact-filter-popover">
            <input type="hidden" name="user_lat" id="custUserLat" value="{{ request('user_lat') }}">
            <input type="hidden" name="user_lng" id="custUserLng" value="{{ request('user_lng') }}">
            <div class="khata-search-inline-bar">
                <div class="input-group input-group-sm flex-grow-1" style="min-width:160px">
                    <span class="input-group-text bg-white border-end-0" style="border-radius:.45rem 0 0 .45rem">
                        <x-lucide name="search" size="14" class="text-muted" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control border-start-0 ps-0"
                           style="border-radius:0 .45rem .45rem 0;height:34px"
                           placeholder="Search name or phone…">
                </div>

                <div class="khata-added-date-inline d-flex align-items-center gap-1 flex-shrink-0">
                    <span class="small text-muted fw-medium d-flex align-items-center gap-1" style="font-size:.72rem;white-space:nowrap">
                        <i class="bi bi-calendar-plus text-brand"></i> <span class="d-none d-xl-inline">Added:</span>
                    </span>
                    <input type="date" name="from" id="custFromDate" value="{{ request('from') }}"
                           max="{{ now()->toDateString() }}"
                           class="form-control form-control-sm khata-date-inp"
                           title="Added from date">
                    <span class="small text-muted">–</span>
                    <input type="date" name="to" id="custToDate" value="{{ request('to') }}"
                           max="{{ now()->toDateString() }}"
                           class="form-control form-control-sm khata-date-inp"
                           title="Added to date">
                    <button type="button" id="custAddedTodayBtn"
                            class="btn btn-sm py-0 px-2 {{ request('from') === now()->toDateString() && request('to') === now()->toDateString() ? 'btn-brand' : 'btn-soft' }}"
                            style="height:34px;white-space:nowrap;font-size:.74rem">
                        Today
                    </button>
                </div>

                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" id="nearestFirstBtn"
                            class="btn {{ $sortBy === 'nearest' ? 'btn-brand' : 'btn-soft' }} btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1 px-2"
                            style="height:34px" title="Sort customers nearest to your current GPS">
                        <x-lucide name="compass" size="14" />
                        <span class="d-none d-sm-inline">Nearest</span>
                    </button>
                    <button type="button" @click="open = !open"
                            class="btn btn-soft btn-sm flex-shrink-0 d-inline-flex align-items-center gap-1 px-2"
                            style="height:34px" title="Filters">
                        <x-lucide name="sliders-horizontal" size="14" />
                        <span class="d-none d-sm-inline">Filters</span>
                        @if($custFilterCount > 0)
                            <span class="badge rounded-pill bg-success">{{ $custFilterCount }}</span>
                        @endif
                    </button>
                    <a href="{{ route('customers.index') }}" id="khataClearBtn" class="btn btn-soft btn-sm flex-shrink-0 px-2 d-inline-flex align-items-center" style="height:34px" title="Clear">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </div>

            {{-- Quick preset pills (compact single horizontal scrollable row on desktop) --}}
            <div class="d-none d-xl-flex align-items-center gap-1 mt-1 khata-preset-scroll preset-pills">
                @php $custTodayStr = now()->toDateString(); @endphp
                <a href="{{ route('customers.index') }}" class="preset-pill {{ !request('filter') && !request('trust_flag') && !request('unpaid_filter') && !request('unpaid_since') && !request()->boolean('missing') && !request()->filled('from') && !request()->filled('to') ? 'is-active' : '' }}">All</a>
                <a href="{{ route('customers.index', ['trust_flag' => 'reliable']) }}" class="preset-pill {{ request('trust_flag') === 'reliable' ? 'is-active' : '' }}" style="{{ request('trust_flag') === 'reliable' ? '' : 'color:#15803d;border-color:#bbf7d0' }}">Will Pay</a>
                <a href="{{ route('customers.index', ['trust_flag' => 'partial_chance']) }}" class="preset-pill {{ request('trust_flag') === 'partial_chance' ? 'is-active' : '' }}" style="{{ request('trust_flag') === 'partial_chance' ? '' : 'color:#b45309;border-color:#fde68a' }}">Chance</a>
                <a href="{{ route('customers.index', ['trust_flag' => 'not_payable']) }}" class="preset-pill {{ request('trust_flag') === 'not_payable' ? 'is-active' : '' }}" style="{{ request('trust_flag') === 'not_payable' ? '' : 'color:#b91c1c;border-color:#fecaca' }}">Won't Pay / Nill</a>
                <a href="{{ route('customers.index', ['unpaid_filter' => '6_months']) }}" class="preset-pill {{ request('unpaid_filter') === '6_months' ? 'is-active' : '' }}">6m+ Unpaid</a>
                <a href="{{ route('customers.index', ['from' => $custTodayStr, 'to' => $custTodayStr]) }}" class="preset-pill {{ request('from') === $custTodayStr && request('to') === $custTodayStr ? 'is-active' : '' }}">Added Today</a>
                <a href="{{ route('customers.index', ['filter' => 'get']) }}" class="preset-pill {{ request('filter') === 'get' ? 'is-active' : '' }}">You'll Get</a>
                <a href="{{ route('customers.index', ['filter' => 'give']) }}" class="preset-pill {{ request('filter') === 'give' ? 'is-active' : '' }}">You'll Give</a>
                <a href="{{ route('customers.index', ['filter' => 'settled']) }}" class="preset-pill {{ request('filter') === 'settled' ? 'is-active' : '' }}">Settled</a>
                <a href="{{ route('customers.index', ['filter' => 'opening']) }}" class="preset-pill {{ request('filter') === 'opening' ? 'is-active' : '' }}">Opening Bal</a>
                <a href="{{ route('customers.index', ['missing' => 1]) }}" class="preset-pill {{ request()->boolean('missing') ? 'is-active' : '' }}">Missing</a>
            </div>

            <div class="compact-filter-backdrop d-md-none" x-show="open" x-cloak @click="open = false"></div>

            <div class="compact-filter-panel" style="left:0;right:auto;width:min(360px,95vw)" x-show="open" x-cloak @click.outside="open = false">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small"><i class="bi bi-funnel text-brand me-1"></i> Filter Customers</span>
                    <button type="button" class="btn-close btn-sm" @click="open = false" aria-label="Close"></button>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Area</label>
                        <select name="area_id" class="form-select form-select-sm">
                            <option value="">All Areas</option>
                            @foreach($areas as $area)
                                <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>
                                    {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Balance</label>
                        <select name="filter" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="give"    @selected(request('filter')==='give')>You'll Give</option>
                            <option value="get"     @selected(request('filter')==='get')>You'll Get</option>
                            <option value="settled" @selected(request('filter')==='settled')>Settled</option>
                            <option value="opening" @selected(request('filter')==='opening')>Has Opening Balance</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Sort By</label>
                        <select name="sort_by" id="custSortSelect" class="form-select form-select-sm">
                            <option value=""             @selected($sortBy==='')>Most Recent</option>
                            <option value="newest"       @selected($sortBy==='newest')>Newest Added</option>
                            <option value="oldest"       @selected($sortBy==='oldest')>Oldest Added</option>
                            <option value="nearest"      @selected($sortBy==='nearest')>Nearest First (GPS)</option>
                            <option value="name"         @selected($sortBy==='name')>Name A–Z</option>
                            <option value="balance_desc" @selected($sortBy==='balance_desc')>Amount ↓</option>
                            <option value="balance_asc"  @selected($sortBy==='balance_asc')>Amount ↑</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Trust / Collectability</label>
                        <select name="trust_flag" class="form-select form-select-sm">
                            <option value="">All Flags</option>
                            <option value="reliable"       @selected(request('trust_flag')==='reliable')>Will Pay (Trusted)</option>
                            <option value="partial_chance" @selected(request('trust_flag')==='partial_chance')>Chance to Pay</option>
                            <option value="not_payable"    @selected(request('trust_flag')==='not_payable')>Won't Pay / Nill</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Unpaid Duration</label>
                        <select name="unpaid_filter" class="form-select form-select-sm">
                            <option value="">Any Duration</option>
                            <option value="recent_30" @selected(request('unpaid_filter')==='recent_30')>Active (Paid &lt;30d)</option>
                            <option value="30_plus"   @selected(request('unpaid_filter')==='30_plus')>Unpaid 30+ Days</option>
                            <option value="60_plus"   @selected(request('unpaid_filter')==='60_plus')>Unpaid 60+ Days</option>
                            <option value="90_plus"   @selected(request('unpaid_filter')==='90_plus')>Unpaid 90+ Days</option>
                            <option value="6_months"  @selected(request('unpaid_filter')==='6_months')>Unpaid 6+ Months</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">No Payment Since (Date Cutoff)</label>
                        <input type="date" name="unpaid_since" value="{{ request('unpaid_since') }}"
                               max="{{ now()->toDateString() }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 d-flex gap-3 flex-wrap pt-1">
                        <label class="khata-flag-check">
                            <input type="checkbox" name="missing" value="1" @checked(request()->boolean('missing'))>
                            <i class="bi bi-exclamation-triangle-fill text-warning"></i> Missing
                        </label>
                        <label class="khata-flag-check">
                            <input type="checkbox" name="show_hidden" value="1" @checked($showHidden)>
                            <i class="bi bi-eye-slash text-secondary"></i> Hidden
                        </label>
                        <label class="khata-flag-check">
                            <input type="checkbox" name="hidden_only" value="1" @checked($hiddenOnly)>
                            <i class="bi bi-eye-slash-fill text-warning"></i> Hidden Only
                        </label>
                    </div>
                </div>
            </div>
        </form>

        {{-- Bulk action bar (shown when items are selected) --}}
        <div class="khata-bulk-bar d-none" id="khataBulkBar">
            <span class="small"><strong id="bulkCount">0</strong> selected</span>
            <button type="button" class="btn btn-sm ms-2" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a" id="bulkHideBtn">
                <i class="bi bi-eye-slash me-1"></i>Hide
            </button>
            <button type="button" class="btn btn-sm btn-soft ms-1" id="bulkClearBtn" title="Clear selection">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        {{-- Column header (desktop list-expanded mode only) --}}
        <div class="khata-col-header" id="khataColHeader">
            <span style="width:40px;flex-shrink:0"></span>
            <span class="px-2">Customer</span>
            <span>Area / Route</span>
            <span>Contact &amp; Mode</span>
            <span class="text-center">Signal</span>
            <span class="text-end">Given</span>
            <span class="text-end">Collected</span>
            <span class="text-end" style="flex-shrink:0">Balance</span>
        </div>

        {{-- Customer list --}}
        <div class="khata-customer-list" id="khataCustomerList">
            @include('customers._items')
        </div>

        {{-- Pagination --}}
        <div class="px-3 py-2 border-top bg-white khata-list-pagination">
            <x-pagination :paginator="$customers" label="customers" />
        </div>
    </div>

    {{-- ══ Customer hover card (global, positioned via JS) ══ --}}
    <div id="custHoverCard" style="display:none">
        <div class="chc-header">
            <span class="chc-avatar-dot"></span>
            <div>
                <div class="chc-name"></div>
                <div class="chc-code"></div>
            </div>
        </div>
        <div class="chc-rows">
            <div class="chc-row"><i class="bi bi-hash"></i><span>Txn No</span><span class="chc-val chc-v-txn-no">—</span></div>
            <div class="chc-row"><i class="bi bi-calendar3"></i><span>Last Txn</span><span class="chc-val chc-v-txn-date">—</span></div>
            <div class="chc-row"><i class="bi bi-currency-rupee"></i><span>Amount</span><span class="chc-val chc-v-txn-amount">—</span></div>
            <div class="chc-row"><i class="bi bi-arrow-left-right"></i><span>Type</span><span class="chc-val chc-v-txn-type">—</span></div>
            <div class="chc-row"><i class="bi bi-credit-card"></i><span>Method</span><span class="chc-val chc-v-method">—</span></div>
            <div class="chc-row"><i class="bi bi-telephone"></i><span>Phone</span><span class="chc-val chc-v-phone">—</span></div>
        </div>
        <div class="chc-balance">
            <span class="chc-bal-label">Net Balance</span>
            <span class="chc-bal-val"></span>
        </div>
    </div>

    {{-- ══ RIGHT PANEL: customer detail (desktop only) ══ --}}
    <div class="khata-detail-col d-none d-lg-flex flex-column" id="khataDetailCol">
        <div class="khata-detail-placeholder" id="khataPlaceholder">
            <i class="bi bi-person-circle" style="font-size:3rem;opacity:.2"></i>
            <p class="mt-2 text-muted small">Select a customer to view their transactions</p>
        </div>
        <div id="khataDetailContent" class="flex-grow-1 overflow-y-auto" style="display:none"></div>
    </div>

</div>
@endsection

@push('styles')
<style>
/* ── Compact page header on Customers page for maximum grid space ── */
@media (min-width: 992px) {
    .page-header {
        margin-bottom: .4rem !important;
        gap: .6rem !important;
    }
    .page-header__titles {
        display: flex;
        align-items: baseline;
        gap: .6rem;
        flex-wrap: nowrap;
        min-width: 0;
    }
    .page-header__title { font-size: 1.05rem !important; white-space: nowrap; }
    .page-header__subtitle { font-size: .74rem !important; margin: 0 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
}

/* ── Split-view shell ───────────────────────────────────── */
.khata-split-view {
    display: flex;
    height: calc(100vh - 106px);   /* viewport − topbar − compact page-header; cancels main pb-5 */
    min-height: 460px;
    overflow: hidden;
    margin: 0 -.75rem -2.75rem;    /* reclaim unused side/bottom padding without horizontal overflow */
    background: var(--bg);
    border: 1px solid #e2e8f0;
    border-radius: .65rem;
}

/* ── Left panel ─────────────────────────────────────────── */
.khata-list-col {
    width: 410px;
    min-width: 0;
    max-width: 100%;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    background: #fff;
    border-right: 1px solid #e2e8f0;
    overflow: hidden;
}

/* ── Right panel ────────────────────────────────────────── */
.khata-detail-col {
    flex: 1;
    background: #f8fafc;
    overflow: hidden;
    align-items: center;
    justify-content: center;
}
.khata-detail-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #9ca3af;
}

/* ── Tabs ───────────────────────────────────────────────── */
.khata-tabs {
    display: flex;
    align-items: center;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 .85rem;
    flex-shrink: 0;
    min-height: 38px;
}
.khata-tab {
    padding: .5rem .8rem;
    font-size: .82rem;
    font-weight: 600;
    color: #6b7280;
    text-decoration: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -1px;
    transition: color .15s, border-color .15s;
    display: flex;
    align-items: center;
    gap: .35rem;
    white-space: nowrap;
}
.khata-tab.active { color: var(--brand); border-bottom-color: var(--brand); }
.khata-tab:hover  { color: var(--brand); }
.khata-tab-badge  {
    background: var(--brand); color: #fff;
    font-size: .64rem; font-weight: 700;
    padding: .08rem .42rem; border-radius: 1rem;
}

/* ── Totals bar (compact single-line KPI strip) ─────────── */
.khata-totals {
    display: flex;
    align-items: center;
    gap: .5rem;
    padding: .3rem .85rem;
    border-bottom: 1px solid #f1f5f9;
    flex-shrink: 0;
    flex-wrap: wrap;
    background: #fff;
}
.khata-breakdown-strip {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    scrollbar-width: none;
    width: 100%;
    padding-bottom: 1px;
}
.khata-breakdown-strip::-webkit-scrollbar { display: none; }
.khata-breakdown-strip .badge { white-space: nowrap; font-size: .69rem; padding: .22rem .5rem; }
.khata-total-item {
    display: flex;
    align-items: baseline;
    gap: .25rem;
    white-space: nowrap;
}
.khata-total-label { font-size: .69rem; color: #6b7280; }
.khata-total-val   { font-size: .86rem; font-weight: 700; }
.khata-report-btn  { font-size: .71rem; white-space: nowrap; }

/* ── Filter area ────────────────────────────────────────── */
.khata-filter-area {
    padding: .38rem .85rem;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
    background: #fafbfc;
}
.khata-search-inline-bar {
    display: flex;
    align-items: center;
    gap: .4rem;
    flex-wrap: nowrap;
}
.khata-date-inp {
    width: 128px;
    height: 34px;
    font-size: .74rem;
    padding: .15rem .35rem;
}
.khata-preset-scroll {
    flex-wrap: nowrap !important;
    overflow-x: auto;
    scrollbar-width: none;
    width: 100%;
    padding-bottom: 1px;
}
.khata-preset-scroll::-webkit-scrollbar { display: none; }
.khata-preset-scroll .preset-pill {
    padding: .16rem .55rem;
    font-size: .69rem;
    white-space: nowrap;
    flex-shrink: 0;
}
@media (max-width: 1199.98px) {
    .khata-search-inline-bar { flex-wrap: wrap; }
    .khata-added-date-inline { order: 3; width: 100%; }
    .khata-date-inp { flex: 1 1 120px; width: auto; max-width: 150px; }
}
.khata-search-row {
    display: flex;
    gap: .4rem;
    margin-bottom: .4rem;
}
.khata-filter-row {
    display: flex;
    gap: .4rem;
    margin-bottom: .4rem;
}
.khata-filter-row .form-select { font-size: .75rem; }
.khata-flag-row {
    display: flex;
    align-items: center;
    gap: .75rem;
    flex-wrap: wrap;
}
.khata-flag-check {
    display: flex;
    align-items: center;
    gap: .3rem;
    font-size: .75rem;
    cursor: pointer;
    color: #4b5563;
    user-select: none;
}
.khata-flag-check input { cursor: pointer; }

/* ── Checkbox overlay on avatar ─────────────────────────── */
.cust-select-wrap {
    position: relative;
    flex-shrink: 0;
    width: 30px; height: 30px;
    cursor: pointer;
    margin: 0;
    display: block;
}
.cust-select-wrap .cust-select-chk {
    position: absolute;
    inset: 0;
    opacity: 0;
    width: 100%; height: 100%;
    cursor: pointer;
    z-index: 2;
    margin: 0;
}
.cust-av-check {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: #fff;
    font-size: .85rem;
    opacity: 0;
    background: var(--brand);
    transition: opacity .15s;
    pointer-events: none;
}
@media (min-width: 992px) {
    .khata-customer-item:hover .cust-av-check { opacity: .8; }
    .khata-customer-item.is-selected .cust-av-check { opacity: 1; }
}

/* ── Bulk action bar ─────────────────────────────────────── */
.khata-bulk-bar {
    display: flex;
    align-items: center;
    padding: .4rem 1rem;
    background: #eff6ff;
    border-bottom: 1px solid #bfdbfe;
    flex-shrink: 0;
    gap: .4rem;
}

/* ── Column header (desktop list-expanded only) ─────────── */
.khata-col-header {
    display: none;
    padding: .3rem .85rem;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    flex-shrink: 0;
    font-size: .63rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: #9ca3af;
}
@media (min-width: 992px) {
    .list-expanded .khata-col-header {
        display: grid !important;
        grid-template-columns:
            34px
            minmax(210px, 2.5fr)
            minmax(74px,  .75fr)
            minmax(94px,  .9fr)
            minmax(52px,  .5fr)
            minmax(82px,  .85fr)
            minmax(82px,  .85fr)
            minmax(90px,  .95fr);
        column-gap: .6rem;
        align-items: center;
    }
}

/* ── Column layout base (compact split panel) ───────────── */
.cust-col-info  { flex: 1 1 0; min-width: 0; }
.cust-col-extra { display: none; }

/* ── Mobile stats strip ─────────────────────────────────── */
.cust-stat-chip {
    font-size: .6rem;
    font-weight: 600;
    background: #f1f5f9;
    padding: .08rem .3rem;
    border-radius: .2rem;
    white-space: nowrap;
    line-height: 1.5;
}

/* ── Desktop full-width: CSS grid fills entire row ──────── */
/* Scoped to .d-lg-flex items ONLY so Bootstrap's d-lg-none  */
/* (display:none !important) on the mobile items is not      */
/* overridden by our grid rule.                              */
@media (min-width: 992px) {
    .list-expanded .khata-customer-item.d-lg-flex {
        display: grid !important;
        grid-template-columns:
            34px                    /* avatar         */
            minmax(210px, 2.5fr)    /* name + date    */
            minmax(74px,  .75fr)    /* area / route   */
            minmax(94px,  .9fr)     /* phone & mode   */
            minmax(52px,  .5fr)     /* signal         */
            minmax(82px,  .85fr)    /* given          */
            minmax(82px,  .85fr)    /* collected      */
            minmax(90px,  .95fr);   /* balance        */
        align-items: center;
        column-gap: .6rem;
        padding: .42rem .85rem;
    }
    /* remove Bootstrap px-2 padding from info cell; column-gap handles spacing */
    .list-expanded .khata-customer-item.d-lg-flex .cust-col-info {
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    /* hide duplicate Area badge inside Customer column (shown in Area/Route column) */
    .list-expanded .khata-customer-item.d-lg-flex .cust-area-inline {
        display: none !important;
    }
    /* keep customer name row crisp on one single line to show more rows */
    .list-expanded .khata-customer-item.d-lg-flex .cust-name-line {
        flex-wrap: nowrap !important;
    }
    /* show extra columns as vertical flex stacks inside their grid cell */
    .list-expanded .khata-customer-item.d-lg-flex .cust-col-extra {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .list-expanded .khata-customer-item.d-lg-flex .cust-col-signal    { align-items: center; }
    .list-expanded .khata-customer-item.d-lg-flex .cust-col-given     { align-items: flex-end; }
    .list-expanded .khata-customer-item.d-lg-flex .cust-col-collected { align-items: flex-end; }
    /* hide inline % next to date — the Signal column shows it instead */
    .list-expanded .khata-customer-item.d-lg-flex .cust-pct-inline    { display: none; }
    /* filter selects: prevent stretching to full panel width */
    .list-expanded .khata-filter-row .form-select {
        flex: 1 1 0;
        max-width: 200px;
    }
}

/* ── Customer list items ────────────────────────────────── */
.khata-customer-list {
    flex: 1;
    overflow-y: auto;
    overflow-x: auto;
}
.khata-customer-list::-webkit-scrollbar { width: 6px; height: 6px; }
.khata-customer-list::-webkit-scrollbar-track { background: transparent; }
.khata-customer-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

.khata-customer-item {
    display: flex;
    align-items: center;
    padding: .55rem .9rem;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: background .12s;
    user-select: none;
}
.khata-customer-item:hover   { background: #f5f9ff; }
.khata-customer-item.active  { background: #eff6ff; border-left: 3px solid var(--brand); }
.khata-customer-item:last-child { border-bottom: none; }

/* ── Expanded panel (list hidden) ──────────────────────── */
.khata-split-view.panel-expanded .khata-list-col { display: none !important; }
.khata-split-view.panel-expanded .khata-detail-col { flex: 1; }

/* ── Expanded list (detail hidden) ─────────────────────── */
.khata-split-view.list-expanded .khata-detail-col { display: none !important; }
.khata-split-view.list-expanded .khata-list-col { width: 100% !important; flex: 1 !important; }
/* Hide the expand-list button while already in list-expanded (full) mode */
.khata-split-view.list-expanded .khata-list-expand-btn { display: none !important; }

/* ── Mobile: full width ─────────────────────────────────── */
@media (max-width: 991.98px) {
    .khata-split-view {
        display: block;
        height: auto;
        overflow: visible;
        margin: 0;
    }
    .khata-list-col {
        width: 100%;
        min-width: 0;
        height: auto;
        overflow: visible;
    }
    .khata-customer-list { overflow: visible; }
    .khata-filter-row { flex-wrap: wrap; }
    .khata-filter-row .form-select { flex: 1 1 calc(50% - .25rem); min-width: 115px; min-height: 36px; font-size: .82rem; }
}
@media (max-width: 575.98px) {
    .khata-report-btn { display: none; }
    .khata-totals { justify-content: space-between; }
}

/* ── Detail panel content ───────────────────────────────── */
#khataDetailContent .panel-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.25rem 1.5rem;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}
#khataDetailContent .panel-balance {
    padding: .75rem 1.5rem;
    background: #fff;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.panel-entry-row {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: .5rem;
    align-items: start;
    padding: .85rem 1.5rem;
    border-bottom: 1px solid #f1f5f9;
    background: #fff;
}
.panel-entry-row:last-child { border-bottom: none; }
.panel-entry-row .col-gave  { text-align: right; color: #dc2626; font-weight: 600; min-width: 90px; font-size: .85rem; }
.panel-entry-row .col-got   { text-align: right; color: #16a34a; font-weight: 600; min-width: 90px; font-size: .85rem; }
.panel-entry-date    { font-size: .78rem; font-weight: 600; color: #1f2937; }
.panel-entry-balance { font-size: .72rem; color: #6b7280; margin-top: .1rem; }
.panel-entry-note    { font-size: .75rem; color: #4b5563; margin-top: .1rem; font-style: italic; }

/* Pagination sits flush inside the list footer */
.khata-list-pagination { flex-shrink: 0; padding: .35rem .85rem !important; }
.khata-list-pagination .khata-pagination-bar { margin-top: 0; }
</style>
@endpush

@push('scripts')
<script>
var activeItem = null;

// ── AJAX filter / search / pagination (no full-page reload) ──────────────
(function () {
    var form   = document.getElementById('customerFilterForm');
    var listEl = document.getElementById('khataCustomerList');
    if (!form || !listEl) return;

    var baseUrl = @json(route('customers.index'));

    function render(data) {
        listEl.innerHTML = data.list;
        var pag = document.querySelector('.khata-list-pagination');
        if (pag) pag.innerHTML = data.pagination;
        var yg = document.getElementById('khataYoullGive'); if (yg) yg.textContent = data.youllGive;
        var yt = document.getElementById('khataYoullGet');  if (yt) yt.textContent = data.youllGet;
        var rt = document.getElementById('khataReliableTotal'); if (rt && data.reliableTotal !== undefined) rt.textContent = data.reliableTotal;
        var rc = document.getElementById('khataReliableCount'); if (rc && data.reliableCount !== undefined) rc.textContent = data.reliableCount;
        var ct = document.getElementById('khataChanceTotal');   if (ct && data.chanceTotal !== undefined)   ct.textContent = data.chanceTotal;
        var cc = document.getElementById('khataChanceCount');   if (cc && data.chanceCount !== undefined)   cc.textContent = data.chanceCount;
        var nt = document.getElementById('khataNotPayableTotal'); if (nt && data.notPayableTotal !== undefined) nt.textContent = data.notPayableTotal;
        var nc = document.getElementById('khataNotPayableCount'); if (nc && data.notPayableCount !== undefined) nc.textContent = data.notPayableCount;
        var ac = document.getElementById('khataActiveCollectable'); if (ac && data.activeCollectable !== undefined) ac.textContent = data.activeCollectable;
        var bd = document.getElementById('khataTabBadge');   if (bd) bd.textContent = data.total;
        if (typeof updateBulkBar === 'function') updateBulkBar();
    }

    function load(url, push) {
        listEl.style.opacity = '.5';
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                render(data);
                listEl.style.opacity = '';
                listEl.scrollTop = 0;
                if (push) history.pushState({ khata: true }, '', url);
            })
            .catch(function () {
                listEl.style.opacity = '';
                listEl.innerHTML = '<div class="text-center text-muted py-5"><i class="bi bi-exclamation-circle fs-3"></i><p class="mt-2 small">Failed to load customers.</p></div>';
            });
    }

    function applyFilters() {
        var qs = new URLSearchParams(new FormData(form)).toString();
        load(baseUrl + (qs ? '?' + qs : ''), true);
    }

    // Selects + checkboxes + date range inputs apply immediately
    form.querySelectorAll('select, input[type=checkbox], input[type=date]').forEach(function (el) {
        el.addEventListener('change', function () {
            syncAddedTodayBtn();
            applyFilters();
        });
    });

    var custTodayIso = @json(now()->toDateString());
    var custFromInp  = document.getElementById('custFromDate');
    var custToInp    = document.getElementById('custToDate');
    var addedTodayBtn = document.getElementById('custAddedTodayBtn');

    function syncAddedTodayBtn() {
        if (!addedTodayBtn || !custFromInp || !custToInp) return;
        var isToday = custFromInp.value === custTodayIso && custToInp.value === custTodayIso;
        addedTodayBtn.classList.toggle('btn-brand', isToday);
        addedTodayBtn.classList.toggle('btn-soft', !isToday);
    }

    if (addedTodayBtn) {
        addedTodayBtn.addEventListener('click', function () {
            var alreadyToday = custFromInp && custToInp && custFromInp.value === custTodayIso && custToInp.value === custTodayIso;
            if (alreadyToday) {
                custFromInp.value = '';
                custToInp.value = '';
            } else {
                if (custFromInp) custFromInp.value = custTodayIso;
                if (custToInp) custToInp.value = custTodayIso;
            }
            syncAddedTodayBtn();
            applyFilters();
        });
    }

    // Search button (form submit)
    form.addEventListener('submit', function (e) { e.preventDefault(); applyFilters(); });

    // Live search (debounced)
    var searchInput = form.querySelector('input[name=search]');
    if (searchInput) {
        var t = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(t);
            t = setTimeout(applyFilters, 400);
        });
    }

    // Clear button — reset fields and reload unfiltered
    var clearBtn = document.getElementById('khataClearBtn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function (e) {
            e.preventDefault();
            form.querySelectorAll('input[type=text], input[type=date], input[name=search]').forEach(function (i) { i.value = ''; });
            form.querySelectorAll('select').forEach(function (s) { s.value = s.options[0] ? s.options[0].value : ''; });
            form.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = false; });
            var nBtn = document.getElementById('nearestFirstBtn');
            if (nBtn) { nBtn.classList.remove('btn-brand'); nBtn.classList.add('btn-soft'); }
            syncAddedTodayBtn();
            load(baseUrl, true);
        });
    }

    // Nearest First GPS toggle
    var nearestBtn = document.getElementById('nearestFirstBtn');
    var sortSelect = document.getElementById('custSortSelect');
    var uLatInp    = document.getElementById('custUserLat');
    var uLngInp    = document.getElementById('custUserLng');
    if (nearestBtn) {
        nearestBtn.addEventListener('click', function () {
            if (sortSelect && sortSelect.value === 'nearest') {
                sortSelect.value = '';
                nearestBtn.classList.remove('btn-brand');
                nearestBtn.classList.add('btn-soft');
                applyFilters();
                return;
            }
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }
            nearestBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(function (pos) {
                nearestBtn.disabled = false;
                if (uLatInp) uLatInp.value = pos.coords.latitude.toFixed(8);
                if (uLngInp) uLngInp.value = pos.coords.longitude.toFixed(8);
                if (sortSelect) sortSelect.value = 'nearest';
                nearestBtn.classList.remove('btn-soft');
                nearestBtn.classList.add('btn-brand');
                applyFilters();
            }, function () {
                nearestBtn.disabled = false;
                alert('Unable to retrieve your GPS location for Nearest First sorting.');
            }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
        });
    }

    // Pagination + per-page links (event delegation; outer wrapper persists)
    var pagWrap = document.querySelector('.khata-list-pagination');
    if (pagWrap) {
        pagWrap.addEventListener('click', function (e) {
            var a = e.target.closest('a');
            if (!a || !a.getAttribute('href') || a.getAttribute('href') === '#') return;
            e.preventDefault();
            load(a.getAttribute('href'), true);
        });
    }

    // Back/forward is handled by the global PJAX layer (App.navigate on popstate),
    // which re-renders this page (filters live in the URL) on history changes.
})();

function saveCustomerListState(overrideCustId) {
    try {
        var key = 'fns:custState:' + (location.pathname + location.search);
        var listEl = document.getElementById('khataCustomerList');
        var panelEl = document.getElementById('khataDetailContent');
        var cid = overrideCustId || (activeItem ? activeItem.dataset.id : '');
        sessionStorage.setItem(key, JSON.stringify({
            customerId: cid ? String(cid) : '',
            listScrollTop: listEl ? listEl.scrollTop : 0,
            detailScrollTop: panelEl ? panelEl.scrollTop : 0,
            windowScrollY: window.scrollY || 0
        }));
    } catch (_) {}
}

window.__fnsSaveListState = function () { saveCustomerListState(); };

function openMobileCustomerShow(custId, baseHref) {
    saveCustomerListState(custId);
    var targetUrl = baseHref + (baseHref.indexOf('?') >= 0 ? '&' : '?')
        + 'return_to=' + encodeURIComponent(location.pathname + location.search);
    if (window.App) App.navigate(targetUrl, { push: true });
    else window.location.href = targetUrl;
}

function loadCustomerPanel(el, restoreOpts) {
    var url = el.dataset.url;
    var split = document.querySelector('.khata-split-view');
    var panel = document.getElementById('khataDetailContent');
    var placeholder = document.getElementById('khataPlaceholder');
    var detailCol = document.getElementById('khataDetailCol');

    // Switch from full-list to split view
    split.classList.remove('list-expanded');

    // Highlight selection
    if (activeItem) activeItem.classList.remove('active');
    el.classList.add('active');
    activeItem = el;
    saveCustomerListState(el.dataset.id);

    // Show loading state
    placeholder.style.display = 'none';
    panel.style.display = 'block';
    panel.innerHTML = '<div class="d-flex align-items-center justify-content-center" style="height:200px"><div class="spinner-border text-brand" role="status"></div></div>';

    // Reset flex centering on detail col
    detailCol.style.alignItems = 'stretch';
    detailCol.style.justifyContent = 'flex-start';

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.text(); })
        .then(function(html) {
            panel.innerHTML = html;
            if (restoreOpts && typeof restoreOpts.detailScrollTop === 'number' && restoreOpts.detailScrollTop > 0) {
                panel.scrollTop = restoreOpts.detailScrollTop;
            }
        })
        .catch(function() {
            panel.innerHTML = '<div class="text-center text-muted py-5"><i class="bi bi-exclamation-circle fs-3"></i><p class="mt-2 small">Failed to load customer details.</p></div>';
        });
}

function collapseToList() {
    var split = document.querySelector('.khata-split-view');
    split.classList.add('list-expanded');
    if (activeItem) { activeItem.classList.remove('active'); activeItem = null; }
    var panel = document.getElementById('khataDetailContent');
    var placeholder = document.getElementById('khataPlaceholder');
    var detailCol = document.getElementById('khataDetailCol');
    if (panel)       { panel.style.display = 'none'; panel.innerHTML = ''; }
    if (placeholder) { placeholder.style.display = ''; }
    if (detailCol)   { detailCol.style.alignItems = ''; detailCol.style.justifyContent = ''; }
}

function toggleExpandPanel(btn) {
    var split = document.querySelector('.khata-split-view');
    var expanded = split.classList.toggle('panel-expanded');
    var icon = btn.querySelector('i');
    if (expanded) {
        icon.className = 'bi bi-fullscreen-exit';
        btn.title = 'Collapse Panel';
    } else {
        icon.className = 'bi bi-arrows-fullscreen';
        btn.title = 'Expand Panel';
    }
}

function toggleExpandList() {
    collapseToList();
}

// ── Avatar hover card ────────────────────────────────────
(function () {
    var card = document.getElementById('custHoverCard');
    var hideTimer = null;

    function showCard(avatar) {
        if (!card) return;
        clearTimeout(hideTimer);
        var d = avatar.dataset;

        card.querySelector('.chc-avatar-dot').textContent = avatar.textContent.trim();
        card.querySelector('.chc-avatar-dot').style.background = d.balanceColor || '#6b7280';
        card.querySelector('.chc-name').textContent = d.name || '—';
        card.querySelector('.chc-code').textContent = d.code || '—';
        card.querySelector('.chc-v-txn-no').textContent     = d.txnNo || '—';
        card.querySelector('.chc-v-txn-date').textContent   = d.txnDate || '—';
        card.querySelector('.chc-v-txn-amount').textContent = d.txnAmount || '—';
        card.querySelector('.chc-v-txn-type').textContent   = d.txnType || '—';
        card.querySelector('.chc-v-method').textContent     = d.paymentMethod || '—';
        card.querySelector('.chc-v-phone').textContent      = d.phone || '—';

        var balVal = card.querySelector('.chc-bal-val');
        balVal.textContent = (d.balance || '—') + (d.balanceType ? ' · ' + d.balanceType : '');
        balVal.style.color = d.balanceColor || '#6b7280';

        card.style.display = 'block';
        positionCard(avatar);
    }

    function positionCard(avatar) {
        var rect = avatar.getBoundingClientRect();
        var top  = rect.top + window.scrollY;
        var left = rect.right + 8;

        card.style.left = '-9999px';
        card.style.top  = '-9999px';
        card.style.display = 'block';

        var cw = card.offsetWidth  || 230;
        var ch = card.offsetHeight || 220;

        if (left + cw > window.innerWidth - 8) {
            left = rect.left - cw - 8;
        }
        var viewTop = rect.top;
        if (viewTop + ch > window.innerHeight - 8) {
            top = rect.bottom + window.scrollY - ch;
        }
        card.style.left = Math.max(4, left) + 'px';
        card.style.top  = Math.max(4, top)  + 'px';
    }

    document.addEventListener('mouseover', function (e) {
        var av = e.target.closest('.cust-avatar');
        if (av) { showCard(av); return; }
        if (!card || card.style.display === 'none') return;
        if (!e.target.closest('#custHoverCard') && !e.target.closest('.cust-avatar')) {
            hideTimer = setTimeout(function () { card.style.display = 'none'; }, 120);
        }
    });
    document.addEventListener('mouseout', function (e) {
        var av = e.target.closest('.cust-avatar');
        if (av) {
            hideTimer = setTimeout(function () {
                if (card) card.style.display = 'none';
            }, 120);
        }
    });
})();

// Restore selected customer + scroll position (from customer_id param or saved session state)
function restoreCustomerListState() {
    var params = new URLSearchParams(window.location.search);
    var urlCid = params.get('customer_id');
    var saved = null;
    try {
        var raw = sessionStorage.getItem('fns:custState:' + (location.pathname + location.search));
        if (raw) saved = JSON.parse(raw);
    } catch (_) {}

    var cid = urlCid || (saved && saved.customerId) || '';
    var listEl = document.getElementById('khataCustomerList');
    if (saved && listEl && typeof saved.listScrollTop === 'number' && saved.listScrollTop > 0) {
        listEl.scrollTop = saved.listScrollTop;
    }

    var hadSaved = Boolean(saved && (saved.customerId || saved.listScrollTop > 0 || saved.windowScrollY > 0));

    if (cid) {
        var desktopEl = document.querySelector('.khata-customer-item.d-none.d-lg-flex[data-id="' + cid + '"]');
        var mobileEl  = document.querySelector('.khata-customer-item.d-lg-none[data-id="' + cid + '"]');
        if (window.innerWidth >= 992 && desktopEl) {
            loadCustomerPanel(desktopEl, { detailScrollTop: saved ? saved.detailScrollTop : 0 });
            if (!(saved && saved.listScrollTop > 0)) {
                desktopEl.scrollIntoView({ block: 'nearest' });
            }
        } else if (window.innerWidth < 992 && mobileEl) {
            mobileEl.classList.add('active');
            if (saved && typeof saved.windowScrollY === 'number' && saved.windowScrollY > 0) {
                window.scrollTo(0, saved.windowScrollY);
            } else {
                mobileEl.scrollIntoView({ block: 'center' });
            }
            return true;
        }
    }

    if (saved && typeof saved.windowScrollY === 'number' && saved.windowScrollY > 0) {
        window.scrollTo(0, saved.windowScrollY);
        return true;
    }
    return hadSaved;
}
window.__fnsRestoreListState = restoreCustomerListState;
restoreCustomerListState();

// ── Bulk selection ───────────────────────────────────────
function custSelectChanged(chk) {
    var item = chk.closest('.khata-customer-item');
    if (item) item.classList.toggle('is-selected', chk.checked);
    updateBulkBar();
}

function updateBulkBar() {
    var checked = document.querySelectorAll('.cust-select-chk:checked');
    var bar = document.getElementById('khataBulkBar');
    var countEl = document.getElementById('bulkCount');
    if (countEl) countEl.textContent = checked.length;
    if (bar) bar.classList.toggle('d-none', checked.length === 0);
}

(function () {
    var bulkHideBtn  = document.getElementById('bulkHideBtn');
    var bulkClearBtn = document.getElementById('bulkClearBtn');

    bulkClearBtn && bulkClearBtn.addEventListener('click', function () {
        document.querySelectorAll('.cust-select-chk:checked').forEach(function (c) {
            c.checked = false;
            var item = c.closest('.khata-customer-item');
            if (item) item.classList.remove('is-selected');
        });
        updateBulkBar();
    });

    bulkHideBtn && bulkHideBtn.addEventListener('click', function () {
        var checked = Array.from(document.querySelectorAll('.cust-select-chk:checked'));
        if (!checked.length) return;
        if (!confirm('Hide ' + checked.length + ' customer(s) from the list?')) return;

        var form = document.createElement('form');
        form.method = 'POST';
        form.action = @json(route('customers.bulk-hide'));

        var csrf = document.createElement('input');
        csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = @json(csrf_token());
        form.appendChild(csrf);

        var method = document.createElement('input');
        method.type = 'hidden'; method.name = '_method'; method.value = 'PATCH';
        form.appendChild(method);

        checked.forEach(function (c) {
            var inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = 'ids[]'; inp.value = c.value;
            form.appendChild(inp);
        });

        document.body.appendChild(form);
        if (window.App && window.App.submit) {
            App.submit(form);
        } else {
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });
})();
</script>
@endpush
