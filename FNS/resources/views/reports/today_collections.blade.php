@extends('layouts.app')
@section('title', "Today's Collection & Route Report")

@section('content')

@php
    $selectedCarbon = \Carbon\Carbon::parse($report['date']);
    $prevDateStr    = $selectedCarbon->copy()->subDay()->toDateString();
    $nextDateStr    = $selectedCarbon->copy()->addDay()->toDateString();
    $todayStr       = today()->toDateString();
@endphp

<x-page-header title="Today's Collection & Route Report" subtitle="Chronological visit route, punctuality & travel distance" icon="bi-geo-alt-fill">
    <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
        <i class="bi bi-cash-coin me-1"></i> Daily Collection
    </a>
    <a href="{{ route('reports.index') }}" class="btn btn-soft btn-sm">
        <x-lucide name="bar-chart-2" size="15" class="me-1" /> Period Reports
    </a>
</x-page-header>

{{-- ── Sticky Date Strip & Filter Bar ────────────────────────────────────── --}}
<form method="GET" action="{{ route('reports.today-collections') }}" id="todayRouteFilterForm" class="khata-filter-area mb-3">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-1 flex-grow-1 flex-sm-grow-0">
            <a href="{{ route('reports.today-collections', array_filter(['date' => $prevDateStr, 'area_id' => request('area_id')])) }}"
               class="btn btn-soft btn-sm px-2" title="Previous Day (-1)">
                <x-lucide name="chevron-left" size="17" />
            </a>
            <input type="date" id="routeDateInput" name="date" value="{{ $report['date'] }}"
                   class="form-control form-control-sm" style="max-width:155px"
                   onchange="document.getElementById('todayRouteFilterForm').requestSubmit()">
            <a href="{{ route('reports.today-collections', array_filter(['date' => $nextDateStr, 'area_id' => request('area_id')])) }}"
               class="btn btn-soft btn-sm px-2" title="Next Day (+1)">
                <x-lucide name="chevron-right" size="17" />
            </a>
            @if($report['date'] !== $todayStr)
                <a href="{{ route('reports.today-collections', array_filter(['area_id' => request('area_id')])) }}"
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
                    {{ count($report['mapped_stops']) >= 2 ? 'Calculating OSRM route…' : 'Haversine (need 2+ mapped stops)' }}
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
                <span class="fw-semibold">Collection Route Map</span>
                <span class="text-muted small">({{ $selectedCarbon->format('d M Y') }})</span>
            </div>
            <div class="d-flex align-items-center gap-2 small flex-wrap">
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#16a34a"></span> Collected (1, 2, 3…)
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#dc2626"></span> Pending
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#2563eb"></span> You
                </span>
                <button type="button" id="toggleFullRouteBtn" class="btn btn-brand btn-sm py-0 px-2" style="font-size:.72rem" title="Link route from first to last customer">
                    <i class="bi bi-diagram-3 me-1"></i>Route Link: On
                </button>
                <button type="button" id="fitRouteBoundsBtn" class="btn btn-soft btn-sm py-0 px-2" style="font-size:.72rem" title="Zoom to fit all customers">
                    <i class="bi bi-arrows-fullscreen me-1"></i>Fit All
                </button>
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

    {{-- Right (40%): Visit Timeline + Pending Stops ("Nearest First") --}}
    <div class="d-flex flex-column gap-3">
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
                                                <span class="area-badge" style="font-size:.6rem;padding:.1rem .35rem">{{ $stop['area_code'] }}</span>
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
                                                    <span class="area-badge" style="font-size:.58rem;padding:.08rem .3rem">{{ $stop['area_code'] }}</span>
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
                                                       class="btn-pill btn-pill--blue" style="height:24px;padding:0 .5rem;font-size:.66rem">
                                                        <x-lucide name="navigation" size="12" /> Nav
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
                         data-lat="{{ $pm['latitude'] }}"
                         data-lng="{{ $pm['longitude'] }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    @if($pm['area_code'])
                                        <span class="area-badge" style="font-size:.58rem;padding:.08rem .32rem">{{ $pm['area_code'] }}</span>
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
        font-size: 12px;
        width: 28px;
        height: 28px;
    }
    .route-pin--pending {
        background: #dc2626;
        width: 18px;
        height: 18px;
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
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

        var collectedStops = @json($report['mapped_stops']);
        var pendingMarkers = @json($report['pending_markers']);
        var phpFallbackKm  = @json($report['total_distance_km']);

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
        var routeLatLngs = [];
        var markersByCustomerId = {};
        var collectedRouteLayer = null;
        var fullRouteLayer = null;
        var showFullRoute = true;
        var liveUserDot = null;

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

        // 1. Plot Green numbered markers for collected customers in chronological order
        collectedStops.forEach(function (stop, idx) {
            var latLng = [stop.latitude, stop.longitude];
            allLatLngs.push(latLng);
            routeLatLngs.push(latLng);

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

            var popupHtml = '<div style="min-width:220px">'
                + '<div class="fw-bold mb-1">#' + (idx + 1) + ' · <a href="' + escapeHtml(stop.profile_url) + '" class="text-decoration-none">' + escapeHtml(stop.customer_name) + '</a></div>'
                + (stop.landmark ? '<div class="small text-muted mb-1">' + escapeHtml(stop.landmark) + '</div>' : '')
                + '<div class="small">Amount Collected: <strong class="text-success">' + escapeHtml(stop.amount_formatted) + '</strong></div>'
                + '<div class="small">Collection Time: <strong>' + escapeHtml(stop.collected_time) + '</strong></div>'
                + prevLine
                + (punc.label ? '<div class="mt-1"><span class="badge ' + escapeHtml(punc.badge_class || 'bg-secondary') + '">' + escapeHtml(punc.label) + '</span></div>' : '')
                + '<div class="d-flex gap-1 mt-2">'
                + '<a href="' + escapeHtml(stop.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm flex-grow-1 py-1">Navigate</a>'
                + '<button type="button" class="btn btn-outline-warning btn-sm py-1" data-pin-customer data-cust-id="' + stop.customer_id + '" data-cust-name="' + escapeHtml(stop.customer_name) + '" data-cust-lat="' + stop.latitude + '" data-cust-lng="' + stop.longitude + '" data-cust-landmark="' + escapeHtml(stop.landmark || '') + '">Change Pin</button>'
                + '</div></div>';

            var marker = L.marker(latLng, { icon: icon }).addTo(map).bindPopup(popupHtml);
            marker.on('click', function () {
                if (map.getZoom() < 17) map.flyTo(latLng, 18, { duration: 0.5 });
            });
            markersByCustomerId[String(stop.customer_id)] = marker;
        });

        // 2. Draw polyline connecting collected stops in chronological visit order
        if (routeLatLngs.length >= 2) {
            collectedRouteLayer = L.polyline(routeLatLngs, {
                color: '#16a34a',
                weight: 4,
                opacity: 0.88
            }).addTo(map);
        }

        // 3. Plot Red markers for pending mapped customers
        pendingMarkers.forEach(function (cust) {
            var latLng = [cust.latitude, cust.longitude];
            allLatLngs.push(latLng);

            var icon = L.divIcon({
                className: '',
                html: '<div class="route-pin route-pin--pending"></div>',
                iconSize: [18, 18],
                iconAnchor: [9, 9],
                popupAnchor: [0, -10]
            });

            var popupHtml = '<div style="min-width:215px">'
                + '<div class="fw-bold mb-1"><a href="' + escapeHtml(cust.profile_url) + '" class="text-decoration-none">' + escapeHtml(cust.customer_name) + '</a></div>'
                + '<div class="mb-1"><span class="badge bg-danger">Pending Today</span></div>'
                + (cust.landmark ? '<div class="small text-muted mb-1">' + escapeHtml(cust.landmark) + '</div>' : '')
                + '<div class="small">Balance Due: <strong class="text-danger">' + escapeHtml(cust.balance_formatted) + '</strong></div>'
                + '<div class="d-flex gap-1 mt-2">'
                + '<a href="' + escapeHtml(cust.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm flex-grow-1 py-1">Navigate</a>'
                + '<button type="button" class="btn btn-outline-warning btn-sm py-1" data-pin-customer data-cust-id="' + cust.customer_id + '" data-cust-name="' + escapeHtml(cust.customer_name) + '" data-cust-lat="' + cust.latitude + '" data-cust-lng="' + cust.longitude + '" data-cust-landmark="' + escapeHtml(cust.landmark || '') + '">Change Pin</button>'
                + '</div></div>';

            var marker = L.marker(latLng, { icon: icon }).addTo(map).bindPopup(popupHtml);
            marker.on('click', function () {
                if (map.getZoom() < 17) map.flyTo(latLng, 18, { duration: 0.5 });
            });
            markersByCustomerId[String(cust.customer_id)] = marker;
        });

        // 3b. Link first customer -> ... -> last customer along local nearest-neighbor path
        (function buildFullRouteLink() {
            var orderedPoints = routeLatLngs.slice();
            var remaining = pendingMarkers.map(function (c) { return [c.latitude, c.longitude]; });
            if (orderedPoints.length === 0 && remaining.length > 0) {
                orderedPoints.push(remaining.shift());
            }
            while (remaining.length > 0) {
                var cur = orderedPoints[orderedPoints.length - 1];
                var bestIdx = 0;
                var bestDist = Infinity;
                for (var i = 0; i < remaining.length; i++) {
                    var d = haversineKm(cur[0], cur[1], remaining[i][0], remaining[i][1]);
                    if (d < bestDist) {
                        bestDist = d;
                        bestIdx = i;
                    }
                }
                orderedPoints.push(remaining.splice(bestIdx, 1)[0]);
            }
            var pendingStartIdx = Math.max(0, routeLatLngs.length - 1);
            var linkSlice = orderedPoints.slice(pendingStartIdx);
            if (linkSlice.length >= 2) {
                fullRouteLayer = L.polyline(linkSlice, {
                    color: '#2563eb',
                    weight: 3,
                    opacity: 0.72,
                    dashArray: '6, 6'
                }).addTo(map);
            }
        })();

        var toggleRouteBtn = document.getElementById('toggleFullRouteBtn');
        toggleRouteBtn && toggleRouteBtn.addEventListener('click', function () {
            showFullRoute = !showFullRoute;
            if (fullRouteLayer) {
                if (showFullRoute) fullRouteLayer.addTo(map);
                else map.removeLayer(fullRouteLayer);
            }
            toggleRouteBtn.innerHTML = '<i class="bi bi-diagram-3 me-1"></i>Route Link: ' + (showFullRoute ? 'On' : 'Off');
            toggleRouteBtn.classList.toggle('btn-brand', showFullRoute);
            toggleRouteBtn.classList.toggle('btn-soft', !showFullRoute);
        });

        var fitRouteBtn = document.getElementById('fitRouteBoundsBtn');
        fitRouteBtn && fitRouteBtn.addEventListener('click', function () {
            if (allLatLngs.length > 0) {
                map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 17 });
            }
        });

        document.addEventListener('click', function (e) {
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
                    liveUserDot = L.marker([uLat, uLng], { icon: dotIcon }).addTo(map).bindPopup('<strong>You are here</strong><br><span class="small text-muted">Live GPS position</span>');
                }
                if (flyToUser) {
                    map.flyTo([uLat, uLng], 15, { duration: 0.7 });
                }
                hydratePendingDistances(uLat, uLng, false);
            }, function () {
                if (showError) alert('Unable to access GPS. Please allow location access on your browser.');
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 });
        }

        // Auto-center on live GPS when no route markers exist, else still plot pulsing dot
        showLiveDotAndMaybeCenter(allLatLngs.length === 0, false);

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

        // 7. Calculate total driving distance via free OSRM public API (with Haversine fallback)
        var kmEl       = document.getElementById('totalKmValue');
        var mobileKmEl = document.getElementById('mobileTotalKmValue');
        var badgeEl    = document.getElementById('distanceSourceBadge');

        function setKmDisplays(kmText) {
            if (kmEl) kmEl.textContent = kmText;
            if (mobileKmEl) mobileKmEl.textContent = kmText;
        }

        if (collectedStops.length >= 2) {
            var waypoints = collectedStops.slice(0, 90);
            var coordsParam = waypoints.map(function (s) {
                return s.longitude + ',' + s.latitude;
            }).join(';');

            var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + coordsParam + '?overview=full&geometries=geojson';

            fetch(osrmUrl)
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    if (!data || data.code !== 'Ok' || !data.routes || !data.routes.length) {
                        throw new Error('OSRM returned no route');
                    }
                    var route = data.routes[0];
                    if (route.geometry && Array.isArray(route.geometry.coordinates)) {
                        var roadLatLngs = route.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
                        if (collectedRouteLayer) map.removeLayer(collectedRouteLayer);
                        collectedRouteLayer = L.polyline(roadLatLngs, {
                            color: '#16a34a',
                            weight: 4.5,
                            opacity: 0.9
                        }).addTo(map);
                    }
                    var totalKm = (route.distance / 1000).toFixed(2);
                    setKmDisplays(totalKm + ' km');
                    if (badgeEl) {
                        badgeEl.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle';
                        badgeEl.textContent = 'OSRM Driving Distance';
                    }

                    if (Array.isArray(route.legs)) {
                        route.legs.forEach(function (leg, legIdx) {
                            var legKm = (leg.distance / 1000).toFixed(2);
                            var cell = document.querySelector('[data-leg-cell="' + legIdx + '"]');
                            if (cell) {
                                cell.dataset.sortVal = legKm;
                                cell.innerHTML = '<span class="fw-semibold">' + legKm + ' km</span>';
                            }
                            var mCell = document.querySelector('[data-leg-mobile-cell="' + legIdx + '"]');
                            if (mCell) {
                                mCell.innerHTML = '<strong>' + legKm + ' km</strong> from prev';
                            }
                        });
                    }
                })
                .catch(function () {
                    var fallback = 0;
                    for (var i = 1; i < collectedStops.length; i++) {
                        fallback += haversineKm(
                            collectedStops[i - 1].latitude,
                            collectedStops[i - 1].longitude,
                            collectedStops[i].latitude,
                            collectedStops[i].longitude
                        );
                    }
                    var finalKm = (isNaN(fallback) ? phpFallbackKm : fallback).toFixed(2);
                    setKmDisplays(finalKm + ' km');
                    if (badgeEl) {
                        badgeEl.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                        badgeEl.textContent = 'Haversine Fallback';
                    }
                });
        }

        setTimeout(function () { map.invalidateSize(); }, 180);
        window.addEventListener('resize', function () { map.invalidateSize(); });
    }

    loadLeaflet(initRouteMap);
})();
</script>
@endpush
