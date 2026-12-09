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

@include('layouts.partials.pjax')

<script>
(function () {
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
    var qcSelectedBadge= document.getElementById('qcSelectedBadge');
    var qcSelectedName = document.getElementById('qcSelectedName');
    var qcSelectedMeta = document.getElementById('qcSelectedMeta');
    var qcChangeCustBtn= document.getElementById('qcChangeCustBtn');
    var qcAmountInput  = document.getElementById('qcAmountInput');
    var qcUseSuggested = document.getElementById('qcUseSuggestedBtn');
    var qcSubmitBtn    = document.getElementById('qcSubmitBtn');
    var qcLat          = document.getElementById('qcLat');
    var qcLng          = document.getElementById('qcLng');
    var qcGpsStatus    = document.getElementById('qcGpsStatus');
    var qcDoneDetails  = document.getElementById('qcDoneDetails');
    var qcWhatsappBtn  = document.getElementById('qcWhatsappBtn');
    var qcAnotherBtn   = document.getElementById('qcAnotherBtn');
    var csrfToken      = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var searchTimer    = null;

    function resetQuickCollect() {
        qcForm.classList.remove('d-none');
        qcSuccessView.classList.add('d-none');
        qcCustomerId.value = '';
        qcAmountInput.value = '';
        qcSelectedBadge.classList.add('d-none');
        qcCustomerList.classList.remove('d-none');
        qcUseSuggested.classList.add('d-none');
        qcSearchInput.value = '';
        qcSubmitBtn.disabled = false;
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
            qcDoneDetails.textContent = data.customer_name + ' · Paid ' + data.amount_formatted + ' (' + data.collected_at + ') · Remaining: ' + data.remaining_formatted;
            if (data.whatsapp_url) {
                qcWhatsappBtn.href = data.whatsapp_url;
                qcWhatsappBtn.classList.remove('d-none');
            } else {
                qcWhatsappBtn.classList.add('d-none');
            }
        })
        .catch(function () {
            alert('Could not save collection. Please check the amount and try again.');
        })
        .finally(function () {
            qcSubmitBtn.disabled = false;
            qcSubmitBtn.innerHTML = origBtnHtml;
        });
    });
})();
</script>
</body>
</html>
