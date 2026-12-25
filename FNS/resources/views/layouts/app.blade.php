@if(request()->header('X-PJAX') === 'true')
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>@yield('title', 'Dashboard') &middot; {{ app_setting('company_name', config('app.name')) }}</title></head>
<body>
<div class="page-title">@yield('title', 'Dashboard')</div>
<div id="app-content">
    @stack('styles')
    @include('components.flash')
    @yield('content')
</div>
<div id="app-page-scripts">@stack('scripts')</div>
</body>
</html>
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Dashboard') &middot; {{ app_setting('company_name', config('app.name')) }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('layouts.partials.styles')
</head>
<body>
@include('layouts.partials.lucide-sprite')
<div class="app-shell">
    {{-- Sidebar (desktop >= 1024px) / Drawer (mobile < 1024px) --}}
    @include('layouts.partials.sidebar')

    <div class="backdrop" id="drawerBackdrop"></div>

    <div class="main-area">
        @include('layouts.partials.topbar')

        <main class="content-area pb-5">
            <div class="container-fluid px-3 px-lg-4 pt-2">
                <div id="pwaInstallBanner" class="pwa-install-banner" role="region" aria-label="Install app">
                    <i class="bi bi-phone fs-4 flex-shrink-0"></i>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold small">Install {{ app_setting('company_name', 'FNS') }} App</div>
                        <div style="font-size:.74rem;opacity:.9">One-tap access, faster loading &amp; offline route support.</div>
                    </div>
                    <button type="button" id="pwaInstallBtn" class="btn btn-light btn-sm fw-semibold flex-shrink-0">Install</button>
                    <button type="button" id="pwaDismissBtn" class="btn-close btn-close-white flex-shrink-0" aria-label="Dismiss"></button>
                </div>
            </div>

            {{-- #app-content is swapped by the PJAX layer (layouts/partials/pjax). --}}
            {{-- Page @push('styles') render here so they swap together with markup. --}}
            <div class="container-fluid px-3 px-lg-4 py-2" id="app-content">
                @stack('styles')
                @include('components.flash')
                @yield('content')
            </div>
        </main>
    </div>

    {{-- Mobile bottom navigation (< 1024px) --}}
    @include('layouts.partials.bottom-nav')

    {{-- Quick Collect bottom sheet / modal & Quick Search modal --}}
    @include('layouts.partials.quick-collect-modal')

    {{-- Multi-Sheet Switcher & Create Sheet modals --}}
    @include('layouts.partials.sheet-modal')

    {{-- Interactive Pin-Drop Customer Location modal --}}
    @include('layouts.partials.pin-location-modal')

    {{-- Quick Customer Area Change modal --}}
    @include('layouts.partials.change-area-modal')

    {{-- Quick Customer Collectability / Trust Flag modal --}}
    @include('layouts.partials.change-collectability-modal')

    {{-- Global floating toast notifications (top-right desktop / top-center mobile pill) --}}
    <div id="fnsToastContainer" class="fns-toast-container" aria-live="polite" aria-atomic="true"></div>

    {{-- Global party detail hover card (used by party-avatar component) --}}
    <div id="partyHoverCard" style="display:none">
        <div class="chc-header">
            <span class="chc-avatar-dot phc-av"></span>
            <div>
                <div class="chc-name phc-name"></div>
                <div class="chc-code phc-code"></div>
            </div>
        </div>
        <div class="chc-rows">
            <div class="chc-row phc-phone-row"><i class="bi bi-telephone"></i><span>Phone</span><span class="chc-val phc-phone">—</span></div>
            <div class="chc-row phc-area-row"><i class="bi bi-geo-alt"></i><span>Area</span><span class="chc-val phc-area">—</span></div>
            <div class="chc-row phc-status-row"><i class="bi bi-circle-fill" style="font-size:.45rem"></i><span>Status</span><span class="chc-val phc-status">—</span></div>
        </div>
        <div class="chc-balance phc-balance-row">
            <span class="chc-bal-label">Balance</span>
            <span class="chc-bal-val phc-balance"></span>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

{{-- Page scripts — re-executed by the PJAX layer after each swap. --}}
<div id="app-page-scripts">@stack('scripts')</div>

@include('layouts.partials.searchable-select')
@include('layouts.partials.pjax')

<script>
(function () {
    // ── Global Non-Intrusive Floating Toast helper ──────────────
    window.showToast = function (message, type) {
        if (!message) return;
        var container = document.getElementById('fnsToastContainer');
        if (!container) return;
        var tone = type === 'error' || type === 'danger' ? 'danger' : (type === 'info' ? 'info' : 'success');
        var icon = tone === 'danger' ? 'bi-exclamation-circle-fill' : (tone === 'info' ? 'bi-info-circle-fill' : 'bi-check-circle-fill');
        var el = document.createElement('div');
        el.className = 'fns-toast fns-toast--' + tone;
        el.innerHTML = '<i class="bi ' + icon + '"></i><span></span>';
        el.querySelector('span').textContent = message;
        container.appendChild(el);
        setTimeout(function () {
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
            el.style.transition = 'opacity .2s, transform .2s';
            setTimeout(function () { el.remove(); }, 220);
        }, 3400);
    };

    // ── PWA Service Worker & Install Prompt ─────────────────────
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }

    var deferredPrompt = null;
    var installBanner  = document.getElementById('pwaInstallBanner');
    var installBtn     = document.getElementById('pwaInstallBtn');
    var dismissBtn     = document.getElementById('pwaDismissBtn');

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        if (localStorage.getItem('fnsPwaDismissed') === '1') return;
        deferredPrompt = e;
        if (installBanner) installBanner.classList.add('show');
    });

    installBtn && installBtn.addEventListener('click', function () {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            if (installBanner) installBanner.classList.remove('show');
        });
    });

    dismissBtn && dismissBtn.addEventListener('click', function () {
        localStorage.setItem('fnsPwaDismissed', '1');
        if (installBanner) installBanner.classList.remove('show');
    });

    // ── Quick Search modal focus & PJAX submit ──────────────────
    var qsModal = document.getElementById('quickSearchModal');
    var qsInput = document.getElementById('mobileQuickSearchInput');
    var qsForm  = document.getElementById('mobileQuickSearchForm');
    qsModal && qsModal.addEventListener('shown.bs.modal', function () {
        qsInput && qsInput.focus();
    });
    qsForm && qsForm.addEventListener('submit', function () {
        var m = window.bootstrap && bootstrap.Modal.getInstance(qsModal);
        if (m) m.hide();
    });

    // ── Global Quick Collect Modal / Bottom Sheet ───────────────
    var qcModal = document.getElementById('quickCollectModal');
    if (!qcModal) return;

    var qcForm         = document.getElementById('quickCollectForm');
    var qcSuccessView  = document.getElementById('qcSuccessView');
    var qcSearchInput  = document.getElementById('qcSearchInput');
    var qcCustomerList = document.getElementById('qcCustomerList');
    var qcCustomerId   = document.getElementById('qcCustomerId');
    var qcTxnType      = document.getElementById('qcTxnType');
    var qcTypePills    = document.querySelectorAll('[data-qc-type]');
    var qcSelectedBadge= document.getElementById('qcSelectedBadge');
    var qcSelectedName = document.getElementById('qcSelectedName');
    var qcSelectedMeta = document.getElementById('qcSelectedMeta');
    var qcChangeCustBtn= document.getElementById('qcChangeCustBtn');
    var qcAmountInput  = document.getElementById('qcAmountInput');
    var qcDateInput    = document.getElementById('qcDateInput');
    var qcTodayBtn     = document.getElementById('qcTodayBtn');
    var qcYesterdayBtn = document.getElementById('qcYesterdayBtn');
    var qcTodayIso     = @json(now()->toDateString());
    var qcYesterdayIso = @json(now()->subDay()->toDateString());
    var qcUseSuggested = document.getElementById('qcUseSuggestedBtn');
    var qcSubmitBtn    = document.getElementById('qcSubmitBtn');
    var qcLat          = document.getElementById('qcLat');
    var qcLng          = document.getElementById('qcLng');
    var qcGpsStatus    = document.getElementById('qcGpsStatus');
    var qcDoneTitle    = document.getElementById('qcDoneTitle');
    var qcDoneDetails  = document.getElementById('qcDoneDetails');
    var qcWhatsappBtn  = document.getElementById('qcWhatsappBtn');
    var qcAnotherBtn   = document.getElementById('qcAnotherBtn');
    var csrfToken      = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var searchTimer    = null;

    function setQcType(type) {
        if (qcTxnType) qcTxnType.value = type;
        qcTypePills.forEach(function (btn) {
            var match = btn.dataset.qcType === type;
            btn.classList.toggle('is-in', match && type === 'payment');
            btn.classList.toggle('is-out', match && type === 'credit');
        });
        if (qcSubmitBtn && !qcSubmitBtn.disabled) {
            qcSubmitBtn.innerHTML = type === 'credit'
                ? '<i class="bi bi-check-circle-fill me-1"></i> Save Given (OUT)'
                : '<i class="bi bi-check-circle-fill me-1"></i> Save Collection';
        }
    }

    qcTypePills.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setQcType(btn.dataset.qcType || 'payment');
        });
    });

    function updateQcDateButtons() {
        if (!qcDateInput) return;
        var v = qcDateInput.value || qcTodayIso;
        if (qcTodayBtn)     qcTodayBtn.className     = 'btn btn-sm px-3 ' + (v === qcTodayIso ? 'btn-brand' : 'btn-soft');
        if (qcYesterdayBtn) qcYesterdayBtn.className = 'btn btn-sm px-3 ' + (v === qcYesterdayIso ? 'btn-brand' : 'btn-soft');
    }

    qcDateInput && qcDateInput.addEventListener('change', function () {
        if (!qcDateInput.value || qcDateInput.value > qcTodayIso) qcDateInput.value = qcTodayIso;
        updateQcDateButtons();
    });
    qcTodayBtn && qcTodayBtn.addEventListener('click', function () {
        if (qcDateInput) { qcDateInput.value = qcTodayIso; updateQcDateButtons(); }
    });
    qcYesterdayBtn && qcYesterdayBtn.addEventListener('click', function () {
        if (qcDateInput) { qcDateInput.value = qcYesterdayIso; updateQcDateButtons(); }
    });

    function resetQuickCollect() {
        qcForm.classList.remove('d-none');
        qcSuccessView.classList.add('d-none');
        qcCustomerId.value = '';
        qcAmountInput.value = '';
        if (qcDateInput) qcDateInput.value = qcTodayIso;
        updateQcDateButtons();
        qcSelectedBadge.classList.add('d-none');
        qcCustomerList.classList.remove('d-none');
        qcUseSuggested.classList.add('d-none');
        qcSearchInput.value = '';
        qcSubmitBtn.disabled = false;
        setQcType('payment');
    }

    function captureQuickGps() {
        if (!navigator.geolocation) {
            qcGpsStatus.innerHTML = '<i class="bi bi-geo-alt"></i> Timestamp will be recorded';
            return;
        }
        navigator.geolocation.getCurrentPosition(function (pos) {
            qcLat.value = pos.coords.latitude.toFixed(8);
            qcLng.value = pos.coords.longitude.toFixed(8);
            qcGpsStatus.innerHTML = '<span class="text-success"><i class="bi bi-check-circle-fill"></i> GPS &amp; timestamp ready</span>';
        }, function () {
            qcGpsStatus.innerHTML = '<i class="bi bi-clock"></i> Timestamp ready (GPS unavailable)';
        }, { enableHighAccuracy: true, timeout: 6000, maximumAge: 60000 });
    }

    function selectCustomer(c) {
        qcCustomerId.value = c.id;
        qcSelectedName.textContent = c.name + (c.area_code ? ' (' + c.area_code + ')' : '');
        qcSelectedMeta.textContent = c.code + ' · Bal: ' + c.balance_formatted + (c.active_loan_no ? ' · ' + c.active_loan_no : '');
        qcSelectedBadge.classList.remove('d-none');
        qcCustomerList.classList.add('d-none');
        if (c.suggested_amount && c.suggested_amount > 0) {
            qcAmountInput.value = c.suggested_amount;
            qcUseSuggested.textContent = 'Suggested: ' + c.suggested_amount;
            qcUseSuggested.dataset.amt = c.suggested_amount;
            qcUseSuggested.classList.remove('d-none');
        } else {
            qcUseSuggested.classList.add('d-none');
        }
        qcAmountInput.focus();
    }

    function loadCustomers(q) {
        qcCustomerList.innerHTML = '<div class="list-group-item small text-muted text-center py-3">Loading customers…</div>';
        fetch('{{ route('collections.quick-customers') }}' + (q ? '?q=' + encodeURIComponent(q) : ''), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            var list = data.customers || [];
            qcCustomerList.innerHTML = '';
            if (!list.length) {
                qcCustomerList.innerHTML = '<div class="list-group-item small text-muted text-center py-3">No matching customers found.</div>';
                return;
            }
            list.forEach(function (c) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2';
                btn.style.minHeight = '44px';
                btn.innerHTML = '<div class="min-w-0 text-start">'
                    + '<div class="fw-semibold text-truncate">' + (c.area_code ? '<span class="area-badge me-1" style="font-size:.6rem;padding:.1rem .35rem">' + c.area_code + '</span>' : '') + '<span></span></div>'
                    + '<div class="small text-muted">' + c.code + '</div>'
                    + '</div>'
                    + '<div class="text-end fw-semibold small ms-2 ' + (c.balance > 0 ? 'text-success' : 'text-muted') + '">' + c.balance_formatted + '</div>';
                btn.querySelector('span:last-child').textContent = c.name;
                btn.addEventListener('click', function () { selectCustomer(c); });
                qcCustomerList.appendChild(btn);
            });
        })
        .catch(function () {
            qcCustomerList.innerHTML = '<div class="list-group-item small text-danger text-center py-3">Failed to load customers.</div>';
        });
    }

    qcModal.addEventListener('shown.bs.modal', function () {
        resetQuickCollect();
        captureQuickGps();
        loadCustomers('');
        setTimeout(function () { qcSearchInput && qcSearchInput.focus(); }, 150);
    });

    qcSearchInput && qcSearchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        var val = qcSearchInput.value.trim();
        searchTimer = setTimeout(function () { loadCustomers(val); }, 220);
    });

    qcChangeCustBtn && qcChangeCustBtn.addEventListener('click', function () {
        qcCustomerId.value = '';
        qcSelectedBadge.classList.add('d-none');
        qcCustomerList.classList.remove('d-none');
        qcSearchInput.focus();
    });

    qcUseSuggested && qcUseSuggested.addEventListener('click', function () {
        if (qcUseSuggested.dataset.amt) qcAmountInput.value = qcUseSuggested.dataset.amt;
    });

    qcAnotherBtn && qcAnotherBtn.addEventListener('click', function () {
        resetQuickCollect();
        loadCustomers('');
    });

    qcForm && qcForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!qcCustomerId.value) {
            alert('Please select a customer first.');
            qcSearchInput.focus();
            return;
        }
        var amt = parseFloat(qcAmountInput.value);
        if (!amt || amt <= 0) {
            qcAmountInput.focus();
            return;
        }
        qcSubmitBtn.disabled = true;
        var origBtnHtml = qcSubmitBtn.innerHTML;
        qcSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

        fetch('{{ route('collections.quick-collect') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: new FormData(qcForm)
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            qcForm.classList.add('d-none');
            qcSuccessView.classList.remove('d-none');
            var verb = data.transaction_type === 'credit' ? 'Given' : 'Paid';
            if (qcDoneTitle) qcDoneTitle.textContent = data.transaction_type === 'credit' ? 'Credit Saved!' : 'Collection Saved!';
            qcDoneDetails.textContent = data.customer_name + ' · ' + verb + ' ' + data.amount_formatted + ' (' + data.collected_at + ') · Balance: ' + data.remaining_formatted;
            window.showToast && window.showToast(verb + ' ' + data.amount_formatted + ' for ' + data.customer_name, 'success');
            if (data.whatsapp_url) {
                qcWhatsappBtn.href = data.whatsapp_url;
                qcWhatsappBtn.classList.remove('d-none');
            } else {
                qcWhatsappBtn.classList.add('d-none');
            }
        })
        .catch(function () {
            window.showToast ? window.showToast('Could not save entry. Please check the amount.', 'danger') : alert('Could not save collection. Please check the amount and try again.');
        })
        .finally(function () {
            qcSubmitBtn.disabled = false;
            qcSubmitBtn.innerHTML = origBtnHtml;
        });
    });
})();

// ── Global Interactive Pin-Drop Customer Location Modal ──────────────
(function () {
    var modalEl = document.getElementById('pinLocationModal');
    if (!modalEl) return;

    var custIdInp    = document.getElementById('pinModalCustomerId');
    var custNameEl   = document.getElementById('pinCustName');
    var landmarkInp  = document.getElementById('pinModalLandmark');
    var latInp       = document.getElementById('pinModalLat');
    var lngInp       = document.getElementById('pinModalLng');
    var hintEl       = document.getElementById('pinModalCoordsHint');
    var searchInp    = document.getElementById('pinModalSearchInput');
    var searchBtn    = document.getElementById('pinModalSearchBtn');
    var resultsEl    = document.getElementById('pinModalSearchResults');
    var locateBtn    = document.getElementById('pinModalLocateBtn');
    var formEl       = document.getElementById('pinLocationForm');
    var saveBtn      = document.getElementById('pinModalSaveBtn');
    var csrfToken    = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    var pinMap = null, pinMarker = null, liveDot = null, onSavedCallback = null;

    function ensureLeafletAndCss(cb) {
        if (!document.getElementById('leaflet-cdn-css')) {
            var lnk = document.createElement('link');
            lnk.id = 'leaflet-cdn-css';
            lnk.rel = 'stylesheet';
            lnk.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(lnk);
        }
        if (window.L) { cb(); return; }
        var existing = document.getElementById('leaflet-cdn-js');
        if (existing) { existing.addEventListener('load', cb); return; }
        var s = document.createElement('script');
        s.id = 'leaflet-cdn-js';
        s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        s.onload = cb;
        document.head.appendChild(s);
    }

    function setPinCoords(lat, lng, flyZoom) {
        var fLat = Number(lat).toFixed(8);
        var fLng = Number(lng).toFixed(8);
        latInp.value = fLat;
        lngInp.value = fLng;
        if (pinMarker) pinMarker.setLatLng([lat, lng]);
        if (pinMap && flyZoom) pinMap.flyTo([lat, lng], flyZoom, { duration: 0.6 });
        if (hintEl) hintEl.textContent = 'Selected: ' + fLat + ', ' + fLng;
    }

    function showLiveUserDot(lat, lng) {
        if (!pinMap || !window.L) return;
        var icon = L.divIcon({ className: '', html: '<div class="gps-live-dot" title="You are here"></div>', iconSize: [16, 16], iconAnchor: [8, 8] });
        if (liveDot) {
            liveDot.setLatLng([lat, lng]);
        } else {
            liveDot = L.marker([lat, lng], { icon: icon, interactive: true }).addTo(pinMap).bindTooltip('You are here');
        }
    }

    function locateUserInPinModal(movePin, notifyToast) {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(function (pos) {
            var uLat = pos.coords.latitude;
            var uLng = pos.coords.longitude;
            showLiveUserDot(uLat, uLng);
            if (movePin) {
                setPinCoords(uLat, uLng, 17);
                if (notifyToast) window.showToast && window.showToast('GPS location captured.', 'info');
            } else if (pinMap) {
                pinMap.flyTo([uLat, uLng], 16, { duration: 0.6 });
            }
        }, function () {}, { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 });
    }

    function initPinMap(startLat, startLng, hasSaved) {
        var mapDiv = document.getElementById('pinModalMap');
        if (!pinMap) {
            var osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OSM' });
            var sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{x}/{y}', { maxZoom: 19, attribution: '&copy; Esri' });
            pinMap = L.map(mapDiv, { center: [startLat, startLng], zoom: hasSaved ? 17 : 13, dragging: true, tap: true, layers: [osm] });
            L.control.layers({ 'Street': osm, 'Satellite': sat }).addTo(pinMap);
            pinMarker = L.marker([startLat, startLng], { draggable: true }).addTo(pinMap);
            pinMarker.on('dragend', function () {
                var p = pinMarker.getLatLng();
                setPinCoords(p.lat, p.lng);
            });
            pinMap.on('click', function (e) {
                setPinCoords(e.latlng.lat, e.latlng.lng);
            });
        } else {
            pinMap.setView([startLat, startLng], hasSaved ? 17 : 13);
            pinMarker.setLatLng([startLat, startLng]);
        }
        setTimeout(function () { pinMap.invalidateSize(); }, 220);
        if (!hasSaved) {
            locateUserInPinModal(true);
        } else {
            locateUserInPinModal(false);
        }
    }

    window.openPinLocationModal = function (opts) {
        opts = opts || {};
        custIdInp.value = opts.id || '';
        custNameEl.textContent = opts.name || 'Customer';
        landmarkInp.value = opts.landmark || '';
        onSavedCallback = typeof opts.onSaved === 'function' ? opts.onSaved : null;
        resultsEl.classList.add('d-none');
        searchInp.value = '';

        var hasSaved = opts.lat !== null && opts.lat !== '' && opts.lng !== null && opts.lng !== '' && !isNaN(parseFloat(opts.lat)) && !isNaN(parseFloat(opts.lng));
        var sLat = hasSaved ? parseFloat(opts.lat) : 13.0827;
        var sLng = hasSaved ? parseFloat(opts.lng) : 80.2707;
        latInp.value = hasSaved ? Number(sLat).toFixed(8) : '';
        lngInp.value = hasSaved ? Number(sLng).toFixed(8) : '';
        hintEl.textContent = hasSaved ? ('Current: ' + Number(sLat).toFixed(6) + ', ' + Number(sLng).toFixed(6)) : 'Detecting your current GPS location…';

        var bsModal = window.bootstrap && bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal && bsModal.show();

        modalEl.addEventListener('shown.bs.modal', function onShown() {
            modalEl.removeEventListener('shown.bs.modal', onShown);
            ensureLeafletAndCss(function () {
                initPinMap(sLat, sLng, hasSaved);
            });
        });
    };

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-pin-customer]');
        if (!trigger) return;
        e.preventDefault();
        e.stopPropagation();
        window.openPinLocationModal({
            id: trigger.dataset.custId,
            name: trigger.dataset.custName,
            lat: trigger.dataset.custLat,
            lng: trigger.dataset.custLng,
            landmark: trigger.dataset.custLandmark,
        });
    });

    locateBtn && locateBtn.addEventListener('click', function () {
        locateUserInPinModal(true, true);
    });

    function runPinSearch() {
        var q = (searchInp.value || '').trim();
        if (!q) return;
        resultsEl.innerHTML = '<div class="list-group-item small text-muted">Searching…</div>';
        resultsEl.classList.remove('d-none');
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=5&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (items) {
                resultsEl.innerHTML = '';
                if (!items || !items.length) {
                    resultsEl.innerHTML = '<div class="list-group-item small text-muted">No places found.</div>';
                    return;
                }
                items.forEach(function (item) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'list-group-item list-group-item-action small text-start';
                    b.textContent = item.display_name;
                    b.addEventListener('click', function () {
                        setPinCoords(parseFloat(item.lat), parseFloat(item.lon), 17);
                        resultsEl.classList.add('d-none');
                    });
                    resultsEl.appendChild(b);
                });
            })
            .catch(function () {
                resultsEl.innerHTML = '<div class="list-group-item small text-danger">Search unavailable.</div>';
            });
    }

    searchBtn && searchBtn.addEventListener('click', runPinSearch);
    searchInp && searchInp.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); runPinSearch(); }
    });

    formEl && formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        var cid = custIdInp.value;
        if (!cid || !latInp.value || !lngInp.value) {
            alert('Please drop a pin on the map first.');
            return;
        }
        saveBtn.disabled = true;
        fetch('/customers/' + cid + '/location', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                _method: 'PATCH',
                latitude: latInp.value,
                longitude: lngInp.value,
                landmark: landmarkInp.value
            })
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            var bsModal = window.bootstrap && bootstrap.Modal.getInstance(modalEl);
            bsModal && bsModal.hide();
            if (window.showToast) window.showToast('Customer GPS location updated.', 'success');
            if (onSavedCallback) {
                onSavedCallback(data);
            } else if (window.App) {
                window.App.navigate(window.location.href, { push: false });
            } else {
                window.location.reload();
            }
        })
        .catch(function () {
            alert('Failed to update customer location.');
        })
        .finally(function () {
            saveBtn.disabled = false;
        });
    });
})();

/* ═══════════════════════════════════════════════════════════════════════
   Global Quick Customer Area Switcher Modal Handler
   ═══════════════════════════════════════════════════════════════════════ */
(function () {
    var modalEl    = document.getElementById('changeCustomerAreaModal');
    if (!modalEl) return;

    var formEl     = document.getElementById('changeCustomerAreaForm');
    var custIdInp  = document.getElementById('changeAreaCustomerId');
    var custNameEl = document.getElementById('changeAreaCustName');
    var areaSel    = document.getElementById('changeAreaSelect');
    var saveBtn    = document.getElementById('changeAreaSaveBtn');
    var csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || '';

    window.openChangeAreaModal = function (opts) {
        if (!opts || !opts.id) return;
        custIdInp.value = opts.id;
        custNameEl.textContent = opts.name || 'Customer';
        areaSel.value = opts.areaId ? String(opts.areaId) : '';
        var bsModal = window.bootstrap && bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal && bsModal.show();
    };

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-change-area]');
        if (!trigger) return;
        e.preventDefault();
        e.stopPropagation();
        window.openChangeAreaModal({
            id: trigger.dataset.custId,
            name: trigger.dataset.custName,
            areaId: trigger.dataset.custAreaId || '',
        });
    });

    formEl && formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        var cid = custIdInp.value;
        if (!cid) return;
        saveBtn.disabled = true;

        fetch('/customers/' + cid + '/area', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                _method: 'PATCH',
                area_id: areaSel.value ? parseInt(areaSel.value, 10) : null
            })
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            var bsModal = window.bootstrap && bootstrap.Modal.getInstance(modalEl);
            bsModal && bsModal.hide();

            var newAreaId = data.area_id ? String(data.area_id) : '';
            var newCode   = data.area_code || '';
            var newName   = data.area_name || '';

            document.querySelectorAll('[data-change-area][data-cust-id="' + cid + '"]').forEach(function (el) {
                el.dataset.custAreaId = newAreaId;
                var variant = el.dataset.areaVariant || 'badge';
                var areaTitle = newCode ? (newName ? (newCode + ' — ' + newName) : newCode) : '';
                if (variant === 'profile') {
                    var label = areaTitle || 'Set Area';
                    el.innerHTML = '<i class="bi bi-map"></i> ' + label.replace(/[&<>"']/g, function (c) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                    });
                    el.title = areaTitle ? (areaTitle + ' · Click to change area') : 'Click to assign area';
                } else {
                    el.textContent = newCode || '+ Area';
                    el.title = areaTitle ? (areaTitle + ' · Click to change area') : 'Click to assign area';
                    el.classList.toggle('opacity-75', !newCode);
                }
            });

            if (window.showToast) {
                window.showToast(newCode ? ('Area changed to ' + newCode + '.') : 'Customer area cleared.', 'success');
            }

            if (new URLSearchParams(window.location.search).get('area_id')) {
                if (window.App) window.App.navigate(window.location.href, { push: false });
                else window.location.reload();
            }
        })
        .catch(function () {
            alert('Failed to update customer area.');
        })
        .finally(function () {
            saveBtn.disabled = false;
        });
    });
})();

/* ═══════════════════════════════════════════════════════════════════════
   Global Quick Customer Collectability / Trust Flag Modal Handler
   ═══════════════════════════════════════════════════════════════════════ */
(function () {
    var modalEl = document.getElementById('changeCollectabilityModal');
    if (!modalEl) return;

    var formEl     = document.getElementById('changeCollectabilityForm');
    var custIdInp  = document.getElementById('changeFlagCustomerId');
    var custNameEl = document.getElementById('changeFlagCustName');
    var saveBtn    = document.getElementById('changeFlagSaveBtn');
    var csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content || '';

    window.openChangeCollectabilityModal = function (opts) {
        if (!opts || !opts.id) return;
        custIdInp.value = opts.id;
        custNameEl.textContent = opts.name || 'Customer';
        var curManual = opts.manualFlag !== undefined ? String(opts.manualFlag) : '';
        formEl.querySelectorAll('input[name="payment_flag_opt"]').forEach(function (radio) {
            radio.checked = radio.value === curManual;
        });
        var bsModal = window.bootstrap && bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal && bsModal.show();
    };

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-change-flag]');
        if (!trigger) return;
        e.preventDefault();
        e.stopPropagation();
        window.openChangeCollectabilityModal({
            id: trigger.dataset.custId,
            name: trigger.dataset.custName,
            manualFlag: trigger.dataset.manualFlag || '',
        });
    });

    formEl && formEl.addEventListener('submit', function (e) {
        e.preventDefault();
        var cid = custIdInp.value;
        if (!cid) return;
        var checked = formEl.querySelector('input[name="payment_flag_opt"]:checked');
        var val = checked ? checked.value : '';
        saveBtn.disabled = true;

        fetch('/customers/' + cid + '/collectability', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                _method: 'PATCH',
                payment_flag: val === '' ? null : val
            })
        })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
        .then(function (data) {
            var bsModal = window.bootstrap && bootstrap.Modal.getInstance(modalEl);
            bsModal && bsModal.hide();

            var meta = data.meta || {};
            var modeLabel = data.is_manual ? 'Manual' : 'Auto';
            var manualVal = data.is_manual ? (val || (data.flag === 'not_payable' ? 'not_payable' : '')) : '';

            // Instant in-place badge update (avoids a slow full-page reload)
            document.querySelectorAll('[data-change-flag][data-cust-id="' + cid + '"]').forEach(function (el) {
                el.dataset.manualFlag = manualVal;
                if (meta.soft_class) {
                    el.className = el.className
                        .replace(/\bbadge-soft--(success|warning|danger|blue|muted|violet)\b/g, '')
                        .trim() + ' ' + meta.soft_class;
                }
                if (meta.short) {
                    el.textContent = meta.short;
                }
                if (meta.label) {
                    el.title = 'Trust Flag: ' + meta.label + ' (' + modeLabel + ') — click to change';
                }
            });

            if (window.showToast) {
                window.showToast('Updated flag to ' + (meta.label ? meta.label : 'Auto') + '.', 'success');
            }

            var qp = new URLSearchParams(window.location.search);
            var onCustomerSummaryPage = window.location.pathname === '/customers' || window.location.pathname === '/customers/report';
            var hasFlagFilter = Boolean(qp.get('trust_flag') || qp.get('missing') || qp.getAll('status[]').indexOf('missing') !== -1);
            if (onCustomerSummaryPage || hasFlagFilter) {
                if (window.App) {
                    window.App.savePageState && window.App.savePageState();
                    window.App.navigate(window.location.href, { push: false });
                } else {
                    window.location.reload();
                }
            }
        })
        .catch(function () {
            alert('Failed to update customer payment flag.');
        })
        .finally(function () {
            saveBtn.disabled = false;
        });
    });
})();
</script>
</body>
</html>
@endif
