@extends('layouts.app')
@section('title', 'Customer Report')

@push('styles')
<style>
.filter-pill { cursor:pointer; transition: all .15s; user-select:none; }
.filter-pill.active { background: var(--brand) !important; color:#fff !important; border-color: var(--brand) !important; }
.filter-section { background:#f8fafb; border-radius:10px; padding:14px 16px; }
.period-btn { min-width:68px; }
.area-pill { font-size:.75rem; padding:.25rem .6rem; border-radius:20px; }
.custom-range { display:none; }
.custom-range.show { display:flex; }
</style>
@endpush

@section('content')

{{-- ── Page header ── --}}
<x-page-header title="Customer Report" subtitle="Collectability flags, unpaid tracking &amp; profit analysis" icon="bi-people">
    <div class="dropdown">
        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-share me-1"></i> Share
        </button>
        <ul class="dropdown-menu dropdown-menu-end" data-no-pjax>
            <li>
                <button type="button" class="dropdown-item" id="reportShareNativeBtn">
                    <i class="bi bi-send me-2 text-primary"></i> Share Summary / App
                </button>
            </li>
            <li>
                <a class="dropdown-item" id="reportShareWaBtn" href="#" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp me-2 text-success"></i> Share via WhatsApp
                </a>
            </li>
            <li>
                <button type="button" class="dropdown-item" id="reportCopyLinkBtn">
                    <i class="bi bi-link-45deg me-2 text-secondary"></i> Copy Filtered Link
                </button>
            </li>
        </ul>
    </div>
    <div class="dropdown">
        <button class="btn btn-outline-success btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i> Export
        </button>
        <ul class="dropdown-menu dropdown-menu-end" data-no-pjax>
            <li>
                <a class="dropdown-item" href="{{ route('customers.report.export', request()->query()) }}">
                    <i class="bi bi-filetype-csv me-2 text-success"></i> CSV
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('customers.report.export.excel', request()->query()) }}">
                    <i class="bi bi-file-earmark-spreadsheet me-2 text-success"></i> Excel (.xlsx)
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="{{ route('customers.report.export.pdf', request()->query()) }}">
                    <i class="bi bi-file-earmark-pdf me-2 text-danger"></i> PDF
                </a>
            </li>
        </ul>
    </div>
    @php $custReportBack = safe_return_url(route('customers.index')); @endphp
    <a href="{{ $custReportBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('customers.index') }}">
        <i class="bi bi-arrow-left me-1"></i> Back to Customers
    </a>
</x-page-header>

@if(($unpaidPreview['updated_count'] ?? 0) > 0)
    <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3 mb-3 border-warning-subtle">
        <div class="small">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <strong>{{ $unpaidPreview['updated_count'] }}</strong> customer(s) unpaid for 6+ months need sync
            (6m+ Total: <strong>{{ money($unpaidPreview['total_amount'] ?? 0) }}</strong>).
            @if(($unpaidPreview['names_appended'] ?? 0) > 0)
                <strong>{{ $unpaidPreview['names_appended'] }}</strong> will get <code>"nill"</code> added &amp; marked Missing / Won't Pay.
            @endif
        </div>
        <button type="button" class="btn btn-warning btn-sm fw-semibold" id="openSyncUnpaidNillBtn">
            <i class="bi bi-check2-circle me-1"></i> Mark 6m+ Unpaid as Nill
        </button>
    </div>
@endif

{{-- ── Filter bar ── --}}
<form method="GET" id="filterForm">
    <div class="filter-section mb-3">

        {{-- Row 1: Date period buttons + custom range --}}
        <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
            <span class="fw-semibold small text-muted me-1"><i class="bi bi-calendar3"></i> Period</span>

            @php $activePeriod = request('period', ''); @endphp
            @foreach(['today' => 'Today', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year', 'custom' => 'Custom'] as $val => $label)
                <button type="button"
                    class="btn btn-sm btn-outline-primary period-btn filter-pill {{ $activePeriod === $val ? 'active' : '' }}"
                    data-period="{{ $val }}">
                    {{ $label }}
                </button>
            @endforeach

            <input type="hidden" name="period" id="periodInput" value="{{ $activePeriod }}">

            {{-- Custom date range row --}}
            <div class="custom-range align-items-center gap-2 {{ $activePeriod === 'custom' ? 'show' : '' }}" id="customRange">
                <input type="date" name="from" value="{{ request('from') }}"
                       class="form-control form-control-sm" style="max-width:160px">
                <span class="text-muted small">to</span>
                <input type="date" name="to" value="{{ request('to') }}"
                       class="form-control form-control-sm" style="max-width:160px">
            </div>

            @if($activePeriod)
                <a href="{{ route('customers.report') }}" class="btn btn-sm btn-light ms-1" title="Clear period">
                    <i class="bi bi-x-circle"></i>
                </a>
            @endif
        </div>

        {{-- Row 2: Search inputs --}}
        <div class="row g-2 mb-3">
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="name" value="{{ request('name') }}"
                           class="form-control" placeholder="Customer name…">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                    <input type="text" name="mobile" value="{{ request('mobile') }}"
                           class="form-control" placeholder="Mobile number…">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-person-check"></i></span>
                    <input type="text" name="referred_by" value="{{ request('referred_by') }}"
                           class="form-control" placeholder="Referred by…">
                    @if($referrers->isNotEmpty())
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button"
                                data-bs-toggle="dropdown"></button>
                        <ul class="dropdown-menu dropdown-menu-end" style="max-height:200px;overflow-y:auto">
                            @foreach($referrers as $ref)
                                <li>
                                    <a class="dropdown-item small" href="#"
                                       onclick="document.querySelector('[name=referred_by]').value='{{ $ref }}';document.getElementById('filterForm').requestSubmit();return false;">
                                        {{ $ref }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                @php $custRepSort = request('sort', 'recent'); @endphp
                <select name="sort" class="form-select form-select-sm" onchange="this.form.requestSubmit()" title="Order By">
                    <option value="recent"       @selected($custRepSort === 'recent')>Recent First</option>
                    <option value="oldest"       @selected($custRepSort === 'oldest')>Oldest First</option>
                    <option value="name_asc"     @selected($custRepSort === 'name_asc')>Name A → Z</option>
                    <option value="name_desc"    @selected($custRepSort === 'name_desc')>Name Z → A</option>
                    <option value="balance_desc" @selected($custRepSort === 'balance_desc')>Outstanding High → Low</option>
                    <option value="balance_asc"  @selected($custRepSort === 'balance_asc')>Outstanding Low → High</option>
                    <option value="profit_desc"  @selected($custRepSort === 'profit_desc')>Profit High → Low</option>
                    <option value="profit_asc"   @selected($custRepSort === 'profit_asc')>Profit Low → High</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-brand btn-sm px-3"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('customers.report') }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>

        {{-- Row 3: Toggle filters (Trust Flag + Unpaid Duration) --}}
        <div class="d-flex align-items-center flex-wrap gap-2 mb-2 pb-2 border-bottom border-light-subtle">
            @php
                $trustFilter  = request('trust_flag', '');
                $unpaidFilter = request('unpaid_filter', '');
            @endphp
            <span class="small fw-semibold text-muted"><i class="bi bi-shield-check"></i> Trust Flag:</span>
            <a href="{{ request()->fullUrlWithQuery(['trust_flag' => $trustFilter === 'reliable' ? '' : 'reliable', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $trustFilter === 'reliable' ? 'active btn-success' : 'btn-outline-success' }}">
                <i class="bi bi-check-circle-fill"></i> Will Pay
            </a>
            <a href="{{ request()->fullUrlWithQuery(['trust_flag' => $trustFilter === 'partial_chance' ? '' : 'partial_chance', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $trustFilter === 'partial_chance' ? 'active btn-warning' : 'btn-outline-warning' }}">
                <i class="bi bi-hourglass-split"></i> Chance to Pay
            </a>
            <a href="{{ request()->fullUrlWithQuery(['trust_flag' => $trustFilter === 'not_payable' ? '' : 'not_payable', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $trustFilter === 'not_payable' ? 'active btn-danger' : 'btn-outline-danger' }}">
                <i class="bi bi-slash-circle-fill"></i> Won't Pay / Nill
            </a>

            <span class="text-muted small ms-1 me-1">|</span>
            <select name="unpaid_filter" class="form-select form-select-sm" style="width:auto;min-width:155px" onchange="this.form.requestSubmit()">
                <option value="">All Unpaid Durations</option>
                <option value="recent_30" @selected($unpaidFilter === 'recent_30')>Active (Paid &lt;30d)</option>
                <option value="30_plus"   @selected($unpaidFilter === '30_plus')>Unpaid 30+ Days</option>
                <option value="60_plus"   @selected($unpaidFilter === '60_plus')>Unpaid 60+ Days</option>
                <option value="90_plus"   @selected($unpaidFilter === '90_plus')>Unpaid 90+ Days</option>
                <option value="6_months"  @selected($unpaidFilter === '6_months')>Unpaid 6+ Months</option>
            </select>
            <div class="d-flex align-items-center gap-1">
                <span class="small text-muted">No pay since:</span>
                <input type="date" name="unpaid_since" value="{{ request('unpaid_since') }}"
                       max="{{ now()->toDateString() }}" class="form-control form-control-sm" style="width:auto"
                       onchange="this.form.requestSubmit()">
            </div>
            <input type="hidden" name="trust_flag" value="{{ $trustFilter }}">
        </div>

        {{-- Row 4: Toggle filters (Profit/Loss/Nill) + Area pills --}}
        <div class="d-flex align-items-center flex-wrap gap-2">

            {{-- Profit / Loss filter --}}
            @php
                $profitFilter    = request('profit_filter', '');
                $incentiveFilter = request('incentive_filter', '');
            @endphp
            <a href="{{ request()->fullUrlWithQuery(['profit_filter' => $profitFilter === 'profitable' ? '' : 'profitable', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $profitFilter === 'profitable' ? 'active' : 'btn-outline-success' }}">
                <i class="bi bi-graph-up-arrow"></i> Profitable
            </a>
            <a href="{{ request()->fullUrlWithQuery(['profit_filter' => $profitFilter === 'loss' ? '' : 'loss', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $profitFilter === 'loss' ? 'active' : 'btn-outline-danger' }}">
                <i class="bi bi-graph-down-arrow"></i> Loss
            </a>

            <span class="text-muted small">|</span>

            {{-- Discount / Referral filter --}}
            <a href="{{ request()->fullUrlWithQuery(['incentive_filter' => $incentiveFilter === 'discount' ? '' : 'discount', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $incentiveFilter === 'discount' ? 'active btn-warning' : 'btn-outline-warning' }}">
                <i class="bi bi-percent"></i> With Discount
            </a>
            <a href="{{ request()->fullUrlWithQuery(['incentive_filter' => $incentiveFilter === 'referral' ? '' : 'referral', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $incentiveFilter === 'referral' ? 'active btn-info' : 'btn-outline-info' }}">
                <i class="bi bi-people-fill"></i> Referral Bonus
            </a>

            <span class="text-muted small">|</span>

            {{-- Nill toggle --}}
            <a href="{{ request()->fullUrlWithQuery(['nill' => request()->boolean('nill') ? '' : '1', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ request()->boolean('nill') ? 'active' : 'btn-outline-warning' }}">
                <i class="bi bi-exclamation-triangle-fill"></i> Nill Only
            </a>

            <span class="text-muted small ms-1 me-1">|</span>
            <span class="small text-muted"><i class="bi bi-map"></i></span>

            @php
                $selectedAreaIds = array_values(array_unique(array_filter(array_map(
                    'intval',
                    array_merge(
                        (array) request('area_ids', []),
                        request()->filled('area_id') ? explode(',', (string) request('area_id')) : []
                    )
                ))));
            @endphp
            @foreach($selectedAreaIds as $aid)
                <input type="hidden" name="area_ids[]" value="{{ $aid }}">
            @endforeach

            @if(! empty($selectedAreaIds))
                <a href="{{ request()->fullUrlWithQuery(['area_ids' => null, 'area_id' => null, 'page' => null]) }}"
                   class="btn area-pill filter-pill btn-outline-danger" title="Clear selected areas">
                    <i class="bi bi-x-circle me-1"></i>Clear Areas ({{ count($selectedAreaIds) }})
                </a>
            @endif

            {{-- Area code pills (multi-select toggle) --}}
            @foreach($areas as $area)
                @php
                    $areaActive  = in_array((int) $area->id, $selectedAreaIds, true);
                    $nextAreaIds = $areaActive
                        ? array_values(array_diff($selectedAreaIds, [(int) $area->id]))
                        : array_values(array_merge($selectedAreaIds, [(int) $area->id]));
                @endphp
                <a href="{{ request()->fullUrlWithQuery(['area_ids' => $nextAreaIds ?: null, 'area_id' => null, 'page' => null]) }}"
                   class="btn area-pill filter-pill {{ $areaActive ? 'active btn-secondary' : 'btn-outline-secondary' }}">
                    @if($areaActive)<i class="bi bi-check2 me-1"></i>@endif{{ $area->code }}
                    @if($area->name)
                        <span class="d-none d-md-inline {{ $areaActive ? 'opacity-75' : 'text-muted' }}" style="font-size:.7rem"> — {{ $area->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
</form>

{{-- ── Summary stats ── --}}
<div class="summary-grid mb-3">
    <x-summary-tile :value="$customers->total()" label="Matching Customers" tone="blue" icon="bi-people" />
    <x-summary-tile :value="money($headerBreakdown['active_collectable_amount'] ?? 0)" hint="Will Pay + Chance (Realistic Recovery)" label="Active Collectable" tone="brand" icon="bi-cash-coin" />
    <x-summary-tile :value="money($headerBreakdown['reliable_amount'] ?? 0)" :hint="($headerBreakdown['reliable_count'] ?? 0).' trusted customers'" label="Will Pay (Trusted)" tone="success" icon="bi-shield-check" :href="request()->fullUrlWithQuery(['trust_flag' => 'reliable', 'page' => null])" />
    <x-summary-tile :value="money($headerBreakdown['chance_amount'] ?? 0)" :hint="($headerBreakdown['chance_count'] ?? 0).' delayed / irregular'" label="Chance to Pay" tone="warning" icon="bi-hourglass-split" :href="request()->fullUrlWithQuery(['trust_flag' => 'partial_chance', 'page' => null])" />
    <x-summary-tile :value="money($headerBreakdown['not_payable_amount'] ?? 0)" :hint="($headerBreakdown['not_payable_count'] ?? 0).' missing / 6m+ nill'" label="Won't Pay / Nill" tone="danger" icon="bi-slash-circle" :href="request()->fullUrlWithQuery(['trust_flag' => 'not_payable', 'page' => null])" />
    <x-summary-tile :value="money($headerBreakdown['youll_get'] ?? 0)" :hint="($headerBreakdown['filtered_count'] ?? 0).' filtered customers'" label="Filtered Total Balance" tone="blue" icon="bi-wallet2" />
    <x-summary-tile :value="$stats['profitable']" label="Profitable (All Time)" tone="success" icon="bi-graph-up-arrow" />
    <x-summary-tile :value="$stats['loss']"       label="Loss (All Time)"       tone="danger"  icon="bi-graph-down-arrow" />
</div>

{{-- ── Customer list ── --}}
@if(($appSetting->mobile_layout ?? 'app') === 'app')
    {{-- Mobile card layout --}}
    <div class="d-lg-none khata-list-wrap">
        @forelse($customers as $customer)
            @php
                $bal = (float) $customer->current_balance;
                $avatarBg = $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280');
                $r = $ratings[$customer->id] ?? null;
                $col = ($collectability ?? [])[$customer->id] ?? null;
                $colMeta = $col['meta'] ?? null;
            @endphp
            <a href="{{ route('customers.show', $customer) }}"
               class="khata-item text-decoration-none">
                <span class="avatar avatar-sm" style="flex-shrink:0;background:{{ $avatarBg }}">
                    {{ strtoupper(substr(party_name($customer), 0, 1)) }}
                </span>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                        @if($customer->area)
                            <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $customer->area->code }}</span>
                        @endif
                        @if($customer->has_missing_amount)
                            <span class="badge bg-warning text-dark" style="font-size:.62rem"><i class="bi bi-exclamation-triangle-fill"></i> Nill</span>
                        @endif
                        @if($colMeta)
                            <span role="button" tabindex="0"
                                  class="{{ $colMeta['soft_class'] }}"
                                  style="font-size:.6rem;padding:.1rem .38rem;cursor:pointer"
                                  data-change-flag
                                  data-cust-id="{{ $customer->id }}"
                                  data-cust-name="{{ party_name($customer) }}"
                                  data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                                  title="{{ !empty($col['profit_covers_outstanding']) ? 'Net profit exceeds remaining balance · ' : '' }}Click to update Trust Flag">{{ $colMeta['short'] }}@if(!empty($col['profit_covers_outstanding'])) · Profit > Due @endif</span>
                        @endif
                        <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($customer) }}</span>
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2 flex-wrap" style="font-size:.72rem">
                        <span>{{ $customer->phone }}</span>
                        @if(($col['days_unpaid'] ?? null) !== null)
                            <span class="{{ $col['days_unpaid'] >= 90 ? 'text-danger fw-semibold' : '' }}">Unpaid {{ $col['days_unpaid'] }}d</span>
                        @endif
                        @if($r && ($r['rated'] ?? false))
                            <x-rating-stars :rating="$r" :show-popover="false" :show-percent="true" bare />
                        @endif
                    </div>
                    @if($customer->referred_by)
                        <div class="small text-muted" style="font-size:.72rem"><i class="bi bi-person-check text-success"></i> {{ $customer->referred_by }}</div>
                    @endif
                    @if((float)($customer->total_discount ?? 0) > 0 || (float)($customer->total_referral_bonus ?? 0) > 0 || (float)($customer->referral_earned ?? 0) > 0)
                        <div class="d-flex flex-wrap gap-1 mt-1" style="font-size:.66rem">
                            @if((float)($customer->total_discount ?? 0) > 0)
                                <span class="badge-soft badge-soft--warning">Disc: {{ money($customer->total_discount) }}</span>
                            @endif
                            @if((float)($customer->total_referral_bonus ?? 0) > 0)
                                <span class="badge-soft badge-soft--blue">Ref Paid: {{ money($customer->total_referral_bonus) }}</span>
                            @endif
                            @if((float)($customer->referral_earned ?? 0) > 0)
                                <span class="badge-soft badge-soft--success">Ref Earned: {{ money($customer->referral_earned) }}</span>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="text-end flex-shrink-0">
                    @if($bal > 0.009)
                        <div class="fw-semibold text-danger tabular-nums" style="font-size:.82rem">{{ money($bal) }}</div>
                        <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:#dc2626">Outstanding</div>
                    @elseif($bal < -0.009)
                        <div class="fw-semibold text-warning-emphasis tabular-nums" style="font-size:.82rem">{{ money(abs($bal)) }}</div>
                        <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:#d97706">You'll Give</div>
                    @else
                        <div class="fw-semibold text-muted" style="font-size:.8rem">Settled</div>
                    @endif
                    <div class="small text-muted" style="font-size:.68rem">{{ $customer->created_at->format('d M Y') }}</div>
                </div>
            </a>
        @empty
            <div class="text-center py-5">
                <i class="bi bi-people text-muted" style="font-size:2.5rem;opacity:.3"></i>
                <p class="text-muted mt-2 mb-0 small">No customers match the selected filters.</p>
            </div>
        @endforelse
    </div>

    {{-- Desktop table --}}
    <div class="d-none d-lg-block card">
        <div class="table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0" data-sortable>
                <thead class="table-light">
                    <tr>
                        <th data-col="0">Customer <span class="sort-icon text-muted small"></span></th>
                        <th data-col="1">Area <span class="sort-icon text-muted small"></span></th>
                        <th data-col="2">Trust Flag / Unpaid</th>
                        <th data-col="3">Phone</th>
                        <th data-col="4" class="text-end">Lent <span class="sort-icon text-muted small"></span></th>
                        <th data-col="5" class="text-end">Collected <span class="sort-icon text-muted small"></span></th>
                        <th data-col="6" class="text-end">Disc / Ref <span class="sort-icon text-muted small"></span></th>
                        <th data-col="7" class="text-end">Net Profit <span class="sort-icon text-muted small"></span></th>
                        <th data-col="8">Rating <span class="sort-icon text-muted small"></span></th>
                        <th data-col="9" class="text-end">Outstanding <span class="sort-icon text-muted small"></span></th>
                        <th data-col="10" class="text-center">Loans (C/A) <span class="sort-icon text-muted small"></span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        @php
                            $bal    = (float) $customer->current_balance;
                            $profit = (float) $customer->loan_profit;
                            $avatarBg = $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280');
                            $r = $ratings[$customer->id] ?? null;
                            $col = ($collectability ?? [])[$customer->id] ?? null;
                            $colMeta = $col['meta'] ?? null;
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-sm" style="background:{{ $avatarBg }};flex-shrink:0">
                                        {{ strtoupper(substr(party_name($customer), 0, 1)) }}
                                    </span>
                                    <div>
                                        <a href="{{ route('customers.show', $customer) }}" class="fw-semibold text-dark" style="font-size:.875rem">{{ party_name($customer) }}</a>
                                        <div class="small text-muted" style="font-size:.72em">{{ $customer->customer_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-sort-val="{{ $customer->area->code ?? '' }}">
                                @if($customer->area)
                                    <span class="area-badge" style="font-size:.65rem;padding:.15rem .4rem">{{ $customer->area->code }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($colMeta)
                                    <button type="button"
                                            class="{{ $colMeta['soft_class'] }} border-0"
                                            style="font-size:.68rem;cursor:pointer"
                                            data-change-flag
                                            data-cust-id="{{ $customer->id }}"
                                            data-cust-name="{{ party_name($customer) }}"
                                            data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                                            title="{{ !empty($col['profit_covers_outstanding']) ? 'Net profit exceeds remaining balance · ' : '' }}Click to update Trust Flag ({{ $col['is_manual'] ? 'Manual' : 'Auto' }})">
                                        {{ $colMeta['label'] }}
                                    </button>
                                    @if(!empty($col['profit_covers_outstanding']))
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-1" style="font-size:.6rem" title="Net profit is greater than remaining outstanding balance">Profit &gt; Due</span>
                                    @endif
                                @endif
                                @if(!empty($col['last_payment_date']))
                                    <div class="small text-muted mt-1" style="font-size:.7rem">
                                        Paid {{ \Carbon\Carbon::parse($col['last_payment_date'])->format('d M Y') }}
                                        @if(($col['days_unpaid'] ?? null) !== null)
                                            · <span class="{{ $col['days_unpaid'] >= 90 ? 'text-danger fw-semibold' : '' }}">{{ $col['days_unpaid'] }}d ago</span>
                                        @endif
                                    </div>
                                @elseif(($col['days_unpaid'] ?? null) !== null)
                                    <div class="small text-danger mt-1" style="font-size:.7rem">No payments · {{ $col['days_unpaid'] }}d</div>
                                @endif
                            </td>
                            <td class="small">{{ $customer->phone }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)$customer->total_lent }}">{{ money((float)$customer->total_lent) }}</td>
                            <td class="text-end small text-credit" data-sort-val="{{ (float)$customer->total_collected }}">{{ money((float)$customer->total_collected) }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)($customer->total_discount ?? 0) + (float)($customer->total_referral_bonus ?? 0) }}">
                                @if((float)($customer->total_discount ?? 0) > 0)
                                    <div class="text-warning-emphasis fw-semibold">D: {{ money($customer->total_discount) }}</div>
                                @endif
                                @if((float)($customer->total_referral_bonus ?? 0) > 0)
                                    <div class="text-info-emphasis fw-semibold">R: {{ money($customer->total_referral_bonus) }}</div>
                                @endif
                                @if((float)($customer->referral_earned ?? 0) > 0)
                                    <div class="text-success small">+{{ money($customer->referral_earned) }} ref</div>
                                @endif
                                @if((float)($customer->total_discount ?? 0) <= 0 && (float)($customer->total_referral_bonus ?? 0) <= 0 && (float)($customer->referral_earned ?? 0) <= 0)
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold {{ $profit >= 0 ? 'text-credit' : 'text-debit' }}" data-sort-val="{{ $profit }}">
                                @if($profit > 0.009)
                                    <span class="badge-soft badge-soft--success">+{{ money($profit) }}</span>
                                @elseif($profit < -0.009)
                                    <span class="badge-soft badge-soft--danger">−{{ money(abs($profit)) }}</span>
                                @else
                                    <span class="text-muted small">Break-even</span>
                                @endif
                            </td>
                            <td data-sort-val="{{ $r['percent'] ?? -1 }}">
                                @if($r && ($r['rated'] ?? false))
                                    <x-rating-stars :rating="$r" :show-percent="true" />
                                @else
                                    <span class="text-muted small">Unrated</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold {{ ($r['outstanding'] ?? 0) > 0 ? 'text-debit' : 'text-muted' }}" data-sort-val="{{ $r['outstanding'] ?? 0 }}">
                                {{ ($r['outstanding'] ?? 0) > 0 ? money($r['outstanding']) : '—' }}
                            </td>
                            <td class="text-center" data-sort-val="{{ ($r['completed_loans'] ?? 0) }}">
                                <span class="text-success fw-semibold">{{ $r['completed_loans'] ?? 0 }}</span> /
                                <span class="text-primary fw-semibold">{{ $r['active_loans'] ?? 0 }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-5">No customers match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    {{-- Always table --}}
    <div class="card">
        <div class="table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0" data-sortable>
                <thead class="table-light">
                    <tr>
                        <th data-col="0">Customer <span class="sort-icon text-muted small"></span></th>
                        <th data-col="1">Area <span class="sort-icon text-muted small"></span></th>
                        <th data-col="2">Trust Flag / Unpaid</th>
                        <th data-col="3">Phone</th>
                        <th data-col="4" class="text-end">Lent <span class="sort-icon text-muted small"></span></th>
                        <th data-col="5" class="text-end">Collected <span class="sort-icon text-muted small"></span></th>
                        <th data-col="6" class="text-end">Disc / Ref <span class="sort-icon text-muted small"></span></th>
                        <th data-col="7" class="text-end">Net Profit <span class="sort-icon text-muted small"></span></th>
                        <th data-col="8">Rating <span class="sort-icon text-muted small"></span></th>
                        <th data-col="9" class="text-end">Outstanding <span class="sort-icon text-muted small"></span></th>
                        <th data-col="10" class="text-center">Loans (C/A) <span class="sort-icon text-muted small"></span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        @php
                            $bal    = (float) $customer->current_balance;
                            $profit = (float) $customer->loan_profit;
                            $avatarBg = $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280');
                            $r = $ratings[$customer->id] ?? null;
                            $col = ($collectability ?? [])[$customer->id] ?? null;
                            $colMeta = $col['meta'] ?? null;
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="avatar avatar-sm" style="background:{{ $avatarBg }};flex-shrink:0">
                                        {{ strtoupper(substr(party_name($customer), 0, 1)) }}
                                    </span>
                                    <div>
                                        <a href="{{ route('customers.show', $customer) }}" class="fw-semibold text-dark" style="font-size:.875rem">{{ party_name($customer) }}</a>
                                        <div class="small text-muted" style="font-size:.72em">{{ $customer->customer_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td data-sort-val="{{ $customer->area->code ?? '' }}">
                                @if($customer->area)
                                    <span class="area-badge" style="font-size:.65rem;padding:.15rem .4rem">{{ $customer->area->code }}</span>
                                @else <span class="text-muted">—</span> @endif
                            </td>
                            <td>
                                @if($colMeta)
                                    <button type="button"
                                            class="{{ $colMeta['soft_class'] }} border-0"
                                            style="font-size:.68rem;cursor:pointer"
                                            data-change-flag
                                            data-cust-id="{{ $customer->id }}"
                                            data-cust-name="{{ party_name($customer) }}"
                                            data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                                            title="{{ !empty($col['profit_covers_outstanding']) ? 'Net profit exceeds remaining balance · ' : '' }}Click to update Trust Flag">
                                        {{ $colMeta['label'] }}
                                    </button>
                                    @if(!empty($col['profit_covers_outstanding']))
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle ms-1" style="font-size:.6rem" title="Net profit is greater than remaining outstanding balance">Profit &gt; Due</span>
                                    @endif
                                @endif
                                @if(!empty($col['last_payment_date']))
                                    <div class="small text-muted mt-1" style="font-size:.7rem">
                                        Paid {{ \Carbon\Carbon::parse($col['last_payment_date'])->format('d M Y') }}
                                        @if(($col['days_unpaid'] ?? null) !== null)
                                            · <span class="{{ $col['days_unpaid'] >= 90 ? 'text-danger fw-semibold' : '' }}">{{ $col['days_unpaid'] }}d ago</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="small">{{ $customer->phone }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)$customer->total_lent }}">{{ money((float)$customer->total_lent) }}</td>
                            <td class="text-end small text-credit" data-sort-val="{{ (float)$customer->total_collected }}">{{ money((float)$customer->total_collected) }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)($customer->total_discount ?? 0) + (float)($customer->total_referral_bonus ?? 0) }}">
                                @if((float)($customer->total_discount ?? 0) > 0)
                                    <div class="text-warning-emphasis fw-semibold">D: {{ money($customer->total_discount) }}</div>
                                @endif
                                @if((float)($customer->total_referral_bonus ?? 0) > 0)
                                    <div class="text-info-emphasis fw-semibold">R: {{ money($customer->total_referral_bonus) }}</div>
                                @endif
                                @if((float)($customer->referral_earned ?? 0) > 0)
                                    <div class="text-success small">+{{ money($customer->referral_earned) }} ref</div>
                                @endif
                                @if((float)($customer->total_discount ?? 0) <= 0 && (float)($customer->total_referral_bonus ?? 0) <= 0 && (float)($customer->referral_earned ?? 0) <= 0)
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold {{ $profit >= 0 ? 'text-credit' : 'text-debit' }}" data-sort-val="{{ $profit }}">
                                @if($profit > 0.009)
                                    <span class="badge-soft badge-soft--success">+{{ money($profit) }}</span>
                                @elseif($profit < -0.009)
                                    <span class="badge-soft badge-soft--danger">−{{ money(abs($profit)) }}</span>
                                @else
                                    <span class="text-muted small">Break-even</span>
                                @endif
                            </td>
                            <td data-sort-val="{{ $r['percent'] ?? -1 }}">
                                @if($r && ($r['rated'] ?? false))
                                    <x-rating-stars :rating="$r" :show-percent="true" />
                                @else
                                    <span class="text-muted small">Unrated</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold {{ ($r['outstanding'] ?? 0) > 0 ? 'text-debit' : 'text-muted' }}" data-sort-val="{{ $r['outstanding'] ?? 0 }}">
                                {{ ($r['outstanding'] ?? 0) > 0 ? money($r['outstanding']) : '—' }}
                            </td>
                            <td class="text-center" data-sort-val="{{ ($r['completed_loans'] ?? 0) }}">
                                <span class="text-success fw-semibold">{{ $r['completed_loans'] ?? 0 }}</span> /
                                <span class="text-primary fw-semibold">{{ $r['active_loans'] ?? 0 }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-5">No customers match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<x-pagination :paginator="$customers" label="customers" />

{{-- ── Sync 6m+ Unpaid as Nill Confirmation Modal ── --}}
<div class="modal fade" id="syncUnpaidNillModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                    Mark 6+ Months Unpaid Customers as Nill / Won't Pay
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    Customers below have an outstanding balance and no payment recorded in the last 6+ months.
                    If <code>"nill"</code> is not already in their name, it will be appended, and they will be marked as
                    <strong>Won't Pay / Missing (Nill)</strong>.
                </p>
                <div id="syncNillPreviewBody" class="table-responsive" style="max-height:300px;overflow:auto">
                    <div class="text-center py-4 text-muted small">Loading preview…</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" action="{{ route('customers.sync-nill') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold" id="confirmSyncNillBtn">
                        <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Update Customers
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const periodInput  = document.getElementById('periodInput');
    const customRange  = document.getElementById('customRange');
    const form         = document.getElementById('filterForm');

    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const val = this.dataset.period;
            if (periodInput.value === val) {
                periodInput.value = '';
                document.querySelectorAll('.period-btn').forEach(b => b.classList.remove('active'));
                customRange.classList.remove('show');
            } else {
                periodInput.value = val;
                document.querySelectorAll('.period-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                customRange.classList.toggle('show', val === 'custom');
            }
            if (val !== 'custom') form.requestSubmit();
        });
    });

    // Share report controls
    const shareTitle = 'MFNS Customer Collectability Report';
    const shareText  = @json(
        'MFNS Customer Report'
        . ' · Customers: ' . ($headerBreakdown['filtered_count'] ?? $customers->total())
        . ' · Active Collectable: ' . money($headerBreakdown['active_collectable_amount'] ?? 0)
        . ' (Will Pay: ' . money($headerBreakdown['reliable_amount'] ?? 0)
        . ', Chance: ' . money($headerBreakdown['chance_amount'] ?? 0) . ')'
        . " · Won't Pay/Nill: " . money($headerBreakdown['not_payable_amount'] ?? 0)
    );
    const shareUrl = window.location.href;
    const waBtn    = document.getElementById('reportShareWaBtn');
    if (waBtn) {
        waBtn.href = 'https://wa.me/?text=' + encodeURIComponent(shareText + '\n' + shareUrl);
    }
    const nativeBtn = document.getElementById('reportShareNativeBtn');
    if (nativeBtn) {
        nativeBtn.addEventListener('click', function () {
            if (navigator.share) {
                navigator.share({ title: shareTitle, text: shareText, url: shareUrl }).catch(function () {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(shareText + '\n' + shareUrl).then(function () {
                    window.showToast && window.showToast('Summary copied for sharing.', 'success');
                });
            }
        });
    }
    const copyBtn = document.getElementById('reportCopyLinkBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(shareUrl).then(function () {
                    window.showToast && window.showToast('Filtered report link copied.', 'success');
                });
            }
        });
    }

    // 6-month unpaid Nill preview modal
    const openSyncBtn = document.getElementById('openSyncUnpaidNillBtn');
    const syncModalEl = document.getElementById('syncUnpaidNillModal');
    const previewBody = document.getElementById('syncNillPreviewBody');
    const previewUrl  = @json(route('customers.sync-nill.preview'));

    if (openSyncBtn && syncModalEl) {
        openSyncBtn.addEventListener('click', function () {
            const m = window.bootstrap && bootstrap.Modal.getOrCreateInstance(syncModalEl);
            m && m.show();
            if (previewBody) previewBody.innerHTML = '<div class="text-center py-4 text-muted small">Loading preview…</div>';
            fetch(previewUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(r => r.json())
                .then(res => {
                    if (!previewBody) return;
                    const list = res.candidates || [];
                    if (!list.length) {
                        previewBody.innerHTML = '<div class="text-center py-4 text-muted small">No pending 6+ month unpaid customers left to mark.</div>';
                        return;
                    }
                    const esc = s => String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    let html = '<table class="table table-sm table-bordered align-middle mb-0 small"><thead class="table-light"><tr><th>Customer</th><th>New Name</th><th class="text-end">Balance</th><th>Last Paid</th></tr></thead><tbody>';
                    list.forEach(function (item) {
                        html += '<tr>'
                            + '<td>' + esc(item.current_name) + '</td>'
                            + '<td><strong>' + esc(item.proposed_name) + '</strong>' + (item.needs_name_nill ? ' <span class="badge bg-warning text-dark">+nill</span>' : ' <span class="badge bg-secondary-subtle text-secondary-emphasis">has nill</span>') + '</td>'
                            + '<td class="text-end fw-semibold">₹' + Number(item.balance).toLocaleString('en-IN', { minimumFractionDigits: 2 }) + '</td>'
                            + '<td>' + esc(item.last_payment_date || 'Never') + '</td>'
                            + '</tr>';
                    });
                    html += '</tbody></table>';
                    previewBody.innerHTML = html;
                })
                .catch(function () {
                    if (previewBody) previewBody.innerHTML = '<div class="text-danger small text-center py-3">Failed to load preview.</div>';
                });
        });
    }
})();
</script>
@endpush
