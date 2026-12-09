@extends('layouts.app')
@section('title', "Today's Collection & Route Report")

@section('content')

<x-page-header title="Today's Collection & Route Report" subtitle="Chronological visit route, punctuality &amp; travel distance" icon="bi-geo-alt-fill">
    <a href="{{ route('collections.index') }}" class="btn btn-soft btn-sm">
        <i class="bi bi-cash-coin me-1"></i> Daily Collection
    </a>
    <a href="{{ route('reports.index') }}" class="btn btn-soft btn-sm">
        <i class="bi bi-file-bar-graph me-1"></i> Period Reports
    </a>
</x-page-header>

{{-- ── Filter bar ────────────────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('reports.today-collections') }}" id="todayRouteFilterForm" class="khata-filter-area mb-3">
    <div class="khata-filter-inline">
        <div class="d-flex align-items-center gap-2">
            <label for="routeDateInput" class="small fw-semibold text-muted mb-0">Date</label>
            <input type="date" id="routeDateInput" name="date" value="{{ $report['date'] }}"
                   class="form-control form-control-sm" style="max-width:155px"
                   onchange="document.getElementById('todayRouteFilterForm').requestSubmit()">
        </div>

        <select name="area_id" class="form-select form-select-sm"
                onchange="document.getElementById('todayRouteFilterForm').requestSubmit()">
            <option value="">All Areas</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}" @selected((string) request('area_id') === (string) $area->id)>
                    {{ $area->code }}{{ $area->name ? ' — '.$area->name : '' }}
                </option>
            @endforeach
        </select>

        <button class="btn btn-brand btn-sm" style="border-radius:20px;padding:.2rem .75rem">
            <i class="bi bi-funnel me-1"></i>Apply
        </button>
        <a href="{{ route('reports.today-collections') }}" class="btn btn-soft btn-sm" title="Reset to Today"
           style="border-radius:20px;padding:.2rem .65rem">
            <i class="bi bi-arrow-clockwise me-1"></i>Today
        </a>
    </div>
</form>

{{-- ── Mobile Compact 3-Column KPI Pill Bar (< 1024px) ───────────────────── --}}
<div class="mobile-kpi-pills only-mobile-grid">
    <div class="mobile-kpi-pill">
        <div class="mobile-kpi-pill__val text-success">{{ money($report['total_collected']) }}</div>
        <div class="mobile-kpi-pill__lbl">Collected</div>
    </div>
    <div class="mobile-kpi-pill">
        <div class="mobile-kpi-pill__val text-brand">{{ $report['customers_visited'] }}</div>
        <div class="mobile-kpi-pill__lbl">Visited</div>
    </div>
    <div class="mobile-kpi-pill">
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

{{-- ── Dual-Layout Split View: Desktop 60% Map (left) / 40% Timeline (right); Mobile stacked ── --}}
<div class="route-split-grid">

    {{-- Left (60%): Interactive Leaflet Map --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-map-fill text-brand"></i>
                <span class="fw-semibold">Collection Route Map</span>
                <span class="text-muted small">({{ \Carbon\Carbon::parse($report['date'])->format('d M Y') }})</span>
            </div>
            <div class="d-flex align-items-center gap-3 small flex-wrap">
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#16a34a"></span> Collected (1, 2, 3…)
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="route-legend-dot" style="background:#dc2626"></span> Pending
                </span>
            </div>
        </div>
        <div class="card-body p-2">
            <div id="todayCollectionMap" class="responsive-route-map"></div>
        </div>
    </div>

    {{-- Right (40%): Visit Timeline (Mobile Card List + Desktop Table) --}}
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-list-ol text-brand"></i>
                <span class="fw-semibold">Visit Timeline</span>
                <span class="badge-soft badge-soft--brand ms-1">{{ count($report['timeline']) }}</span>
            </div>
            <span class="small text-muted only-mobile-block">{{ count($report['pending_markers']) }} pending</span>
        </div>

        <div class="card-body p-0">
            {{-- Mobile Card List (< 1024px, zero horizontal scroll) --}}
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

                        @if($stop['tel_url'] || $stop['navigation_url'] || $stop['whatsapp_url'])
                            <div class="cust-action-bar mt-2">
                                @if($stop['tel_url'])
                                    <a href="{{ $stop['tel_url'] }}" rel="external" data-no-pjax class="btn btn-outline-secondary btn-sm cust-action-btn">
                                        <i class="bi bi-telephone-fill"></i> Call
                                    </a>
                                @endif
                                @if($stop['navigation_url'])
                                    <a href="{{ $stop['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn btn-outline-primary btn-sm cust-action-btn">
                                        <i class="bi bi-cursor-fill"></i> Navigate
                                    </a>
                                @endif
                                @if($stop['whatsapp_url'])
                                    <a href="{{ $stop['whatsapp_url'] }}" target="_blank" rel="external noopener" data-no-pjax class="btn btn-outline-success btn-sm cust-action-btn">
                                        <i class="bi bi-whatsapp"></i> WhatsApp
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center text-muted py-5 px-3">
                        <i class="bi bi-geo-alt d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                        No collections recorded on {{ \Carbon\Carbon::parse($report['date'])->format('d M Y') }}.
                    </div>
                @endforelse
            </div>

            {{-- Desktop Timeline Table (>= 1024px) --}}
            <div class="only-desktop-block route-timeline-scroll">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" data-sortable>
                        <thead class="table-light">
                            <tr>
                                <th data-col="0" class="text-center" style="width:54px"># <span class="sort-icon text-muted small"></span></th>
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
                                        <div class="d-flex align-items-center gap-2 mt-1 flex-wrap" style="font-size:.7rem">
                                            <span class="text-muted">{{ $stop['transaction_no'] }}</span>
                                            @if($stop['navigation_url'])
                                                <a href="{{ $stop['navigation_url'] }}" target="_blank" rel="external noopener" data-no-pjax
                                                   class="text-primary text-decoration-none" title="Navigate via Google Maps">
                                                    <i class="bi bi-cursor-fill"></i> Nav
                                                </a>
                                            @else
                                                <a href="{{ $stop['edit_url'] }}" class="text-muted text-decoration-none" title="Add GPS location">
                                                    <i class="bi bi-geo-alt"></i> +GPS
                                                </a>
                                            @endif
                                            @if($stop['whatsapp_url'])
                                                <a href="{{ $stop['whatsapp_url'] }}" target="_blank" rel="external noopener" data-no-pjax
                                                   class="text-success text-decoration-none" title="Send WhatsApp Receipt">
                                                    <i class="bi bi-whatsapp"></i>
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
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="bi bi-geo-alt d-block mb-2" style="font-size:2rem;opacity:.3"></i>
                                        No collections recorded on {{ \Carbon\Carbon::parse($report['date'])->format('d M Y') }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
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
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        });

        var satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{x}/{y}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri'
        });

        var map = L.map(mapEl, {
            center: [13.0827, 80.2707],
            zoom: 12,
            dragging: true,
            tap: true,
            layers: [osmStreet]
        });

        L.control.layers({
            'Street Map (OSM)': osmStreet,
            'Satellite': satellite
        }).addTo(map);

        var allLatLngs = [];
        var routeLatLngs = [];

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

            var popupHtml = '<div style="min-width:210px">'
                + '<div class="fw-bold mb-1">#' + (idx + 1) + ' · <a href="' + escapeHtml(stop.profile_url) + '" class="text-decoration-none">' + escapeHtml(stop.customer_name) + '</a></div>'
                + (stop.landmark ? '<div class="small text-muted mb-1"><i class="bi bi-signpost-split"></i> ' + escapeHtml(stop.landmark) + '</div>' : '')
                + '<div class="small">Amount Collected: <strong class="text-success">' + escapeHtml(stop.amount_formatted) + '</strong></div>'
                + '<div class="small">Collection Time: <strong>' + escapeHtml(stop.collected_time) + '</strong></div>'
                + prevLine
                + (punc.label ? '<div class="mt-1"><span class="badge ' + escapeHtml(punc.badge_class || 'bg-secondary') + '">' + escapeHtml(punc.label) + '</span></div>' : '')
                + '<div class="mt-2"><a href="' + escapeHtml(stop.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm w-100 py-1"><i class="bi bi-cursor-fill me-1"></i> Navigate</a></div>'
                + '</div>';

            L.marker(latLng, { icon: icon }).addTo(map).bindPopup(popupHtml);
        });

        // 2. Draw polyline connecting collected stops in chronological visit order
        if (routeLatLngs.length >= 2) {
            L.polyline(routeLatLngs, {
                color: '#16a34a',
                weight: 4,
                opacity: 0.85,
                dashArray: '8, 6'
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

            var popupHtml = '<div style="min-width:200px">'
                + '<div class="fw-bold mb-1"><a href="' + escapeHtml(cust.profile_url) + '" class="text-decoration-none">' + escapeHtml(cust.customer_name) + '</a></div>'
                + '<div class="mb-1"><span class="badge bg-danger">Pending Today</span></div>'
                + (cust.landmark ? '<div class="small text-muted mb-1"><i class="bi bi-signpost-split"></i> ' + escapeHtml(cust.landmark) + '</div>' : '')
                + '<div class="small">Balance Due: <strong class="text-danger">' + escapeHtml(cust.balance_formatted) + '</strong></div>'
                + '<div class="mt-2"><a href="' + escapeHtml(cust.navigation_url) + '" target="_blank" rel="external noopener" data-no-pjax class="btn btn-primary btn-sm w-100 py-1"><i class="bi bi-cursor-fill me-1"></i> Navigate</a></div>'
                + '</div>';

            L.marker(latLng, { icon: icon }).addTo(map).bindPopup(popupHtml);
        });

        if (allLatLngs.length > 0) {
            map.fitBounds(L.latLngBounds(allLatLngs), { padding: [36, 36], maxZoom: 16 });
        }

        // 4. Calculate total driving distance via free OSRM public API (with Haversine fallback)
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

            var osrmUrl = 'https://router.project-osrm.org/route/v1/driving/' + coordsParam + '?overview=false';

            fetch(osrmUrl)
                .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
                .then(function (data) {
                    if (!data || data.code !== 'Ok' || !data.routes || !data.routes.length) {
                        throw new Error('OSRM returned no route');
                    }
                    var route = data.routes[0];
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
