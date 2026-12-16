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
<x-page-header title="Customer Report" subtitle="Multi-filter customer analysis" icon="bi-people">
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
            <div class="col-12 col-sm-6 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-brand btn-sm px-3"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('customers.report') }}" class="btn btn-light btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </div>

        {{-- Row 3: Toggle filters (Profit/Loss/Nill) + Area pills --}}
        <div class="d-flex align-items-center flex-wrap gap-2">

            {{-- Profit / Loss filter --}}
            @php $profitFilter = request('profit_filter', ''); @endphp
            <a href="{{ request()->fullUrlWithQuery(['profit_filter' => $profitFilter === 'profitable' ? '' : 'profitable', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $profitFilter === 'profitable' ? 'active' : 'btn-outline-success' }}">
                <i class="bi bi-graph-up-arrow"></i> Profitable
            </a>
            <a href="{{ request()->fullUrlWithQuery(['profit_filter' => $profitFilter === 'loss' ? '' : 'loss', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ $profitFilter === 'loss' ? 'active' : 'btn-outline-danger' }}">
                <i class="bi bi-graph-down-arrow"></i> Loss
            </a>

            <span class="text-muted small">|</span>

            {{-- Nill toggle --}}
            <a href="{{ request()->fullUrlWithQuery(['nill' => request()->boolean('nill') ? '' : '1', 'page' => null]) }}"
               class="btn btn-sm filter-pill {{ request()->boolean('nill') ? 'active' : 'btn-outline-warning' }}">
                <i class="bi bi-exclamation-triangle-fill"></i> Nill Only
            </a>

            <span class="text-muted small ms-1 me-1">|</span>
            <span class="small text-muted"><i class="bi bi-map"></i></span>

            {{-- Area code pills --}}
            @foreach($areas as $area)
                @php $areaActive = request('area_id') == $area->id; @endphp
                <a href="{{ request()->fullUrlWithQuery(['area_id' => $areaActive ? '' : $area->id, 'page' => null]) }}"
                   class="btn area-pill filter-pill {{ $areaActive ? 'active btn-secondary' : 'btn-outline-secondary' }}">
                    {{ $area->code }}
                    @if($area->name)
                        <span class="d-none d-md-inline text-muted" style="font-size:.7rem"> — {{ $area->name }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
</form>

{{-- ── Summary stats ── --}}
<div class="summary-grid mb-3">
    <x-summary-tile :value="$customers->total()" label="Matching Customers"   tone="blue"    icon="bi-people" />
    <x-summary-tile :value="$stats['profitable']" label="Profitable Customers" tone="success" icon="bi-graph-up-arrow" />
    <x-summary-tile :value="$stats['loss']"       label="Loss Customers"       tone="danger"  icon="bi-graph-down-arrow" />
    <x-summary-tile :value="$stats['nill']"       label="With Missing Amount"  tone="warning" icon="bi-exclamation-triangle" />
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
                        <span class="fw-semibold text-dark text-truncate" style="font-size:.875rem">{{ party_name($customer) }}</span>
                    </div>
                    <div class="small text-muted d-flex align-items-center gap-2" style="font-size:.72rem">
                        <span>{{ $customer->phone }}</span>
                        @if($r && ($r['rated'] ?? false))
                            <x-rating-stars :rating="$r" :show-popover="false" :show-percent="true" bare />
                        @endif
                    </div>
                    @if($customer->referred_by)
                        <div class="small text-muted" style="font-size:.72rem"><i class="bi bi-person-check text-success"></i> {{ $customer->referred_by }}</div>
                    @endif
                </div>
                <div class="text-end flex-shrink-0">
                    @if($bal > 0)
                        <div class="fw-semibold text-success" style="font-size:.8rem">{{ money($bal) }}</div>
                        <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:#16a34a">Collected</div>
                    @elseif($bal < 0)
                        <div class="fw-semibold text-danger" style="font-size:.8rem">{{ money(abs($bal)) }}</div>
                        <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:#dc2626">Given</div>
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
                        <th data-col="2">Phone</th>
                        <th data-col="3" class="text-end">Lent <span class="sort-icon text-muted small"></span></th>
                        <th data-col="4" class="text-end">Collected <span class="sort-icon text-muted small"></span></th>
                        <th data-col="5" class="text-end">Profit / Loss <span class="sort-icon text-muted small"></span></th>
                        <th data-col="6">Rating <span class="sort-icon text-muted small"></span></th>
                        <th data-col="7" class="text-end">Outstanding <span class="sort-icon text-muted small"></span></th>
                        <th data-col="8" class="text-center">Loans (C/A) <span class="sort-icon text-muted small"></span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        @php
                            $bal    = (float) $customer->current_balance;
                            $profit = (float) $customer->loan_profit;
                            $avatarBg = $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280');
                            $r = $ratings[$customer->id] ?? null;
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
                            <td class="small">{{ $customer->phone }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)$customer->total_lent }}">{{ money((float)$customer->total_lent) }}</td>
                            <td class="text-end small text-credit" data-sort-val="{{ (float)$customer->total_collected }}">{{ money((float)$customer->total_collected) }}</td>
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
                        <tr><td colspan="9" class="text-center text-muted py-5">No customers match the selected filters.</td></tr>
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
                        <th data-col="2">Phone</th>
                        <th data-col="3" class="text-end">Lent <span class="sort-icon text-muted small"></span></th>
                        <th data-col="4" class="text-end">Collected <span class="sort-icon text-muted small"></span></th>
                        <th data-col="5" class="text-end">Profit / Loss <span class="sort-icon text-muted small"></span></th>
                        <th data-col="6">Rating <span class="sort-icon text-muted small"></span></th>
                        <th data-col="7" class="text-end">Outstanding <span class="sort-icon text-muted small"></span></th>
                        <th data-col="8" class="text-center">Loans (C/A) <span class="sort-icon text-muted small"></span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        @php
                            $bal    = (float) $customer->current_balance;
                            $profit = (float) $customer->loan_profit;
                            $avatarBg = $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280');
                            $r = $ratings[$customer->id] ?? null;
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
                            <td class="small">{{ $customer->phone }}</td>
                            <td class="text-end small" data-sort-val="{{ (float)$customer->total_lent }}">{{ money((float)$customer->total_lent) }}</td>
                            <td class="text-end small text-credit" data-sort-val="{{ (float)$customer->total_collected }}">{{ money((float)$customer->total_collected) }}</td>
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
                        <tr><td colspan="9" class="text-center text-muted py-5">No customers match the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<x-pagination :paginator="$customers" label="customers" />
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
})();
</script>
@endpush
