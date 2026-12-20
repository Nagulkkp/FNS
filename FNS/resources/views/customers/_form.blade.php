@csrf
<div class="row g-3">
    <div class="col-12">
        <div class="small fw-bold text-uppercase text-muted" style="letter-spacing:.05em">Basic Details</div>
    </div>
    {{-- Basic info --}}
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" id="customerName" value="{{ old('name', $customer->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone <span class="text-muted small">(Optional)</span></label>
        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}"
               class="form-control @error('phone') is-invalid @enderror" placeholder="Optional mobile number">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Referred By</label>
        <input type="text" name="referred_by" value="{{ old('referred_by', $customer->referred_by ?? '') }}"
               class="form-control @error('referred_by') is-invalid @enderror"
               placeholder="Name of person who referred this customer">
        @error('referred_by') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Area</label>
        <select name="area_id" class="form-select">
            <option value="">— No Area —</option>
            @foreach($areas as $area)
                <option value="{{ $area->id }}" @selected(old('area_id', $customer->area_id ?? null) == $area->id)>
                    {{ $area->code }}{{ $area->name ? ' — ' . $area->name : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Opening Balance</label>
        <div class="input-group">
            <span class="input-group-text bg-light fw-bold tabular-nums">₹</span>
            <input type="number" step="0.01" name="opening_balance"
                   value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}"
                   class="form-control tabular-nums @error('opening_balance') is-invalid @enderror">
        </div>
        <div class="form-text">Positive = owes you.</div>
        @error('opening_balance') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>
    <div class="col-12">
        <label class="form-label">Address</label>
        <textarea name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $customer->address ?? '') }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active"   @selected(old('status', $customer->status ?? 'active')==='active')>Active</option>
            <option value="inactive" @selected(old('status', $customer->status ?? '')==='inactive')>Inactive</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Payment Collectability Flag</label>
        <select name="payment_flag" id="paymentFlagSelect" class="form-select @error('payment_flag') is-invalid @enderror">
            @php $curFlag = old('payment_flag', $customer->payment_flag ?? ''); @endphp
            <option value="" @selected($curFlag === '')>Auto Detect (based on payment history)</option>
            <option value="reliable" @selected($curFlag === 'reliable')>Will Pay / Trusted (Green)</option>
            <option value="partial_chance" @selected($curFlag === 'partial_chance')>Chance to Pay / Irregular (Amber)</option>
            <option value="not_payable" @selected($curFlag === 'not_payable')>Won't Pay / Missing / Nill (Red)</option>
        </select>
        @error('payment_flag')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 d-flex align-items-center pt-4">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="hasMissingAmount" name="has_missing_amount" value="1"
                   @checked(old('has_missing_amount', $customer->has_missing_amount ?? false))>
            <label class="form-check-label fw-semibold" for="hasMissingAmount">
                <i class="bi bi-exclamation-triangle-fill text-warning"></i> Has Missing / Unpaid Amount (Nill)
            </label>
        </div>
    </div>
    <script>
    (function () {
        var sel = document.getElementById('paymentFlagSelect');
        var chk = document.getElementById('hasMissingAmount');
        if (!sel || !chk) return;
        sel.addEventListener('change', function () {
            if (this.value === 'not_payable') chk.checked = true;
            else if (this.value === 'reliable' || this.value === 'partial_chance') chk.checked = false;
        });
        chk.addEventListener('change', function () {
            if (this.checked) sel.value = 'not_payable';
            else if (sel.value === 'not_payable') sel.value = '';
        });
    })();
    </script>

    {{-- Free Leaflet + OpenStreetMap Exact Location Picker --}}
    <div class="col-12">
        <hr class="my-1">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <label class="form-label fw-semibold mb-0">
                <i class="bi bi-geo-alt-fill text-danger"></i> Customer Location
                <span class="text-muted fw-normal small">(Free OpenStreetMap · Drag pin or click map to mark house)</span>
            </label>
            <div class="d-flex gap-2">
                <button type="button" id="useMyLocationBtn" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-crosshair me-1"></i> Use My Current GPS Location
                </button>
                <button type="button" id="clearLocationBtn" class="btn btn-sm btn-soft" title="Clear coordinates">
                    <i class="bi bi-x-circle"></i> Clear
                </button>
            </div>
        </div>

        <div class="map-container-wrap">
            <div class="map-overlay-search">
                <div class="input-group input-group-sm">
                    <input type="text" id="mapSearch" class="form-control ps-3"
                           placeholder="Search area, street, landmark…">
                    <button type="button" id="mapSearchBtn" class="btn btn-brand btn-sm px-3" style="border-radius:0 9999px 9999px 0">
                        <x-lucide name="search" size="16" />
                    </button>
                </div>
                <div id="mapSearchResults" class="list-group map-overlay-results d-none"></div>
            </div>

            <div id="customerMap" class="responsive-route-map" style="border:1px solid #dee2e6;"></div>

            <button type="button" id="floatingLocateBtn" class="map-floating-locate" title="My Current Location">
                <x-lucide name="locate-fixed" size="20" />
            </button>
        </div>
        <div id="mapStatusMsg" class="form-text text-muted mt-1">
            Tip: Switch between <strong>Street Map</strong> and <strong>Satellite</strong> (top-right map icon) to pinpoint the exact house.
        </div>

        <div class="row g-2 mt-2">
            <div class="col-md-4">
                <label class="form-label small text-muted">Landmark</label>
                <input type="text" name="landmark" id="landmarkInput"
                       value="{{ old('landmark', $customer->landmark ?? '') }}"
                       class="form-control form-control-sm @error('landmark') is-invalid @enderror"
                       placeholder="e.g. Near temple, opposite bus stop">
                @error('landmark') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Latitude</label>
                <input type="number" step="0.00000001" name="latitude" id="latInput"
                       value="{{ old('latitude', $customer->latitude ?? '') }}"
                       class="form-control form-control-sm @error('latitude') is-invalid @enderror"
                       placeholder="e.g. 13.08270000">
                @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Longitude</label>
                <input type="number" step="0.00000001" name="longitude" id="lngInput"
                       value="{{ old('longitude', $customer->longitude ?? '') }}"
                       class="form-control form-control-sm @error('longitude') is-invalid @enderror"
                       placeholder="e.g. 80.27070000">
                @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-brand">{{ $submit ?? 'Save' }}</button>
    <a href="{{ route('customers.index') }}" class="btn btn-soft">Cancel</a>
</div>

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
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

    function initCustomerMap() {
        var mapEl = document.getElementById('customerMap');
        if (!mapEl || mapEl.dataset.mapInitialized) return;
        mapEl.dataset.mapInitialized = '1';

        var latInput   = document.getElementById('latInput');
        var lngInput   = document.getElementById('lngInput');
        var searchInp  = document.getElementById('mapSearch');
        var searchBtn  = document.getElementById('mapSearchBtn');
        var resultsBox = document.getElementById('mapSearchResults');
        var gpsBtn      = document.getElementById('useMyLocationBtn');
        var floatLocBtn = document.getElementById('floatingLocateBtn');
        var clearBtn    = document.getElementById('clearLocationBtn');
        var statusMsg   = document.getElementById('mapStatusMsg');

        var parsedLat = parseFloat(latInput.value);
        var parsedLng = parseFloat(lngInput.value);
        var hasSaved  = !isNaN(parsedLat) && !isNaN(parsedLng);

        var startLat = hasSaved ? parsedLat : 13.0827;
        var startLng = hasSaved ? parsedLng : 80.2707;
        var startZoom = hasSaved ? 18 : 12;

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
            center: [startLat, startLng],
            zoom: startZoom,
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

        var marker = L.marker([startLat, startLng], { draggable: true }).addTo(map);
        marker.bindTooltip('Drag me or click map to set location', { direction: 'top' });
        var liveDot = null;

        function setCoordinates(lat, lng, zoomLevel) {
            var fixedLat = Number(lat).toFixed(8);
            var fixedLng = Number(lng).toFixed(8);
            latInput.value = fixedLat;
            lngInput.value = fixedLng;
            marker.setLatLng([lat, lng]);
            if (zoomLevel) {
                map.flyTo([lat, lng], zoomLevel, { duration: 0.65 });
            }
            if (statusMsg) {
                statusMsg.innerHTML = '<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Pin set: ' + fixedLat + ', ' + fixedLng + '</span>';
            }
        }

        function updateLiveDot(uLat, uLng) {
            var dotIcon = L.divIcon({
                className: '',
                html: '<div class="gps-live-dot" title="You are here"></div>',
                iconSize: [16, 16],
                iconAnchor: [8, 8]
            });
            if (liveDot) {
                liveDot.setLatLng([uLat, uLng]);
            } else {
                liveDot = L.marker([uLat, uLng], { icon: dotIcon }).addTo(map).bindTooltip('You are here');
            }
        }

        function centerOnCurrentGps(movePin, showErrors) {
            if (!navigator.geolocation) {
                if (showErrors) alert('Geolocation is not supported by your browser.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    var uLat = pos.coords.latitude;
                    var uLng = pos.coords.longitude;
                    updateLiveDot(uLat, uLng);
                    if (movePin) {
                        setCoordinates(uLat, uLng, 18);
                        if (showErrors) window.showToast && window.showToast('GPS location captured.', 'info');
                    }
                },
                function (err) {
                    if (showErrors) alert('Unable to retrieve GPS location: ' + (err.message || 'Permission denied'));
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
            );
        }

        // Auto-center on live GPS when creating a customer without saved coordinates
        if (!hasSaved) {
            centerOnCurrentGps(true, false);
        } else {
            centerOnCurrentGps(false, false);
        }

        marker.on('dragend', function () {
            var pos = marker.getLatLng();
            setCoordinates(pos.lat, pos.lng);
        });

        map.on('click', function (e) {
            setCoordinates(e.latlng.lat, e.latlng.lng);
        });

        function syncFromInputs() {
            var lat = parseFloat(latInput.value);
            var lng = parseFloat(lngInput.value);
            if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                marker.setLatLng([lat, lng]);
                map.setView([lat, lng], Math.max(map.getZoom(), 15));
            }
        }
        latInput.addEventListener('change', syncFromInputs);
        lngInput.addEventListener('change', syncFromInputs);

        clearBtn && clearBtn.addEventListener('click', function () {
            latInput.value = '';
            lngInput.value = '';
            if (statusMsg) {
                statusMsg.textContent = 'Coordinates cleared. Click the map or drag the pin to set a location.';
            }
        });

        gpsBtn && gpsBtn.addEventListener('click', function () { centerOnCurrentGps(true, true); });
        floatLocBtn && floatLocBtn.addEventListener('click', function () { centerOnCurrentGps(true, true); });

        function performSearch() {
            var q = (searchInp.value || '').trim();
            if (!q) return;

            searchBtn.disabled = true;
            searchBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
            resultsBox.classList.add('d-none');
            resultsBox.innerHTML = '';

            fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json' }
            })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
            .then(function (items) {
                if (!items || !items.length) {
                    resultsBox.innerHTML = '<div class="list-group-item small text-muted">No matching places found. Try adding city or area name.</div>';
                    resultsBox.classList.remove('d-none');
                    return;
                }
                items.forEach(function (item) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action small text-start';
                    btn.innerHTML = '<i class="bi bi-geo-alt text-danger me-1"></i> ' + item.display_name;
                    btn.addEventListener('click', function () {
                        setCoordinates(parseFloat(item.lat), parseFloat(item.lon), 18);
                        resultsBox.classList.add('d-none');
                        searchInp.value = item.display_name;
                    });
                    resultsBox.appendChild(btn);
                });
                resultsBox.classList.remove('d-none');
            })
            .catch(function () {
                resultsBox.innerHTML = '<div class="list-group-item small text-danger">Search unavailable. You can still click or drag the pin on the map.</div>';
                resultsBox.classList.remove('d-none');
            })
            .finally(function () {
                searchBtn.disabled = false;
            });
        }

        searchBtn && searchBtn.addEventListener('click', performSearch);
        searchInp && searchInp.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                performSearch();
            }
        });
        document.addEventListener('click', function (e) {
            if (!resultsBox.contains(e.target) && e.target !== searchInp && e.target !== searchBtn) {
                resultsBox.classList.add('d-none');
            }
        });

        setTimeout(function () { map.invalidateSize(); }, 150);
    }

    loadLeaflet(initCustomerMap);
})();
</script>
@endpush
