@extends('layouts.app')
@section('title', "Today's Collection & Route Report")

@section('content')

@php
    $selectedCarbon = \Carbon\Carbon::parse($report['date']);
    $prevDateStr    = $selectedCarbon->copy()->subDay()->toDateString();
    $nextDateStr    = $selectedCarbon->copy()->addDay()->toDateString();
    $todayStr       = today()->toDateString();
    $statusFilter   = $statusFilter ?? 'all';
    $customerCounts = $report['customer_route_counts'] ?? [
        'all' => count($report['customer_route']),
        'paid' => 0, 'pending' => 0, 'missing' => 0, 'settled' => 0,
        'mapped' => count($report['customer_route']), 'unmapped' => 0,
    ];
    $exportParams = array_filter([
        'date'       => $report['date'],
        'area_id'    => request('area_id'),
        'route_mode' => $routeMode,
        'status'     => ($routeMode === 'customer' && $statusFilter !== 'all') ? $statusFilter : null,
    ]);
    $pdfExportUrl   = route('reports.today-collections.pdf', $exportParams);
    $excelExportUrl = route('reports.today-collections.excel', $exportParams);
    $sharePageUrl   = route('reports.today-collections', $exportParams);
@endphp

<x-page-header title="Today's Collection & Route Report" subtitle="Chronological visit route, punctuality & travel distance" icon="bi-geo-alt-fill">
    <a href="{{ $pdfExportUrl }}" id="routePdfExportBtn" data-base-url="{{ route('reports.today-collections.pdf') }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-soft btn-sm text-danger" title="Open Route Report PDF in new tab (with clickable Google Maps links)">
        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
    </a>
    <a href="{{ $excelExportUrl }}" id="routeExcelExportBtn" data-base-url="{{ route('reports.today-collections.excel') }}" data-no-pjax class="btn btn-soft btn-sm text-success" title="Download Route Report as Excel with clickable Google Maps links">
        <i class="bi bi-file-earmark-excel me-1"></i> Excel
    </a>
    <div class="btn-group">
        <button type="button" class="btn btn-brand btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" id="routeShareMenuBtn">
            <i class="bi bi-share me-1"></i> Share
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li>
                <button type="button" class="dropdown-item small" id="shareRouteNativeBtn">
                    <i class="bi bi-file-earmark-arrow-up me-2 text-brand"></i>Share PDF / Report
                </button>
            </li>
            <li>
                <button type="button" class="dropdown-item small" id="shareRouteWhatsappBtn">
                    <i class="bi bi-whatsapp me-2 text-success"></i>Share via WhatsApp
                </button>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <li>
                <button type="button" class="dropdown-item small" id="copyRouteTextBtn">
                    <i class="bi bi-clipboard-check me-2 text-primary"></i>Copy Full Route Details
                </button>
            </li>
            <li>
                <button type="button" class="dropdown-item small" id="copyRouteLinkBtn">
                    <i class="bi bi-link-45deg me-2 text-secondary"></i>Copy Report Link
                </button>
            </li>
        </ul>
    </div>
    <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
        <i class="bi bi-cash-coin me-1"></i> Daily Collection
    </a>
    <a href="{{ route('reports.index') }}" target="_blank" rel="noopener" data-no-pjax class="btn btn-soft btn-sm">
        <x-lucide name="bar-chart-2" size="15" class="me-1" /> Period Reports
    </a>
</x-page-header>

{{-- ── Sticky Date Strip & Filter Bar ────────────────────────────────────── --}}
<form method="GET" action="{{ route('reports.today-collections') }}" id="todayRouteFilterForm" class="khata-filter-area mb-3">
    <input type="hidden" name="route_mode" id="routeModeInput" value="{{ $routeMode }}">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="btn-group btn-group-sm" role="group" aria-label="Route Type">
            <button type="button"
                    class="btn {{ $routeMode === 'collection_date' ? 'btn-brand' : 'btn-soft' }}"
                    data-route-mode="collection_date">
                <i class="bi bi-calendar-check me-1"></i>Collection Date Route
            </button>
            <button type="button"
                    class="btn {{ $routeMode === 'customer' ? 'btn-brand' : 'btn-soft' }}"
                    data-route-mode="customer">
                <i class="bi bi-people me-1"></i>Customer Wise Route
            </button>
        </div>

        <div class="d-flex align-items-center gap-1 flex-grow-1 flex-sm-grow-0 @if($routeMode === 'customer') opacity-75 @endif">
            <a href="{{ route('reports.today-collections', array_filter(['date' => $prevDateStr, 'area_id' => request('area_id'), 'route_mode' => $routeMode])) }}"
               class="btn btn-soft btn-sm px-2" title="Previous Day (-1)">
                <x-lucide name="chevron-left" size="17" />
            </a>
            <input type="date" id="routeDateInput" name="date" value="{{ $report['date'] }}"
                   class="form-control form-control-sm" style="max-width:155px"
                   onchange="document.getElementById('todayRouteFilterForm').requestSubmit()">
            <a href="{{ route('reports.today-collections', array_filter(['date' => $nextDateStr, 'area_id' => request('area_id'), 'route_mode' => $routeMode])) }}"
               class="btn btn-soft btn-sm px-2" title="Next Day (+1)">
                <x-lucide name="chevron-right" size="17" />
            </a>
            @if($report['date'] !== $todayStr)
                <a href="{{ route('reports.today-collections', array_filter(['area_id' => request('area_id'), 'route_mode' => $routeMode])) }}"
                   class="btn btn-brand btn-sm ms-1">Today</a>
            @endif
        </div>

        <select name="area_id" class="form-select form-select-sm" style="max-width:180px"
                onchange="document.getElementById('todayRouteFilterForm').requestSubmit()">
            <option value="">All Areas</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}" @selected((string) request('area_id') === (string) $area->id)>
                    {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                </option>
            @endforeach
        </select>

        <button class="btn btn-brand btn-sm" style="border-radius:20px;padding:.25rem .85rem">
            <x-lucide name="sliders-horizontal" size="14" class="me-1" /> Apply
        </button>
    </div>
</form>

{{-- ── Mobile Elevated 3-Column KPI Summary Bar (< 1024px) ───────────────── --}}
<div class="mobile-kpi-pills only-mobile-grid">
    <div class="mobile-kpi-pill">
        <div class="text-success mb-1"><x-lucide name="indian-rupee" size="16" /></div>
        <div class="mobile-kpi-pill__val text-success">{{ money($report['total_collected']) }}</div>
        <div class="mobile-kpi-pill__lbl">Collected</div>
    </div>
    <div class="mobile-kpi-pill">
        <div class="text-brand mb-1"><x-lucide name="check-circle-2" size="16" /></div>
        <div class="mobile-kpi-pill__val text-brand">{{ $report['customers_visited'] }}</div>
        <div class="mobile-kpi-pill__lbl">Visited</div>
    </div>
    <div class="mobile-kpi-pill">
        <div class="text-primary mb-1"><x-lucide name="navigation" size="16" /></div>
        <div class="mobile-kpi-pill__val text-primary" id="mobileTotalKmValue">{{ number_format($report['total_distance_km'], 2) }} km</div>
        <div class="mobile-kpi-pill__lbl">Total KM</div>
    </div>
</div>

{{-- ── Desktop Summary Cards (>= 1024px) ─────────────────────────────────── --}}
<div class="summary-grid only-desktop-grid mb-3">
    <x-summary-tile
        :value="money($report['total_collected'])"
        label="Total Collected Amount"
        tone="success"
        icon="bi-cash-coin"
        :hint="$report['entries_count'] . ' collection entry(ies)'" />

    <x-summary-tile
        :value="(string) $report['customers_visited']"
        label="Customers Visited"
        tone="brand"
        icon="bi-people-fill"
        :hint="count($report['mapped_stops']) . ' mapped on route'" />

    <div class="summary-tile summary-tile--blue">
        <div class="summary-tile__icon"><i class="bi bi-signpost-2-fill"></i></div>
        <div class="summary-tile__body">
            <div class="summary-tile__value" id="totalKmValue">{{ number_format($report['total_distance_km'], 2) }} km</div>
            <div class="summary-tile__label">Kilometers Travelled</div>
            <div class="summary-tile__hint">
                <span id="distanceSourceBadge" class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:.62rem">
                    {{ ($routeMode === 'customer' ? count($report['customer_route']) : count($report['mapped_stops'])) >= 2 ? 'Linking OSRM road route…' : 'Need 2+ mapped stops' }}
                </span>
            </div>
        </div>
    </div>

    <x-summary-tile
        :value="(string) count($report['pending_markers'])"
        label="Pending Mapped Stops"
        tone="danger"
        icon="bi-geo-alt"
        hint="Saved GPS, not yet collected" />
</div>

{{-- ── Dual-Layout Split View: Desktop 60% Map (left) / 40% Timeline (right) ── --}}
<div class="route-split-grid">

    {{-- Left (60%): Interactive Leaflet Map with Live GPS, Search & Floating Locate --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <x-lucide name="map-pin" size="18" class="text-brand" />
                <span class="fw-semibold">
                    {{ $routeMode === 'customer' ? 'Customer Wise Route Map' : 'Collection Date Route Map' }}
                </span>
                <span class="text-muted small">
                    @if($routeMode === 'customer')
                        ({{ $customerCounts['mapped'] }} mapped / {{ $customerCounts['all'] }} total)
                    @else
                        ({{ $selectedCarbon->format('d M Y') }} · {{ count($report['mapped_stops']) }} visited mapped)
                    @endif
                </span>
            </div>
            <div class="d-flex align-items-center gap-2 small flex-wrap">
                @if($routeMode === 'customer')
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="route-legend-dot" style="background:#16a34a"></span> Collected
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="route-legend-dot" style="background:#2563eb"></span> Pending (1, 2, 3…)
                    </span>
                @else
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="route-legend-dot" style="background:#16a34a"></span> Visited (1, 2, 3…)
                    </span>
                    <button type="button" id="togglePendingPinsBtn" class="btn btn-soft btn-sm py-0 px-2" style="font-size:.72rem" title="Show/hide unvisited pending pins">
                        <span class="route-legend-dot me-1" style="background:#dc2626"></span>Pending: Off
                    </button>
                @endif
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#0ea5e9"></span> You
                </span>
                <button type="button" id="startGuidedRouteBtn" class="btn btn-brand btn-sm py-0 px-2" style="font-size:.74rem" title="Step through route from first to last customer">
                    <i class="bi bi-play-fill me-1"></i>Start Route
                </button>
                <button type="button" id="fitRouteBoundsBtn" class="btn btn-soft btn-sm py-0 px-2" style="font-size:.72rem" title="Zoom to fit all route stops">
                    <i class="bi bi-arrows-fullscreen me-1"></i>Fit All
                </button>
            </div>
        </div>
        {{-- Guided step-by-step route navigator banner --}}
        <div id="guidedRouteBar" class="d-none px-3 py-2 border-bottom bg-light-subtle" style="background:#f0fdfa">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="badge bg-brand text-white tabular-nums" id="guidedStepBadge">Stop 1 of 1</span>
                    <span class="area-badge d-none" id="guidedAreaBadge" style="font-size:.6rem;padding:.1rem .35rem"></span>
                    <strong class="text-dark text-truncate" id="guidedStopName">—</strong>
                    <span class="small text-muted text-truncate d-none d-sm-inline" id="guidedStopMeta"></span>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" id="guidedPrevBtn" class="btn btn-soft btn-sm py-1 px-2">
                        <i class="bi bi-chevron-left"></i> Prev
                    </button>
                    <button type="button" id="guidedNextBtn" class="btn btn-brand btn-sm py-1 px-2">
                        Next <i class="bi bi-chevron-right"></i>
                    </button>
                    <a href="#" id="guidedNavLink" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm py-1 px-2">
                        <i class="bi bi-cursor-fill me-1"></i>Navigate
                    </a>
                    <button type="button" id="guidedExitBtn" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Exit guided route">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body p-2">
            <div class="map-container-wrap">
                <div class="map-overlay-search">
                    <div class="input-group input-group-sm">
                        <input type="text" id="routeMapSearchInput" class="form-control ps-3"
                               placeholder="Search place or area…">
                        <button type="button" id="routeMapSearchBtn" class="btn btn-brand btn-sm px-3" style="border-radius:0 9999px 9999px 0">
                            <x-lucide name="search" size="16" />
                        </button>
                    </div>
                    <div id="routeMapSearchResults" class="list-group map-overlay-results d-none"></div>
                </div>

                <div id="todayCollectionMap" class="responsive-route-map"></div>

                <button type="button" id="routeMapLocateBtn" class="map-floating-locate" title="My Current Location">
                    <x-lucide name="locate-fixed" size="20" />
                </button>
            </div>
        </div>
    </div>

    {{-- Right (40%): Customer Wise Route OR Collection Date Visit Timeline + Pending Stops --}}
    <div class="d-flex flex-column gap-3">
        @if($routeMode === 'customer')
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div class="d-flex align-items-center gap-2">
                        <x-lucide name="navigation" size="18" class="text-brand" />
                        <span class="fw-semibold">Customer Wise Route</span>
                        <span class="badge-soft badge-soft--brand ms-1" id="customerRouteVisibleCount">{{ $customerCounts['all'] }}</span>
                    </div>
                    <span class="small text-muted">Area order · {{ $customerCounts['mapped'] }} mapped, {{ $customerCounts['unmapped'] }} no GPS</span>
                </div>
                <div class="px-3 py-2 border-bottom bg-light-subtle d-flex align-items-center gap-1 flex-wrap" id="customerStatusFilterBar">
                    @php
                        $chipDefs = [
                            ['key' => 'all',      'label' => 'All',     'count' => $customerCounts['all'],      'activeCls' => 'btn-brand'],
                            ['key' => 'pending',  'label' => 'Pending', 'count' => $customerCounts['pending'],  'activeCls' => 'btn-danger'],
                            ['key' => 'paid',     'label' => 'Paid',    'count' => $customerCounts['paid'],     'activeCls' => 'btn-success'],
                            ['key' => 'missing',  'label' => 'Missing', 'count' => $customerCounts['missing'],  'activeCls' => 'btn-warning'],
                            ['key' => 'settled',  'label' => 'Settled', 'count' => $customerCounts['settled'],  'activeCls' => 'btn-secondary'],
                            ['key' => 'unmapped', 'label' => 'No GPS',  'count' => $customerCounts['unmapped'], 'activeCls' => 'btn-dark'],
                        ];
                    @endphp
                    @foreach($chipDefs as $chip)
                        <button type="button"
                                class="btn btn-sm py-0 px-2 rounded-pill customer-status-chip {{ $statusFilter === $chip['key'] ? $chip['activeCls'] : 'btn-soft' }}"
                                style="font-size:.7rem"
                                data-status-filter="{{ $chip['key'] }}"
                                data-active-cls="{{ $chip['activeCls'] }}">
                            {{ $chip['label'] }} <span class="ms-1 opacity-75">{{ $chip['count'] }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="card-body p-0" id="customerRouteListBody" style="max-height:540px;overflow-y:auto;">
                    @forelse($report['customer_route'] as $cStop)
                        @php
                            $cBadgeCls = match ($cStop['route_status'] ?? 'settled') {
                                'paid'    => 'bg-success',
                                'missing' => 'bg-warning text-dark',
                                'pending' => 'bg-danger',
                                default   => 'bg-secondary',
                            };
                            $cIsVisible = match ($statusFilter) {
                                'paid'     => !empty($cStop['collected_today']),
                                'pending'  => !empty($cStop['is_pending']) && empty($cStop['has_missing_amount']),
                                'missing'  => !empty($cStop['has_missing_amount']),
                                'settled'  => empty($cStop['collected_today']) && empty($cStop['is_pending']) && empty($cStop['has_missing_amount']),
                                'mapped'   => !empty($cStop['has_location']),
                                'unmapped' => empty($cStop['has_location']),
                                default    => true,
                            };
                        @endphp
                        <div class="px-3 py-2 border-bottom bg-white customer-route-row {{ $cIsVisible ? '' : 'd-none' }}"
                             data-route-index="{{ $loop->index }}"
                             data-cust-id="{{ $cStop['customer_id'] }}"
                             data-lat="{{ $cStop['latitude'] }}"
                             data-lng="{{ $cStop['longitude'] }}"
                             data-has-location="{{ $cStop['has_location'] ? '1' : '0' }}"
                             data-paid="{{ $cStop['collected_today'] ? '1' : '0' }}"
                             data-pending="{{ ($cStop['is_pending'] && !$cStop['has_missing_amount']) ? '1' : '0' }}"
                             data-missing="{{ $cStop['has_missing_amount'] ? '1' : '0' }}"
                             data-settled="{{ (!$cStop['collected_today'] && !$cStop['is_pending'] && !$cStop['has_missing_amount']) ? '1' : '0' }}">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="d-flex align-items-start gap-2 min-w-0">
                                    <span class="badge rounded-pill {{ $cBadgeCls }} mt-1 flex-shrink-0 customer-route-badge">#{{ $cStop['route_order'] }}</span>
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            @if($cStop['area_code'])
                                                <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem" title="{{ !empty($cStop['area_name']) ? $cStop['area_code'] . ' — ' . $cStop['area_name'] : $cStop['area_code'] }}">{{ $cStop['area_code'] }}</span>
                                            @endif
                                            <a href="{{ $cStop['profile_url'] }}" class="fw-semibold text-dark text-decoration-none text-truncate">{{ $cStop['customer_name'] }}</a>
                                            <span class="badge {{ $cStop['collected_today'] ? 'bg-success-subtle text-success-emphasis' : ($cStop['has_missing_amount'] ? 'bg-warning-subtle text-warning-emphasis' : ($cStop['is_pending'] ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary-subtle text-secondary-emphasis')) }}" style="font-size:.58rem">{{ $cStop['status_label'] }}</span>
                                            @if(!$cStop['has_location'])
                                                <span class="badge bg-light text-muted border" style="font-size:.58rem">No GPS</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted d-flex align-items-center gap-2 flex-wrap" style="font-size:.7rem">
                                            @if($cStop['phone'])
                                                <span><i class="bi bi-telephone me-1"></i>{{ $cStop['phone'] }}</span>
                                            @endif
                                            @if($cStop['area_name'])
                                                <span>{{ $cStop['area_name'] }}</span>
                                            @endif
                                        </div>
                                        @if($cStop['location_text'])
                                            <div class="small text-muted text-truncate" style="font-size:.71rem" title="{{ $cStop['location_text'] }}"><i class="bi bi-geo-alt me-1"></i>{{ $cStop['location_text'] }}</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold small {{ $cStop['balance'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $cStop['balance_formatted'] }}</div>
                                    @if(($cStop['collected_amount_today'] ?? 0) > 0)
                                        <div class="small text-success fw-semibold" style="font-size:.66rem">Paid: {{ $cStop['collected_amount_today_formatted'] }}</div>
                                    @endif
                                    <div class="small text-muted customer-route-dist" style="font-size:.66rem">
                                        @if(!$cStop['has_location'])
                                            Unmapped
                                        @elseif($cStop['distance_from_prev_km'] !== null)
                                            {{ number_format($cStop['distance_from_prev_km'], 2) . ' km' }}
                                        @else
                                            Start
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="cust-action-bar mt-2">
                                @if($cStop['has_location'])
                                    <button type="button" class="btn-pill btn-pill--brand route-step-btn" style="height:26px;font-size:.7rem"
                                            data-cust-id="{{ $cStop['customer_id'] }}"
                                            data-lat="{{ $cStop['latitude'] }}"
                                            data-lng="{{ $cStop['longitude'] }}">
                                        <x-lucide name="zoom-in" size="12" /> Go / Zoom
                                    </button>
                                @endif
                                @if($cStop['tel_url'])
                                    <a href="{{ $cStop['tel_url'] }}" rel="external" data-no-pjax class="btn-pill btn-pill--slate" style="height:26px;font-size:.7rem">
                                        <x-lucide name="phone" size="12" /> Call
                                    </a>
                                @endif
                                @if($cStop['navigation_url'])
                                    <a href="{{ $cStop['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn-pill btn-pill--blue" style="height:26px;font-size:.7rem">
                                        <x-lucide name="navigation" size="12" /> Navigate
                                    </a>
                                @endif
                                @if($cStop['whatsapp_url'])
                                    <a href="{{ $cStop['whatsapp_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn-pill btn-pill--green" style="height:26px;font-size:.7rem">
                                        <x-lucide name="message-circle" size="12" /> WhatsApp
                                    </a>
                                @endif
                                <button type="button" class="btn-pill btn-pill--amber" style="height:26px;font-size:.7rem"
                                        data-pin-customer
                                        data-cust-id="{{ $cStop['customer_id'] }}"
                                        data-cust-name="{{ $cStop['customer_name'] }}"
                                        data-cust-lat="{{ $cStop['latitude'] }}"
                                        data-cust-lng="{{ $cStop['longitude'] }}"
                                        data-cust-landmark="{{ $cStop['landmark'] }}">
                                    <x-lucide name="map-pin" size="12" /> {{ $cStop['has_location'] ? 'Change Pin' : 'Set Pin' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 px-3">
                            <x-lucide name="map-pin" size="28" class="mb-2 opacity-25" />
                            <div class="small">No customers found for this area.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        @else
        {{-- Visit Timeline --}}
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <x-lucide name="check-circle-2" size="18" class="text-success" />
                    <span class="fw-semibold">Visit Timeline</span>
                    <span class="badge-soft badge-soft--brand ms-1">{{ count($report['timeline']) }}</span>
                </div>
                <span class="small text-muted only-mobile-block">{{ count($report['pending_markers']) }} pending</span>
            </div>

            <div class="card-body p-0">
                {{-- Mobile Card List (< 1024px) --}}
                <div class="only-mobile-block khata-list-wrap border-0">
                    @forelse($report['timeline'] as $stop)
                        <div class="p-3 border-bottom bg-white">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="d-flex align-items-start gap-2 min-w-0">
                                    <span class="badge rounded-pill bg-success mt-1 flex-shrink-0">#{{ $stop['visit_order'] }}</span>
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            @if($stop['area_code'])
                                                <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem" title="{{ !empty($stop['area_name']) ? $stop['area_code'] . ' — ' . $stop['area_name'] : $stop['area_code'] }}">{{ $stop['area_code'] }}</span>
                                            @endif
                                            <a href="{{ $stop['profile_url'] }}" class="fw-bold text-dark text-decoration-none">
                                                {{ $stop['customer_name'] }}
                                            </a>
                                        </div>
                                        @if($stop['landmark'])
                                            <div class="small text-muted text-truncate"><i class="bi bi-signpost-split"></i> {{ $stop['landmark'] }}</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold text-success">{{ $stop['amount_formatted'] }}</div>
                                    <div class="small text-muted" style="font-size:.72rem">{{ $stop['collected_time'] }}</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <x-punctuality-badge :punctuality="$stop['punctuality']" />
                                    @if($stop['previous_time'])
                                        <span class="small text-muted" style="font-size:.74rem">Prev: {{ $stop['previous_time'] }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted"
                                     @if($stop['mapped_leg_index'] !== null) data-leg-mobile-cell="{{ $stop['mapped_leg_index'] }}" @endif>
                                    @if(!$stop['has_location'])
                                        No GPS
                                    @elseif($stop['distance_from_prev_km'] === null)
                                        Start (0.00 km)
                                    @else
                                        <strong>{{ number_format($stop['distance_from_prev_km'], 2) }} km</strong> from prev
                                    @endif
                                </div>
                            </div>

                            <div class="cust-action-bar mt-2">
                                @if($stop['has_location'])
                                    <button type="button" class="btn-pill btn-pill--brand route-zoom-btn"
                                            data-cust-id="{{ $stop['customer_id'] }}"
                                            data-lat="{{ $stop['latitude'] }}"
                                            data-lng="{{ $stop['longitude'] }}">
                                        <x-lucide name="zoom-in" size="14" /> Zoom
                                    </button>
                                @endif
                                @if($stop['tel_url'])
                                    <a href="{{ $stop['tel_url'] }}" rel="external" data-no-pjax class="btn-pill btn-pill--slate">
                                        <x-lucide name="phone" size="14" /> Call
                                    </a>
                                @endif
                                @if($stop['navigation_url'])
                                    <a href="{{ $stop['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn-pill btn-pill--blue">
                                        <x-lucide name="navigation" size="14" /> Navigate
                                    </a>
                                @endif
                                @if($stop['whatsapp_url'])
                                    <a href="{{ $stop['whatsapp_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn-pill btn-pill--green">
                                        <x-lucide name="message-circle" size="14" /> WhatsApp
                                    </a>
                                @endif
                                <button type="button" class="btn-pill btn-pill--amber"
                                        data-pin-customer
                                        data-cust-id="{{ $stop['customer_id'] }}"
                                        data-cust-name="{{ $stop['customer_name'] }}"
                                        data-cust-lat="{{ $stop['latitude'] }}"
                                        data-cust-lng="{{ $stop['longitude'] }}"
                                        data-cust-landmark="{{ $stop['landmark'] }}">
                                    <x-lucide name="map-pin" size="14" /> {{ $stop['has_location'] ? 'Change Pin' : 'Set Pin' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 px-3">
                            <x-lucide name="map-pin" size="28" class="mb-2 opacity-25" />
                            <div class="small">No collections recorded on {{ $selectedCarbon->format('d M Y') }}.</div>
                        </div>
                    @endforelse
                </div>

                {{-- Desktop Timeline Table (>= 1024px) --}}
                <div class="only-desktop-block route-timeline-scroll">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" data-sortable>
                            <thead class="table-light">
                                <tr>
                                    <th data-col="0" class="text-center" style="width:46px"># <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="1">Customer <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="2">Time &amp; Status <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="3" class="text-end">Dist <span class="sort-icon text-muted small"></span></th>
                                    <th data-col="4" class="text-end">Amount <span class="sort-icon text-muted small"></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($report['timeline'] as $stop)
                                    <tr>
                                        <td class="text-center fw-bold" data-sort-val="{{ $stop['visit_order'] }}">
                                            <span class="badge rounded-pill bg-success">{{ $stop['visit_order'] }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                @if($stop['area_code'])
                                                    <span class="area-badge" style="font-size:.58rem;padding:.08rem .3rem" title="{{ !empty($stop['area_name']) ? $stop['area_code'] . ' — ' . $stop['area_name'] : $stop['area_code'] }}">{{ $stop['area_code'] }}</span>
                                                @endif
                                                <a href="{{ $stop['profile_url'] }}" class="fw-semibold text-dark text-decoration-none">
                                                    {{ $stop['customer_name'] }}
                                                </a>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                                @if($stop['has_location'])
                                                    <button type="button"
                                                            class="btn-pill btn-pill--brand route-zoom-btn"
                                                            style="height:24px;padding:0 .5rem;font-size:.66rem"
                                                            data-cust-id="{{ $stop['customer_id'] }}"
                                                            data-lat="{{ $stop['latitude'] }}"
                                                            data-lng="{{ $stop['longitude'] }}"
                                                            title="Zoom to customer location on map">
                                                        <x-lucide name="zoom-in" size="12" /> Zoom
                                                    </button>
                                                @endif
                                                @if($stop['navigation_url'])
                                                    <a href="{{ $stop['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax
                                                       class="btn-pill btn-pill--blue" style="height:24px;padding:0 .5rem;font-size:.66rem"
                                                       title="{{ $stop['location_source'] === 'entry' ? 'Collection GPS (Entry location)' : 'Customer saved permanent pin' }}">
                                                        <x-lucide name="navigation" size="12" /> {{ $stop['location_source'] === 'entry' ? 'Entry GPS' : 'Nav' }}
                                                    </a>
                                                @endif
                                                <button type="button"
                                                        class="btn-pill btn-pill--amber" style="height:24px;padding:0 .5rem;font-size:.66rem"
                                                        data-pin-customer
                                                        data-cust-id="{{ $stop['customer_id'] }}"
                                                        data-cust-name="{{ $stop['customer_name'] }}"
                                                        data-cust-lat="{{ $stop['latitude'] }}"
                                                        data-cust-lng="{{ $stop['longitude'] }}"
                                                        data-cust-landmark="{{ $stop['landmark'] }}">
                                                    <x-lucide name="map-pin" size="12" /> {{ $stop['has_location'] ? 'Pin' : '+GPS' }}
                                                </button>
                                                @if($stop['whatsapp_url'])
                                                    <a href="{{ $stop['whatsapp_url'] }}" target="_blank" rel="external noopener" data-no-pjax
                                                       class="btn-pill btn-pill--green" style="height:24px;min-width:24px;padding:0 .4rem" title="WhatsApp Receipt">
                                                        <x-lucide name="message-circle" size="12" />
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                        <td data-sort-val="{{ $stop['collected_time'] }}">
                                            <div class="small fw-semibold">{{ $stop['collected_time'] }}</div>
                                            @if($stop['previous_time'])
                                                <div class="text-muted" style="font-size:.68rem">Prev: {{ $stop['previous_time'] }}</div>
                                            @endif
                                            <div class="mt-1"><x-punctuality-badge :punctuality="$stop['punctuality']" /></div>
                                        </td>
                                        <td class="text-end small"
                                            @if($stop['mapped_leg_index'] !== null) data-leg-cell="{{ $stop['mapped_leg_index'] }}" @endif
                                            data-sort-val="{{ $stop['distance_from_prev_km'] ?? 0 }}">
                                            @if(!$stop['has_location'])
                                                <span class="text-muted">—</span>
                                            @elseif($stop['distance_from_prev_km'] === null)
                                                <span class="text-muted">0.00 km</span>
                                            @else
                                                <span class="fw-semibold">{{ number_format($stop['distance_from_prev_km'], 2) }} km</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold text-success" data-sort-val="{{ $stop['amount'] }}">
                                            {{ $stop['amount_formatted'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No collections recorded on {{ $selectedCarbon->format('d M Y') }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Pending Mapped Stops with "Nearest First" GPS Toggle --}}
        @if(!empty($report['pending_markers']))
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <x-lucide name="map-pin" size="17" class="text-danger" />
                    <span class="fw-semibold">Pending Stops</span>
                    <span class="badge-soft badge-soft--danger">{{ count($report['pending_markers']) }}</span>
                </div>
                <button type="button" id="pendingNearestBtn" class="btn-pill btn-pill--brand" style="height:30px;font-size:.72rem">
                    <x-lucide name="compass" size="14" /> Nearest First
                </button>
            </div>
            <div class="card-body p-0" id="pendingListBody" style="max-height:320px;overflow-y:auto;">
                @foreach($report['pending_markers'] as $pm)
                    <div class="px-3 py-2 border-bottom bg-white pending-stop-item"
                         data-cust-id="{{ $pm['customer_id'] }}"
                         data-lat="{{ $pm['latitude'] }}"
                         data-lng="{{ $pm['longitude'] }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis pending-order-badge" style="font-size:.62rem">#{{ $pm['pending_order'] ?? $loop->iteration }}</span>
                                    @if($pm['area_code'])
                                        <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem" title="{{ !empty($pm['area_name']) ? $pm['area_code'] . ' — ' . $pm['area_name'] : $pm['area_code'] }}">{{ $pm['area_code'] }}</span>
                                    @endif
                                    <a href="{{ $pm['profile_url'] }}" class="fw-semibold text-dark text-decoration-none text-truncate">{{ $pm['customer_name'] }}</a>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-none pending-dist-badge" style="font-size:.62rem"></span>
                                </div>
                                @if($pm['landmark'])
                                    <div class="small text-muted text-truncate" style="font-size:.72rem">{{ $pm['landmark'] }}</div>
                                @endif
                            </div>
                            <div class="fw-bold text-danger small flex-shrink-0">{{ $pm['balance_formatted'] }}</div>
                        </div>
                        <div class="cust-action-bar mt-2">
                            <button type="button" class="btn-pill btn-pill--brand route-zoom-btn" style="height:28px;font-size:.7rem"
                                    data-cust-id="{{ $pm['customer_id'] }}"
                                    data-lat="{{ $pm['latitude'] }}"
                                    data-lng="{{ $pm['longitude'] }}"
                                    title="Zoom to location on map">
                                <x-lucide name="zoom-in" size="13" /> Zoom
                            </button>
                            <a href="{{ $pm['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn-pill btn-pill--blue" style="height:28px;font-size:.7rem">
                                <x-lucide name="navigation" size="13" /> Navigate
                            </a>
                            <button type="button" class="btn-pill btn-pill--amber" style="height:28px;font-size:.7rem"
                                    data-pin-customer
                                    data-cust-id="{{ $pm['customer_id'] }}"
                                    data-cust-name="{{ $pm['customer_name'] }}"
                                    data-cust-lat="{{ $pm['latitude'] }}"
                                    data-cust-lng="{{ $pm['longitude'] }}"
                                    data-cust-landmark="{{ $pm['landmark'] }}">
                                <x-lucide name="map-pin" size="13" /> Change Pin
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
        @endif
    </div>

</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    .route-legend-dot {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px rgba(0,0,0,.25);
    }
    .route-pin {
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #fff;
        font-weight: 700;
        border: 2.5px solid #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,.35);
    }
    .route-pin--collected {
        background: #16a34a;
        font-size: 11px;
        width: 28px;
        height: 28px;
    }
    .route-pin--customer {
        background: #2563eb;
        font-size: 11px;
        width: 26px;
        height: 26px;
    }
    .route-pin--pending {
        background: #dc2626;
        font-size: 9px;
        width: 22px;
        height: 22px;
    }
    .route-pin--active {
        transform: scale(1.28);
        box-shadow: 0 0 0 4px rgba(15, 118, 110, .35), 0 4px 12px rgba(0, 0, 0, .4);
        z-index: 900 !important;
    }
    .customer-route-row.is-active {
        background: #f0fdfa !important;
        border-left: 4px solid var(--brand, #0f766e);
    }
    .leaflet-tooltip.route-pin-tooltip {
        background: rgba(255, 255, 255, 0.98);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);
        padding: 6px 9px;
        color: #0f172a;
        pointer-events: none;
    }
    .leaflet-tooltip.route-pin-tooltip::before {
        border-top-color: #cbd5e1;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Route Mode Switcher (Collection Date Route vs Customer Wise Route)
    var modeForm  = document.getElementById('todayRouteFilterForm');
    var modeInput = document.getElementById('routeModeInput');
    document.querySelectorAll('[data-route-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!modeForm || !modeInput) return;
            modeInput.value = btn.dataset.routeMode;
            modeForm.requestSubmit();
        });
    });

    function loadLeaflet(cb) {
        if (window.L) { cb(); return; }
        var existing = document.getElementById('leaflet-cdn-js');
        if (existing) { existing.addEventListener('load', cb); return; }
        var s = document.createElement('script');
        s.id = 'leaflet-cdn-js';
        s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        s.crossOrigin = '';
        s.onload = cb;
        document.head.appendChild(s);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        var R = 6371.0;
        var toRad = function (d) { return d * Math.PI / 180; };
        var dLat = toRad(lat2 - lat1);
        var dLng = toRad(lng2 - lng1);
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
              + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2))
              * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function initRouteMap() {
        var mapEl = document.getElementById('todayCollectionMap');
        if (!mapEl || mapEl.dataset.mapInitialized) return;
        mapEl.dataset.mapInitialized = '1';

        var routeMode        = @json($routeMode);
        var collectedStops   = @json($report['mapped_stops']);
        var pendingMarkers   = @json($report['pending_markers']);
        var customerRouteAll = @json($report['customer_route']);
        var customerRoute    = customerRouteAll.filter(isValidCoordStop);
        var phpFallbackKm    = @json($report['total_distance_km']);

        var osmStreet = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxNativeZoom: 19,
            maxZoom: 22,
            attribution: '&copy; OpenStreetMap contributors'
        });

        var googleSat = L.tileLayer('https://mt{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
            subdomains: ['0', '1', '2', '3'],
            maxNativeZoom: 20,
            maxZoom: 22,
            attribution: '&copy; Google'
        });

        var esriSat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxNativeZoom: 18,
            maxZoom: 22,
            attribution: 'Tiles &copy; Esri'
        });

        var map = L.map(mapEl, {
            center: [13.0827, 80.2707],
            zoom: 12,
            maxZoom: 22,
            dragging: true,
            tap: true,
            layers: [osmStreet]
        });

        L.control.layers({
            'Street Map (OSM)': osmStreet,
            'Satellite (Hybrid)': googleSat,
            'Satellite (Esri)': esriSat
        }).addTo(map);

        var allLatLngs = [];
        var activeRouteStops = [];
        var activeMarkers = [];
        var markersByCustomerId = {};
        var visitedPinsGroup  = L.layerGroup().addTo(map);
        var routeLineGroup    = L.layerGroup().addTo(map);
        var pendingLineGroup  = L.layerGroup().addTo(map);
        var pendingLayerGroup = L.layerGroup();
        var activeLegLayer    = null;
        var showPendingPins   = false;
        var liveUserDot       = null;
        var userLocationStop  = null;
        var guidedIdx         = -1;
        var renderSeq         = 0;

        function createGoogleBlueRouteLayer(coords, isDashed) {
            var group = L.layerGroup();
            L.polyline(coords, {
                color: '#174ea6',
                weight: 7.5,
                opacity: 0.88,
                lineCap: 'round',
                lineJoin: 'round',
                dashArray: isDashed ? '8, 8' : null
            }).addTo(group);
            L.polyline(coords, {
                color: '#4285f4',
                weight: 4.5,
                opacity: 1,
                lineCap: 'round',
                lineJoin: 'round',
                dashArray: isDashed ? '8, 8' : null
            }).addTo(group);
            return group;
        }

        function computeBearingDeg(lat1, lng1, lat2, lng2) {
            var toRad = function (d) { return d * Math.PI / 180; };
            var toDeg = function (r) { return r * 180 / Math.PI; };
            var dLng = toRad(lng2 - lng1);
            var y = Math.sin(dLng) * Math.cos(toRad(lat2));
            var x = Math.cos(toRad(lat1)) * Math.sin(toRad(lat2))
                  - Math.sin(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.cos(dLng);
            return (toDeg(Math.atan2(y, x)) + 360) % 360;
        }

        function addRouteDirectionArrows(latLngs, targetGroup) {
            if (!Array.isArray(latLngs) || latLngs.length < 2) return;

            var cumDist = [0];
            var totalKm = 0;
            for (var i = 1; i < latLngs.length; i++) {
                totalKm += haversineKm(latLngs[i - 1][0], latLngs[i - 1][1], latLngs[i][0], latLngs[i][1]);
                cumDist.push(totalKm);
            }
            if (totalKm < 0.15) return;

            var count = Math.min(18, Math.max(2, Math.round(totalKm / 0.8)));
            var step = totalKm / (count + 1);
            var segIdx = 1;

            for (var k = 1; k <= count; k++) {
                var target = step * k;
                while (segIdx < cumDist.length - 1 && cumDist[segIdx] < target) {
                    segIdx++;
                }
                var a = latLngs[segIdx - 1];
                var b = latLngs[segIdx];
                var d0 = cumDist[segIdx - 1];
                var d1 = cumDist[segIdx];
                var t = (d1 - d0) > 0.00001 ? ((target - d0) / (d1 - d0)) : 0.5;
                var lat = a[0] + (b[0] - a[0]) * t;
                var lng = a[1] + (b[1] - a[1]) * t;
                var bearing = computeBearingDeg(a[0], a[1], b[0], b[1]);

                var arrowIcon = L.divIcon({
                    className: 'route-arrow-wrap',
                    html: '<div style="width:16px;height:16px;display:flex;align-items:center;justify-content:center;transform:rotate(' + bearing.toFixed(1) + 'deg);">'
                        + '<svg width="12" height="12" viewBox="0 0 14 14" fill="none">'
                        + '<path d="M7 1L12.5 11.5L7 8.8L1.5 11.5L7 1Z" fill="#ffffff" stroke="#174ea6" stroke-width="1.5" stroke-linejoin="round"/>'
                        + '</svg></div>',
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });
                L.marker([lat, lng], { icon: arrowIcon, interactive: false, keyboard: false }).addTo(targetGroup);
            }
        }

        function orderStopsNearestFrom(stops, startLat, startLng) {
            var remaining = (stops || []).slice();
            var ordered = [];
            var curLat = startLat;
            var curLng = startLng;

            while (remaining.length) {
                var bestIdx = 0;
                var bestDist = Infinity;
                for (var i = 0; i < remaining.length; i++) {
                    var s = remaining[i];
                    var lat = parseFloat(s.latitude);
                    var lng = parseFloat(s.longitude);
                    if (!isFinite(lat) || !isFinite(lng)) continue;
                    var d = haversineKm(curLat, curLng, lat, lng);
                    if (d < bestDist) {
                        bestDist = d;
                        bestIdx = i;
                    }
                }
                var picked = remaining.splice(bestIdx, 1)[0];
                var copy = Object.assign({}, picked);
                copy._distFromPrevKm = isFinite(bestDist) ? bestDist : null;
                ordered.push(copy);
                if (isFinite(parseFloat(copy.latitude)) && isFinite(parseFloat(copy.longitude))) {
                    curLat = parseFloat(copy.latitude);
                    curLng = parseFloat(copy.longitude);
                }
            }
            return ordered;
        }

        function focusStop(custId, lat, lng) {
            var targetZoom = Math.max(map.getZoom(), 18);
            map.flyTo([lat, lng], targetZoom, { duration: 0.65 });
            var m = markersByCustomerId[String(custId)];
            if (m) {
                setTimeout(function () { m.openPopup(); }, 350);
            }
            if (window.innerWidth < 1024) {
                mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        function highlightActiveMarker(idx) {
            activeMarkers.forEach(function (m, i) {
                var el = m && m.getElement && m.getElement();
                var pin = el ? el.querySelector('.route-pin') : null;
                if (pin) pin.classList.toggle('route-pin--active', i === idx);
            });
            document.querySelectorAll('.customer-route-row').forEach(function (row) {
                row.classList.toggle('is-active', parseInt(row.dataset.routeIndex, 10) === idx);
            });
        }

        var guidedBar      = document.getElementById('guidedRouteBar');
        var guidedStepEl   = document.getElementById('guidedStepBadge');
        var guidedAreaEl   = document.getElementById('guidedAreaBadge');
        var guidedNameEl   = document.getElementById('guidedStopName');
        var guidedMetaEl   = document.getElementById('guidedStopMeta');
        var guidedPrevBtn  = document.getElementById('guidedPrevBtn');
        var guidedNextBtn  = document.getElementById('guidedNextBtn');
        var guidedNavLink  = document.getElementById('guidedNavLink');
        var guidedExitBtn  = document.getElementById('guidedExitBtn');
        var startRouteBtn  = document.getElementById('startGuidedRouteBtn');

        function goToGuidedStop(idx) {
            if (!activeRouteStops.length) {
                alert('No mapped stops available for this route.');
                return;
            }
            guidedIdx = Math.max(0, Math.min(activeRouteStops.length - 1, idx));
            var st = activeRouteStops[guidedIdx];

            if (guidedBar) guidedBar.classList.remove('d-none');
            if (guidedStepEl) guidedStepEl.textContent = 'Stop ' + (guidedIdx + 1) + ' of ' + activeRouteStops.length;
            if (guidedAreaEl) {
                if (st.area_code) {
                    guidedAreaEl.textContent = st.area_code;
                    guidedAreaEl.title = st.area_name ? (st.area_code + ' — ' + st.area_name) : st.area_code;
                    guidedAreaEl.classList.remove('d-none');
                } else {
                    guidedAreaEl.classList.add('d-none');
                }
            }
            if (guidedNameEl) guidedNameEl.textContent = st.customer_name || '—';
            if (guidedMetaEl) {
                var parts = [];
                if (st.landmark) parts.push(st.landmark);
                if (st.amount_formatted) parts.push(st.amount_formatted);
                else if (st.balance_formatted) parts.push('Bal: ' + st.balance_formatted);
                if (st.collected_time) parts.push(st.collected_time);
                guidedMetaEl.textContent = parts.join(' · ');
            }
            if (guidedPrevBtn) guidedPrevBtn.disabled = guidedIdx === 0;
            if (guidedNextBtn) {
                guidedNextBtn.disabled = guidedIdx >= activeRouteStops.length - 1;
                guidedNextBtn.innerHTML = guidedIdx >= activeRouteStops.length - 1
                    ? 'Last Stop'
                    : 'Next <i class="bi bi-chevron-right"></i>';
            }
            if (guidedNavLink) {
                guidedNavLink.href = st.navigation_url || ('https://www.google.com/maps/dir/?api=1&destination=' + st.latitude + ',' + st.longitude);
            }

            if (activeLegLayer) {
                map.removeLayer(activeLegLayer);
                activeLegLayer = null;
            }
            var legFrom = guidedIdx > 0 ? activeRouteStops[guidedIdx - 1] : userLocationStop;
            if (legFrom && isFinite(parseFloat(legFrom.latitude)) && isFinite(parseFloat(legFrom.longitude))) {
                var legReqIdx = guidedIdx;
                activeLegLayer = L.polyline([[legFrom.latitude, legFrom.longitude], [st.latitude, st.longitude]], {
                    color: '#0f766e',
                    weight: 6,
                    opacity: 0.95
                }).addTo(map);
                if (typeof fetchOsrmRoadRoute === 'function') {
                    fetchOsrmRoadRoute([legFrom, st]).then(function (legRes) {
                        if (guidedIdx !== legReqIdx || !legRes || !legRes.coords || legRes.coords.length < 2) return;
                        if (activeLegLayer) map.removeLayer(activeLegLayer);
                        activeLegLayer = L.polyline(legRes.coords, {
                            color: '#0f766e',
                            weight: 6,
                            opacity: 0.95,
                            lineCap: 'round',
                            lineJoin: 'round'
                        }).addTo(map);
                    });
                }
            }

            highlightActiveMarker(guidedIdx);
            focusStop(st.customer_id, st.latitude, st.longitude);

            var activeRow = document.querySelector('.customer-route-row[data-route-index="' + guidedIdx + '"]');
            if (activeRow) activeRow.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }

        function exitGuidedRoute() {
            guidedIdx = -1;
            if (guidedBar) guidedBar.classList.add('d-none');
            if (activeLegLayer) { map.removeLayer(activeLegLayer); activeLegLayer = null; }
            highlightActiveMarker(-1);
            if (allLatLngs.length > 0) {
                map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
            }
        }

        startRouteBtn && startRouteBtn.addEventListener('click', function () { goToGuidedStop(0); });
        guidedPrevBtn && guidedPrevBtn.addEventListener('click', function () { goToGuidedStop(guidedIdx - 1); });
        guidedNextBtn && guidedNextBtn.addEventListener('click', function () { goToGuidedStop(guidedIdx + 1); });
        guidedExitBtn && guidedExitBtn.addEventListener('click', exitGuidedRoute);

        function buildMarkerTooltip(item, prefix, metaLine) {
            var badgeParts = [];
            if (item.area_code) badgeParts.push(escapeHtml(item.area_code));
            if (item.customer_code) badgeParts.push(escapeHtml(item.customer_code));
            return '<div class="route-pin-tooltip-body">'
                + '<div class="fw-bold text-dark">' + (prefix ? escapeHtml(prefix) + ' · ' : '') + escapeHtml(item.customer_name || '') + '</div>'
                + (badgeParts.length ? '<div class="text-muted" style="font-size:.7rem">' + badgeParts.join(' · ') + '</div>' : '')
                + (item.landmark ? '<div class="text-muted text-truncate" style="max-width:210px;font-size:.7rem">' + escapeHtml(item.landmark) + '</div>' : '')
                + (metaLine ? '<div style="font-size:.72rem;margin-top:2px">' + metaLine + '</div>' : '')
                + '</div>';
        }

        var kmEl       = document.getElementById('totalKmValue');
        var mobileKmEl = document.getElementById('mobileTotalKmValue');
        var badgeEl    = document.getElementById('distanceSourceBadge');

        function syncCustomerRoutePanelOrder(orderedStops) {
            var body = document.getElementById('customerRouteListBody');
            if (!body) return;
            var rowsByCid = {};
            body.querySelectorAll('.customer-route-row').forEach(function (row) {
                rowsByCid[String(row.dataset.custId)] = row;
            });
            orderedStops.forEach(function (stop, idx) {
                var row = rowsByCid[String(stop.customer_id)];
                if (!row) return;
                row.dataset.routeIndex = idx;
                var stepBtn = row.querySelector('.route-step-btn');
                if (stepBtn) stepBtn.dataset.routeIndex = idx;
                var badge = row.querySelector('.customer-route-badge');
                if (badge) badge.textContent = '#' + (idx + 1);
                var distEl = row.querySelector('.customer-route-dist');
                if (distEl && typeof stop._distFromPrevKm === 'number') {
                    distEl.textContent = stop._distFromPrevKm.toFixed(2) + ' km' + (idx === 0 && userLocationStop ? ' (from You)' : '');
                }
                body.appendChild(row);
            });
        }

        function syncPendingSidebarOrder(orderedPending) {
            var container = document.getElementById('pendingListBody');
            if (!container) return;
            var byCid = {};
            container.querySelectorAll('.pending-stop-item').forEach(function (el) {
                if (el.dataset.custId) byCid[String(el.dataset.custId)] = el;
            });
            orderedPending.forEach(function (cust, idx) {
                var el = byCid[String(cust.customer_id)];
                if (!el) return;
                var orderBadge = el.querySelector('.pending-order-badge');
                if (orderBadge) orderBadge.textContent = '#' + (idx + 1);
                if (userLocationStop && isFinite(parseFloat(cust.latitude)) && isFinite(parseFloat(cust.longitude))) {
                    var dFromUser = haversineKm(userLocationStop.latitude, userLocationStop.longitude, parseFloat(cust.latitude), parseFloat(cust.longitude));
                    el.dataset.distKm = dFromUser;
                    var distBadge = el.querySelector('.pending-dist-badge');
                    if (distBadge) {
                        distBadge.textContent = dFromUser.toFixed(1) + ' km away';
                        distBadge.classList.remove('d-none');
                    }
                }
                container.appendChild(el);
            });
        }

        function renderRouteMapLayers() {
            var seq = ++renderSeq;
            visitedPinsGroup.clearLayers();
            routeLineGroup.clearLayers();
            pendingLineGroup.clearLayers();
            pendingLayerGroup.clearLayers();
            pendingLineGroup.addTo(pendingLayerGroup);

            allLatLngs = [];
            activeRouteStops = [];
            activeMarkers = [];
            markersByCustomerId = {};

            if (userLocationStop) {
                allLatLngs.push([userLocationStop.latitude, userLocationStop.longitude]);
            }

            if (routeMode === 'customer') {
                // ── CUSTOMER WISE ROUTE: Your Current Location -> 1st customer -> 2nd -> ... -> last customer ──
                var orderedCustomerStops = userLocationStop
                    ? orderStopsNearestFrom(customerRoute, userLocationStop.latitude, userLocationStop.longitude)
                    : customerRoute.slice();

                if (userLocationStop) {
                    syncCustomerRoutePanelOrder(orderedCustomerStops);
                }

                orderedCustomerStops.forEach(function (stop, idx) {
                    var latLng = [stop.latitude, stop.longitude];
                    allLatLngs.push(latLng);
                    activeRouteStops.push(stop);

                    var cls = stop.collected_today
                        ? 'route-pin--collected'
                        : (stop.has_missing_amount ? 'route-pin--pending' : 'route-pin--customer');
                    var icon = L.divIcon({
                        className: '',
                        html: '<div class="route-pin ' + cls + '" style="' + (stop.has_missing_amount && !stop.collected_today ? 'background:#d97706;' : '') + '">' + (idx + 1) + '</div>',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14],
                        popupAnchor: [0, -14]
                    });

                    var popupHtml = '<div style="min-width:220px">'
                        + '<div class="fw-bold mb-1">#' + (idx + 1) + ' · <a href="' + escapeHtml(stop.profile_url) + '" class="text-decoration-none">' + escapeHtml(stop.customer_name) + '</a></div>'
                        + '<div class="small mb-1">'
                        + (stop.area_code ? '<span class="badge bg-secondary me-1">' + escapeHtml(stop.area_code) + '</span>' : '')
                        + '<span class="badge ' + (stop.collected_today ? 'bg-success' : (stop.has_missing_amount ? 'bg-warning text-dark' : (stop.is_pending ? 'bg-danger' : 'bg-secondary'))) + '">' + escapeHtml(stop.status_label || 'Route Stop') + '</span>'
                        + '</div>'
                        + (stop.phone ? '<div class="small mb-1"><i class="bi bi-telephone me-1"></i>' + escapeHtml(stop.phone) + '</div>' : '')
                        + (stop.location_text ? '<div class="small text-muted mb-1">' + escapeHtml(stop.location_text) + '</div>' : '')
                        + '<div class="small">Balance: <strong class="' + (stop.balance > 0 ? 'text-danger' : 'text-muted') + '">' + escapeHtml(stop.balance_formatted) + '</strong></div>'
                        + '<div class="d-flex gap-1 mt-2">'
                        + '<button type="button" class="btn btn-brand btn-sm py-1 route-step-btn" data-route-index="' + idx + '" data-cust-id="' + stop.customer_id + '" data-lat="' + stop.latitude + '" data-lng="' + stop.longitude + '">Start Here</button>'
                        + '<a href="' + escapeHtml(stop.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm flex-grow-1 py-1">Navigate</a>'
                        + '<button type="button" class="btn btn-outline-warning btn-sm py-1" data-pin-customer data-cust-id="' + stop.customer_id + '" data-cust-name="' + escapeHtml(stop.customer_name) + '" data-cust-lat="' + stop.latitude + '" data-cust-lng="' + stop.longitude + '" data-cust-landmark="' + escapeHtml(stop.landmark || '') + '">Pin</button>'
                        + '</div></div>';

                    var tipStatus = '<span class="' + (stop.collected_today ? 'text-success' : (stop.has_missing_amount ? 'text-warning' : (stop.is_pending ? 'text-danger' : 'text-secondary'))) + ' fw-semibold">' + escapeHtml(stop.status_label || 'Route Stop') + '</span>';
                    var tipHtml = buildMarkerTooltip(stop, '#' + (idx + 1), tipStatus + ' · Bal: <strong>' + escapeHtml(stop.balance_formatted || '') + '</strong>');
                    var marker = L.marker(latLng, { icon: icon }).addTo(visitedPinsGroup)
                        .bindPopup(popupHtml)
                        .bindTooltip(tipHtml, { direction: 'top', offset: [0, -14], opacity: 0.98, className: 'route-pin-tooltip' });
                    marker.on('click', function () {
                        if (map.getZoom() < 17) map.flyTo(latLng, 18, { duration: 0.5 });
                    });
                    activeMarkers.push(marker);
                    markersByCustomerId[String(stop.customer_id)] = marker;
                });

                var custWaypoints = (userLocationStop && orderedCustomerStops.length > 0)
                    ? [userLocationStop].concat(orderedCustomerStops)
                    : orderedCustomerStops;
                var custLatLngs = custWaypoints.filter(isValidCoordStop).map(function (s) { return [s.latitude, s.longitude]; });
                if (custLatLngs.length >= 2) {
                    createGoogleBlueRouteLayer(custLatLngs, true).addTo(routeLineGroup);
                    if (badgeEl) {
                        badgeEl.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle';
                        badgeEl.textContent = 'Calculating OSRM road route…';
                    }
                    fetchOsrmRoadRoute(custWaypoints).then(function (res) {
                        if (seq !== renderSeq) return;
                        if (res.coords.length >= 2) {
                            routeLineGroup.clearLayers();
                            createGoogleBlueRouteLayer(res.coords, false).addTo(routeLineGroup);
                            addRouteDirectionArrows(res.coords, routeLineGroup);
                        }
                        setKmDisplays((res.meters / 1000).toFixed(2) + ' km');
                        if (badgeEl) {
                            badgeEl.className = res.osrmOk
                                ? 'badge bg-primary-subtle text-primary-emphasis border border-primary-subtle'
                                : 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                            badgeEl.textContent = res.osrmOk
                                ? (userLocationStop ? 'OSRM Road Route (From You)' : 'OSRM Road Route')
                                : 'Haversine Fallback';
                        }
                    });
                }
            } else {
                // ── COLLECTION DATE ROUTE: Visited stops + Google Blue road route from You -> #1 -> #2 -> ... ──
                var visitedLatLngs = [];
                collectedStops.forEach(function (stop, idx) {
                    var latLng = [stop.latitude, stop.longitude];
                    allLatLngs.push(latLng);
                    visitedLatLngs.push(latLng);
                    activeRouteStops.push(stop);

                    var icon = L.divIcon({
                        className: '',
                        html: '<div class="route-pin route-pin--collected">' + (idx + 1) + '</div>',
                        iconSize: [28, 28],
                        iconAnchor: [14, 14],
                        popupAnchor: [0, -14]
                    });

                    var punc = stop.punctuality || {};
                    var prevLine = stop.previous_time
                        ? '<div class="small text-muted">Previous Visit: <strong>' + escapeHtml(stop.previous_time) + '</strong></div>'
                        : '<div class="small text-muted">Previous Visit: <strong>—</strong></div>';
                    var srcLabel = stop.location_source === 'entry'
                        ? '<span class="badge bg-info-subtle text-info-emphasis ms-1" style="font-size:.62rem">Entry GPS</span>'
                        : '';

                    var popupHtml = '<div style="min-width:220px">'
                        + '<div class="fw-bold mb-1">#' + (idx + 1) + ' · <a href="' + escapeHtml(stop.profile_url) + '" class="text-decoration-none">' + escapeHtml(stop.customer_name) + '</a>' + srcLabel + '</div>'
                        + (stop.landmark ? '<div class="small text-muted mb-1">' + escapeHtml(stop.landmark) + '</div>' : '')
                        + '<div class="small">Amount Collected: <strong class="text-success">' + escapeHtml(stop.amount_formatted) + '</strong></div>'
                        + '<div class="small">Collection Time: <strong>' + escapeHtml(stop.collected_time) + '</strong></div>'
                        + prevLine
                        + (punc.label ? '<div class="mt-1"><span class="badge ' + escapeHtml(punc.badge_class || 'bg-secondary') + '">' + escapeHtml(punc.label) + '</span></div>' : '')
                        + '<div class="d-flex gap-1 mt-2">'
                        + '<button type="button" class="btn btn-brand btn-sm py-1 route-step-btn" data-route-index="' + idx + '" data-cust-id="' + stop.customer_id + '" data-lat="' + stop.latitude + '" data-lng="' + stop.longitude + '">Focus</button>'
                        + '<a href="' + escapeHtml(stop.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm flex-grow-1 py-1">Navigate</a>'
                        + '<button type="button" class="btn btn-outline-warning btn-sm py-1" data-pin-customer data-cust-id="' + stop.customer_id + '" data-cust-name="' + escapeHtml(stop.customer_name) + '" data-cust-lat="' + stop.latitude + '" data-cust-lng="' + stop.longitude + '" data-cust-landmark="' + escapeHtml(stop.landmark || '') + '">Pin</button>'
                        + '</div></div>';

                    var tipHtml = buildMarkerTooltip(stop, '#' + (idx + 1), '<span class="text-success fw-semibold">' + escapeHtml(stop.amount_formatted || '') + '</span>' + (stop.collected_time ? ' · ' + escapeHtml(stop.collected_time) : ''));
                    var marker = L.marker(latLng, { icon: icon }).addTo(visitedPinsGroup)
                        .bindPopup(popupHtml)
                        .bindTooltip(tipHtml, { direction: 'top', offset: [0, -14], opacity: 0.98, className: 'route-pin-tooltip' });
                    marker.on('click', function () {
                        if (map.getZoom() < 17) map.flyTo(latLng, 18, { duration: 0.5 });
                    });
                    activeMarkers.push(marker);
                    markersByCustomerId[String(stop.customer_id)] = marker;
                });

                // Pending stops ordered from current GPS ("You") -> 1st customer -> 2nd -> ...
                // Only red pins are plotted when the user explicitly toggles "Pending: On" —
                // NO second route line is drawn, keeping the visited path crystal clear.
                var orderedPending = userLocationStop
                    ? orderStopsNearestFrom(pendingMarkers, userLocationStop.latitude, userLocationStop.longitude)
                    : pendingMarkers.slice();

                if (userLocationStop) {
                    syncPendingSidebarOrder(orderedPending);
                }

                var pendingRouteStops = [];
                if (showPendingPins) {
                    pendingRouteStops = orderedPending.slice();

                    orderedPending.forEach(function (cust, pIdx) {
                        var latLng = [cust.latitude, cust.longitude];
                        allLatLngs.push(latLng);
                        var routeIdx = activeRouteStops.length;
                        activeRouteStops.push(cust);

                        var pinNum = userLocationStop ? (pIdx + 1) : (cust.pending_order || (pIdx + 1));
                        var icon = L.divIcon({
                            className: '',
                            html: '<div class="route-pin route-pin--pending">' + pinNum + '</div>',
                            iconSize: [22, 22],
                            iconAnchor: [11, 11],
                            popupAnchor: [0, -12]
                        });

                        var popupHtml = '<div style="min-width:215px">'
                            + '<div class="fw-bold mb-1">#' + pinNum + ' · <a href="' + escapeHtml(cust.profile_url) + '" class="text-decoration-none">' + escapeHtml(cust.customer_name) + '</a></div>'
                            + '<div class="mb-1"><span class="badge bg-danger">Pending Today</span>' + (cust.area_code ? ' <span class="badge bg-secondary">' + escapeHtml(cust.area_code) + '</span>' : '') + '</div>'
                            + (cust.landmark ? '<div class="small text-muted mb-1">' + escapeHtml(cust.landmark) + '</div>' : '')
                            + '<div class="small">Balance Due: <strong class="text-danger">' + escapeHtml(cust.balance_formatted) + '</strong></div>'
                            + '<div class="d-flex gap-1 mt-2">'
                            + '<button type="button" class="btn btn-brand btn-sm py-1 route-step-btn" data-route-index="' + routeIdx + '" data-cust-id="' + cust.customer_id + '" data-lat="' + cust.latitude + '" data-lng="' + cust.longitude + '">Focus</button>'
                            + '<a href="' + escapeHtml(cust.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm flex-grow-1 py-1">Navigate</a>'
                            + '<button type="button" class="btn btn-outline-warning btn-sm py-1" data-pin-customer data-cust-id="' + cust.customer_id + '" data-cust-name="' + escapeHtml(cust.customer_name) + '" data-cust-lat="' + cust.latitude + '" data-cust-lng="' + cust.longitude + '" data-cust-landmark="' + escapeHtml(cust.landmark || '') + '">Pin</button>'
                            + '</div></div>';

                        var tipHtml = buildMarkerTooltip(cust, '#' + pinNum, '<span class="text-danger fw-semibold">Pending</span> · Due: <strong>' + escapeHtml(cust.balance_formatted || '') + '</strong>');
                        var marker = L.marker(latLng, { icon: icon }).addTo(pendingLayerGroup)
                            .bindPopup(popupHtml)
                            .bindTooltip(tipHtml, { direction: 'top', offset: [0, -12], opacity: 0.98, className: 'route-pin-tooltip' });
                        marker.on('click', function () {
                            if (map.getZoom() < 17) map.flyTo(latLng, 18, { duration: 0.5 });
                        });
                        activeMarkers.push(marker);
                        if (!markersByCustomerId[String(cust.customer_id)]) {
                            markersByCustomerId[String(cust.customer_id)] = marker;
                        }
                    });
                }

                // ONE single continuous route line: Your Current Location -> #1 -> #2 -> #3 -> ... -> #N
                var visitedSourceStops = (userLocationStop && collectedStops.length >= 1)
                    ? [userLocationStop].concat(collectedStops)
                    : collectedStops;
                var visitedValidCoords = visitedSourceStops.filter(isValidCoordStop).map(function (s) {
                    return [s.latitude, s.longitude];
                });
                var hasVisitedRoute = visitedValidCoords.length >= 2;

                if (hasVisitedRoute) {
                    createGoogleBlueRouteLayer(visitedValidCoords, true).addTo(routeLineGroup);
                    if (badgeEl) {
                        badgeEl.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle';
                        badgeEl.textContent = 'Linking OSRM road route…';
                    }
                } else if (badgeEl) {
                    badgeEl.className = 'badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle';
                    badgeEl.textContent = 'Need 2+ mapped stops';
                }

                var visitedPromise = hasVisitedRoute
                    ? fetchOsrmRoadRoute(visitedSourceStops, function (offset, legs) {
                        var legShift = (visitedSourceStops.length > collectedStops.length) ? -1 : 0;
                        legs.forEach(function (leg, legIdx) {
                            var globalLegIdx = offset + legIdx + legShift;
                            if (globalLegIdx < 0) return;
                            var legKm = (leg.distance / 1000).toFixed(2);
                            var cell = document.querySelector('[data-leg-cell="' + globalLegIdx + '"]');
                            if (cell) {
                                cell.dataset.sortVal = legKm;
                                cell.innerHTML = '<span class="fw-semibold">' + legKm + ' km</span>';
                            }
                            var mCell = document.querySelector('[data-leg-mobile-cell="' + globalLegIdx + '"]');
                            if (mCell) {
                                mCell.innerHTML = '<strong>' + legKm + ' km</strong> from prev';
                            }
                        });
                    }).then(function (res) {
                        if (seq !== renderSeq) return null;
                        if (res.coords.length >= 2) {
                            routeLineGroup.clearLayers();
                            createGoogleBlueRouteLayer(res.coords, false).addTo(routeLineGroup);
                            addRouteDirectionArrows(res.coords, routeLineGroup);
                        }
                        setKmDisplays((res.meters / 1000).toFixed(2) + ' km');
                        return res;
                    })
                    : Promise.resolve(null);

                visitedPromise.then(function (vRes) {
                    if (seq !== renderSeq || !badgeEl) return;
                    if (vRes && hasVisitedRoute) {
                        badgeEl.className = vRes.osrmOk
                            ? 'badge bg-primary-subtle text-primary-emphasis border border-primary-subtle'
                            : 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                        badgeEl.textContent = vRes.osrmOk
                            ? (userLocationStop ? 'OSRM Road Route (From You)' : 'OSRM Road Route')
                            : 'Haversine Fallback';
                    }
                });
            }
        }

        var togglePendingBtn = document.getElementById('togglePendingPinsBtn');
        togglePendingBtn && togglePendingBtn.addEventListener('click', function () {
            showPendingPins = !showPendingPins;
            if (showPendingPins) pendingLayerGroup.addTo(map);
            else map.removeLayer(pendingLayerGroup);
            togglePendingBtn.innerHTML = '<span class="route-legend-dot me-1" style="background:#dc2626"></span>Pending: ' + (showPendingPins ? 'On' : 'Off');
            renderRouteMapLayers();
            if (allLatLngs.length > 0 && guidedIdx < 0) {
                map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
            }
        });

        var fitRouteBtn = document.getElementById('fitRouteBoundsBtn');
        fitRouteBtn && fitRouteBtn.addEventListener('click', function () {
            if (allLatLngs.length > 0) {
                map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 17 });
            }
        });

        document.addEventListener('click', function (e) {
            var stepBtn = e.target.closest('.route-step-btn');
            if (stepBtn) {
                var rIdx = parseInt(stepBtn.dataset.routeIndex, 10);
                if (isNaN(rIdx) && stepBtn.dataset.custId) {
                    var targetCid = String(stepBtn.dataset.custId);
                    for (var si = 0; si < activeRouteStops.length; si++) {
                        if (String(activeRouteStops[si].customer_id) === targetCid) {
                            rIdx = si;
                            break;
                        }
                    }
                }
                if (!isNaN(rIdx)) {
                    goToGuidedStop(rIdx);
                    return;
                }
            }
            var zBtn = e.target.closest('.route-zoom-btn');
            if (!zBtn) return;
            var lat = parseFloat(zBtn.dataset.lat);
            var lng = parseFloat(zBtn.dataset.lng);
            if (!isNaN(lat) && !isNaN(lng)) {
                focusStop(zBtn.dataset.custId, lat, lng);
            }
        });

        if (allLatLngs.length > 0) {
            map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
        }

        // 4. Live GPS Auto-Center ("You are here" pulsing dot) + Floating Locate button
        function showLiveDotAndMaybeCenter(flyToUser, showError) {
            if (!navigator.geolocation) {
                if (showError) alert('Geolocation is not supported by your browser.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (pos) {
                var uLat = pos.coords.latitude;
                var uLng = pos.coords.longitude;
                var dotIcon = L.divIcon({
                    className: '',
                    html: '<div class="gps-live-dot" title="You are here"></div>',
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });
                if (liveUserDot) {
                    liveUserDot.setLatLng([uLat, uLng]);
                } else {
                    liveUserDot = L.marker([uLat, uLng], { icon: dotIcon }).addTo(map).bindPopup('<strong>Start: Your Location</strong><br><span class="small text-muted">Live GPS origin</span>');
                }
                userLocationStop = {
                    customer_id: 'you',
                    customer_name: 'Your Current Location',
                    latitude: uLat,
                    longitude: uLng,
                    is_user_origin: true
                };
                renderRouteMapLayers();
                if (flyToUser) {
                    map.flyTo([uLat, uLng], 15, { duration: 0.7 });
                } else if (allLatLngs.length > 0 && guidedIdx < 0) {
                    map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
                }
                hydratePendingDistances(uLat, uLng, true);
            }, function () {
                if (showError) alert('Unable to access GPS. Please allow location access on your browser.');
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });
        }

        var locateBtn = document.getElementById('routeMapLocateBtn');
        locateBtn && locateBtn.addEventListener('click', function () {
            showLiveDotAndMaybeCenter(true, true);
        });

        // 5. Floating Map Search Bar (Nominatim)
        var sInp = document.getElementById('routeMapSearchInput');
        var sBtn = document.getElementById('routeMapSearchBtn');
        var sRes = document.getElementById('routeMapSearchResults');
        function runRouteSearch() {
            var q = (sInp && sInp.value || '').trim();
            if (!q) return;
            sRes.innerHTML = '<div class="list-group-item small text-muted">Searching…</div>';
            sRes.classList.remove('d-none');
            fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (items) {
                    sRes.innerHTML = '';
                    if (!items || !items.length) {
                        sRes.innerHTML = '<div class="list-group-item small text-muted">No places found.</div>';
                        return;
                    }
                    items.forEach(function (item) {
                        var b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'list-group-item list-group-item-action small text-start';
                        b.textContent = item.display_name;
                        b.addEventListener('click', function () {
                            map.flyTo([parseFloat(item.lat), parseFloat(item.lon)], 18, { duration: 0.65 });
                            sRes.classList.add('d-none');
                        });
                        sRes.appendChild(b);
                    });
                })
                .catch(function () {
                    sRes.innerHTML = '<div class="list-group-item small text-danger">Search unavailable.</div>';
                });
        }
        sBtn && sBtn.addEventListener('click', runRouteSearch);
        sInp && sInp.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); runRouteSearch(); }
        });
        document.addEventListener('click', function (e) {
            if (sRes && !sRes.contains(e.target) && e.target !== sInp && e.target !== sBtn) {
                sRes.classList.add('d-none');
            }
        });

        // 6. Pending Stops "Nearest First" GPS sorting
        function hydratePendingDistances(uLat, uLng, sortRows) {
            var container = document.getElementById('pendingListBody');
            if (!container) return;
            var items = Array.from(container.querySelectorAll('.pending-stop-item'));
            items.forEach(function (el) {
                var lat = parseFloat(el.dataset.lat);
                var lng = parseFloat(el.dataset.lng);
                var dist = (!isNaN(lat) && !isNaN(lng)) ? haversineKm(uLat, uLng, lat, lng) : 99999;
                el.dataset.distKm = dist;
                var badge = el.querySelector('.pending-dist-badge');
                if (badge && dist < 99990) {
                    badge.textContent = dist.toFixed(1) + ' km away';
                    badge.classList.remove('d-none');
                }
            });
            if (sortRows) {
                items.sort(function (a, b) {
                    return parseFloat(a.dataset.distKm || 99999) - parseFloat(b.dataset.distKm || 99999);
                });
                items.forEach(function (el) { container.appendChild(el); });
            }
        }

        var nearestPendingBtn = document.getElementById('pendingNearestBtn');
        nearestPendingBtn && nearestPendingBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (pos) {
                hydratePendingDistances(pos.coords.latitude, pos.coords.longitude, true);
                nearestPendingBtn.classList.remove('btn-pill--brand');
                nearestPendingBtn.classList.add('btn-pill--green');
            }, function () {
                alert('Unable to retrieve GPS location.');
            }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 });
        });

        // 7. Draw road-following route via OSRM (smaller chunks + per-chunk resilience)
        function setKmDisplays(kmText) {
            if (kmEl) kmEl.textContent = kmText;
            if (mobileKmEl) mobileKmEl.textContent = kmText;
        }

        function isValidCoordStop(s) {
            var lat = parseFloat(s && s.latitude);
            var lng = parseFloat(s && s.longitude);
            return isFinite(lat) && isFinite(lng)
                && Math.abs(lat) <= 90 && Math.abs(lng) <= 180
                && !(Math.abs(lat) < 0.001 && Math.abs(lng) < 0.001);
        }

        function fetchOsrmRoadRoute(stops, onChunkLegs) {
            var valid = (stops || []).filter(isValidCoordStop);
            if (valid.length < 2) {
                return Promise.resolve({ coords: [], meters: 0, osrmOk: false });
            }

            var CHUNK_SIZE = 25;
            var chunks = [];
            for (var start = 0; start < valid.length - 1; start += (CHUNK_SIZE - 1)) {
                var slice = valid.slice(start, start + CHUNK_SIZE);
                if (slice.length >= 2) chunks.push({ offset: start, stops: slice });
            }

            var combinedCoords = [];
            var totalMeters = 0;
            var osrmChunks = 0;

            return chunks.reduce(function (chain, chunk) {
                return chain.then(function () {
                    var distinct = {};
                    chunk.stops.forEach(function (s) {
                        distinct[Number(s.latitude).toFixed(5) + ',' + Number(s.longitude).toFixed(5)] = true;
                    });
                    if (Object.keys(distinct).length < 2) {
                        var singlePts = chunk.stops.map(function (s) { return [Number(s.latitude), Number(s.longitude)]; });
                        if (combinedCoords.length > 0 && singlePts.length > 0) singlePts.shift();
                        combinedCoords = combinedCoords.concat(singlePts);
                        return;
                    }

                    var coordsParam = chunk.stops.map(function (s) {
                        return Number(s.longitude) + ',' + Number(s.latitude);
                    }).join(';');
                    var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + coordsParam + '?overview=full&geometries=geojson';

                    return fetch(osrmUrl)
                        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                        .then(function (data) {
                            if (!data || data.code !== 'Ok' || !data.routes || !data.routes.length) {
                                throw new Error('OSRM returned no route');
                            }
                            var route = data.routes[0];
                            osrmChunks++;
                            totalMeters += (route.distance || 0);
                            if (route.geometry && Array.isArray(route.geometry.coordinates)) {
                                var pts = route.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
                                if (combinedCoords.length > 0 && pts.length > 0) pts.shift();
                                combinedCoords = combinedCoords.concat(pts);
                            }
                            if (typeof onChunkLegs === 'function' && Array.isArray(route.legs)) {
                                onChunkLegs(chunk.offset, route.legs);
                            }
                        })
                        .catch(function () {
                            var fallbackPts = chunk.stops.map(function (s) { return [Number(s.latitude), Number(s.longitude)]; });
                            for (var i = 1; i < chunk.stops.length; i++) {
                                totalMeters += haversineKm(
                                    chunk.stops[i - 1].latitude,
                                    chunk.stops[i - 1].longitude,
                                    chunk.stops[i].latitude,
                                    chunk.stops[i].longitude
                                ) * 1000;
                            }
                            if (combinedCoords.length > 0 && fallbackPts.length > 0) fallbackPts.shift();
                            combinedCoords = combinedCoords.concat(fallbackPts);
                        });
                });
            }, Promise.resolve()).then(function () {
                return { coords: combinedCoords, meters: totalMeters, osrmOk: osrmChunks > 0 };
            });
        }

        renderRouteMapLayers();
        if (allLatLngs.length > 0) {
            map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
        }

        // Auto-center on live GPS when no route markers exist, else plot dot and route from You
        showLiveDotAndMaybeCenter(allLatLngs.length === 0, false);

        setTimeout(function () { map.invalidateSize(); }, 180);
        window.addEventListener('resize', function () { map.invalidateSize(); });
    }

    // ── Status filter chips, Downloads & Share Report helpers ───────────
    function initRouteExportAndShare() {
        var filterBar = document.getElementById('customerStatusFilterBar');
        if (filterBar && filterBar.dataset.bound) return;
        if (filterBar) filterBar.dataset.bound = '1';

        var pdfBtn   = document.getElementById('routePdfExportBtn');
        var excelBtn = document.getElementById('routeExcelExportBtn');
        if (!pdfBtn && !excelBtn) return;

        var mode          = @json($routeMode);
        var reportDate    = @json($report['date']);
        var areaId        = @json(request('area_id'));
        var statusFilter  = @json($statusFilter ?? 'all');
        var timelineRows  = @json($report['timeline']);
        var customerRows  = @json($report['customer_route']);
        var pageShareBase = @json(route('reports.today-collections'));

        function buildQueryUrl(baseUrl) {
            var u = new URL(baseUrl, window.location.origin);
            u.searchParams.set('date', reportDate);
            u.searchParams.set('route_mode', mode);
            if (areaId) u.searchParams.set('area_id', areaId);
            if (mode === 'customer' && statusFilter && statusFilter !== 'all') {
                u.searchParams.set('status', statusFilter);
            }
            return u.toString();
        }

        function syncExportUrls() {
            if (pdfBtn && pdfBtn.dataset.baseUrl) {
                pdfBtn.href = buildQueryUrl(pdfBtn.dataset.baseUrl);
            }
            if (excelBtn && excelBtn.dataset.baseUrl) {
                excelBtn.href = buildQueryUrl(excelBtn.dataset.baseUrl);
            }
        }

        function getFilteredRows() {
            if (mode !== 'customer') return timelineRows || [];
            var all = customerRows || [];
            if (!statusFilter || statusFilter === 'all') return all;
            return all.filter(function (row) {
                if (statusFilter === 'paid') return !!row.collected_today;
                if (statusFilter === 'pending') return !!row.is_pending && !row.has_missing_amount;
                if (statusFilter === 'missing') return !!row.has_missing_amount;
                if (statusFilter === 'settled') return !row.collected_today && !row.is_pending && !row.has_missing_amount;
                if (statusFilter === 'mapped') return !!row.has_location;
                if (statusFilter === 'unmapped') return !row.has_location;
                return true;
            });
        }

        function buildShareText(maxRows) {
            var rows = getFilteredRows();
            var title = mode === 'customer' ? 'Customer Wise Route Report' : 'Collection Date Route Report';
            var reportUrl = buildQueryUrl(pageShareBase);
            var pdfUrl = pdfBtn ? pdfBtn.href : buildQueryUrl(@json(route('reports.today-collections.pdf')));
            var header = [
                title + ' (' + reportDate + ')',
                mode === 'customer' && statusFilter !== 'all' ? ('Filter: ' + statusFilter.toUpperCase()) : null,
                'Total records: ' + rows.length,
                'Report: ' + reportUrl,
                'PDF: ' + pdfUrl,
                '---'
            ].filter(Boolean);

            var limit = maxRows ? Math.min(rows.length, maxRows) : rows.length;
            var lines = [];
            for (var i = 0; i < limit; i++) {
                var r = rows[i];
                var areaTxt = [r.area_code, r.area_name].filter(Boolean).join(' - ');
                var statusTxt = mode === 'customer' ? (r.status_label || '') : ('Visited ' + (r.collected_time || ''));
                var amountTxt = mode === 'customer'
                    ? ('Bal: ' + (r.balance_formatted || '0.00'))
                    : ('Paid: ' + (r.amount_formatted || '0.00'));
                var item = [
                    (i + 1) + '. ' + (r.customer_name || '') + (r.customer_code ? ' (' + r.customer_code + ')' : ''),
                    r.phone ? ('Mob: ' + r.phone) : null,
                    areaTxt ? ('Area: ' + areaTxt) : null,
                    r.location_text ? ('Addr: ' + r.location_text) : null,
                    statusTxt ? ('Status: ' + statusTxt + ' | ' + amountTxt) : amountTxt,
                    r.navigation_url ? ('Map: ' + r.navigation_url) : 'Map: No GPS saved'
                ].filter(Boolean).join('\n');
                lines.push(item);
            }

            if (rows.length > limit) {
                lines.push('...and ' + (rows.length - limit) + ' more. Open the PDF or report link above for the full list.');
            }

            return header.concat(lines).join('\n\n');
        }

        function showShareToast(msg) {
            if (typeof window.showToast === 'function') {
                window.showToast(msg, 'success');
                return;
            }
            var btn = document.getElementById('routeShareMenuBtn');
            if (!btn) { alert(msg); return; }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i>' + escapeHtml(msg);
            setTimeout(function () { btn.innerHTML = orig; }, 1800);
        }

        function copyTextFallback(text, successMsg) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    showShareToast(successMsg);
                }).catch(function () {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    showShareToast(successMsg);
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                showShareToast(successMsg);
            }
        }

        if (filterBar) {
            filterBar.querySelectorAll('.customer-status-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    statusFilter = chip.dataset.statusFilter || 'all';
                    filterBar.querySelectorAll('.customer-status-chip').forEach(function (c) {
                        var activeCls = c.dataset.activeCls || 'btn-brand';
                        c.classList.remove(activeCls);
                        c.classList.add('btn-soft');
                    });
                    chip.classList.remove('btn-soft');
                    chip.classList.add(chip.dataset.activeCls || 'btn-brand');

                    var visibleCount = 0;
                    document.querySelectorAll('#customerRouteListBody .customer-route-row').forEach(function (row) {
                        var show = true;
                        if (statusFilter === 'paid') show = row.dataset.paid === '1';
                        else if (statusFilter === 'pending') show = row.dataset.pending === '1';
                        else if (statusFilter === 'missing') show = row.dataset.missing === '1';
                        else if (statusFilter === 'settled') show = row.dataset.settled === '1';
                        else if (statusFilter === 'unmapped') show = row.dataset.hasLocation === '0';
                        else if (statusFilter === 'mapped') show = row.dataset.hasLocation === '1';
                        row.classList.toggle('d-none', !show);
                        if (show) visibleCount++;
                    });
                    var countBadge = document.getElementById('customerRouteVisibleCount');
                    if (countBadge) countBadge.textContent = visibleCount;
                    syncExportUrls();
                });
            });
        }

        var copyTextBtn = document.getElementById('copyRouteTextBtn');
        copyTextBtn && copyTextBtn.addEventListener('click', function () {
            copyTextFallback(buildShareText(0), 'Copied!');
        });

        var copyLinkBtn = document.getElementById('copyRouteLinkBtn');
        copyLinkBtn && copyLinkBtn.addEventListener('click', function () {
            copyTextFallback(buildQueryUrl(pageShareBase), 'Link copied!');
        });

        var waBtn = document.getElementById('shareRouteWhatsappBtn');
        waBtn && waBtn.addEventListener('click', function () {
            var text = buildShareText(12);
            window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener');
        });

        var nativeBtn = document.getElementById('shareRouteNativeBtn');
        nativeBtn && nativeBtn.addEventListener('click', function () {
            var pdfUrl = pdfBtn ? pdfBtn.href : buildQueryUrl(@json(route('reports.today-collections.pdf')));
            var shareTitle = (mode === 'customer' ? 'Customer Wise Route' : 'Collection Route') + ' (' + reportDate + ')';
            var shareBody = buildShareText(10);

            if (navigator.share) {
                fetch(pdfUrl, { credentials: 'same-origin' })
                    .then(function (res) { return res.ok ? res.blob() : Promise.reject(res); })
                    .then(function (blob) {
                        var fileName = (mode === 'customer' ? 'customer-route-' : 'collection-route-') + reportDate + '.pdf';
                        var file = new File([blob], fileName, { type: 'application/pdf' });
                        if (navigator.canShare && navigator.canShare({ files: [file] })) {
                            return navigator.share({ title: shareTitle, text: shareTitle, files: [file] });
                        }
                        return navigator.share({ title: shareTitle, text: shareBody, url: buildQueryUrl(pageShareBase) });
                    })
                    .catch(function (err) {
                        if (err && err.name === 'AbortError') return;
                        navigator.share({ title: shareTitle, text: shareBody, url: buildQueryUrl(pageShareBase) }).catch(function () {});
                    });
            } else {
                copyTextFallback(buildShareText(0), 'Copied!');
            }
        });

        syncExportUrls();
    }

    initRouteExportAndShare();
    loadLeaflet(initRouteMap);
})();
</script>
@endpush
