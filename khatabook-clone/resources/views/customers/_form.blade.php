@csrf
<div class="row g-3">
    {{-- Basic info --}}
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" id="customerName" value="{{ old('name', $customer->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone <span class="text-danger">*</span></label>
        <input type="text" name="phone" value="{{ old('phone', $customer->phone ?? '') }}"
               class="form-control @error('phone') is-invalid @enderror" required>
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
        <input type="number" step="0.01" name="opening_balance"
               value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}"
               class="form-control @error('opening_balance') is-invalid @enderror">
        <div class="form-text">Positive = owes you.</div>
        @error('opening_balance') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
    <div class="col-md-6 d-flex align-items-center pt-4">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="hasMissingAmount" name="has_missing_amount" value="1"
                   @checked(old('has_missing_amount', $customer->has_missing_amount ?? false))>
            <label class="form-check-label fw-semibold" for="hasMissingAmount">
                <i class="bi bi-exclamation-triangle-fill text-warning"></i> Has Missing / Unpaid Amount (Nill)
            </label>
        </div>
    </div>

    {{-- Google Maps Location Picker --}}
    <div class="col-12">
        <hr class="my-1">
        <label class="form-label fw-semibold"><i class="bi bi-geo-alt-fill text-danger"></i> Customer Location</label>

        @php $mapsKey = $appSetting->google_maps_api_key ?? ''; @endphp

        @if($mapsKey)
            <div class="mb-2">
                <input type="text" id="mapSearch" class="form-control" placeholder="Search location on map…">
            </div>
            <div id="customerMap" style="height:300px;border-radius:8px;border:1px solid #dee2e6;"></div>
        @else
            <div class="alert alert-info py-2 small">
                <i class="bi bi-info-circle"></i>
                Set your <strong>Google Maps API Key</strong> in
                <a href="{{ route('settings.edit') }}" target="_blank">Settings</a> to enable the map picker.
            </div>
            <div class="row g-2">
                <div class="col-md-6">
                    <input type="text" id="mapSearch" class="form-control" placeholder="Search address to auto-fill coordinates">
                </div>
            </div>
        @endif

        <div class="row g-2 mt-2">
            <div class="col-md-6">
                <label class="form-label small text-muted">Latitude</label>
                <input type="number" step="0.0000001" name="latitude" id="latInput"
                       value="{{ old('latitude', $customer->latitude ?? '') }}"
                       class="form-control form-control-sm @error('latitude') is-invalid @enderror"
                       placeholder="e.g. 13.0827">
                @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label small text-muted">Longitude</label>
                <input type="number" step="0.0000001" name="longitude" id="lngInput"
                       value="{{ old('longitude', $customer->longitude ?? '') }}"
                       class="form-control form-control-sm @error('longitude') is-invalid @enderror"
                       placeholder="e.g. 80.2707">
                @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        @if($mapsKey)
        <div class="mt-1">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="useMyLocation()">
                <i class="bi bi-crosshair"></i> Use My Location
            </button>
        </div>
        @endif
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button class="btn btn-brand">{{ $submit ?? 'Save' }}</button>
    <a href="{{ route('customers.index') }}" class="btn btn-soft">Cancel</a>
</div>

@if($mapsKey ?? false)
@push('scripts')
<script>
let map, marker;

function initMap() {
    const defaultLat = parseFloat(document.getElementById('latInput').value) || 13.0827;
    const defaultLng = parseFloat(document.getElementById('lngInput').value) || 80.2707;
    const pos = { lat: defaultLat, lng: defaultLng };

    map = new google.maps.Map(document.getElementById('customerMap'), {
        zoom: 14,
        center: pos,
        mapTypeControl: false,
    });

    marker = new google.maps.Marker({ position: pos, map, draggable: true, title: 'Customer Location' });

    marker.addListener('dragend', () => {
        document.getElementById('latInput').value = marker.getPosition().lat().toFixed(7);
        document.getElementById('lngInput').value = marker.getPosition().lng().toFixed(7);
    });

    map.addListener('click', e => {
        marker.setPosition(e.latLng);
        document.getElementById('latInput').value = e.latLng.lat().toFixed(7);
        document.getElementById('lngInput').value = e.latLng.lng().toFixed(7);
    });

    const search = new google.maps.places.Autocomplete(document.getElementById('mapSearch'));
    search.addListener('place_changed', () => {
        const place = search.getPlace();
        if (!place.geometry) return;
        map.setCenter(place.geometry.location);
        map.setZoom(16);
        marker.setPosition(place.geometry.location);
        document.getElementById('latInput').value = place.geometry.location.lat().toFixed(7);
        document.getElementById('lngInput').value = place.geometry.location.lng().toFixed(7);
    });
}

function useMyLocation() {
    if (!navigator.geolocation) return alert('Geolocation not supported.');
    navigator.geolocation.getCurrentPosition(pos => {
        const latLng = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        map.setCenter(latLng);
        map.setZoom(16);
        marker.setPosition(latLng);
        document.getElementById('latInput').value = pos.coords.latitude.toFixed(7);
        document.getElementById('lngInput').value = pos.coords.longitude.toFixed(7);
    }, () => alert('Unable to retrieve your location.'));
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key={{ $appSetting->google_maps_api_key }}&libraries=places&callback=initMap" async defer></script>
@endpush
@endif
