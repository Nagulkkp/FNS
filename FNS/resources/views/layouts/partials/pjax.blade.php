<style>
    #pjax-progress {
        position: fixed; top: 0; left: 0; height: 3px; width: 0;
        background: var(--brand, #0f766e); z-index: 2000; opacity: 0;
        box-shadow: 0 0 8px color-mix(in srgb, var(--brand, #0f766e) 60%, transparent);
        pointer-events: none;
    }
    #pjax-progress.running { width: 85%; opacity: 1; transition: width 6s cubic-bezier(.1,.7,.3,1); }
    #pjax-progress.done    { width: 100%; opacity: 0; transition: width .2s ease, opacity .25s ease .1s; }
    #app-content.pjax-loading { opacity: .55; pointer-events: none; transition: opacity .15s ease; }
    .fns-return-highlight, tr.fns-return-highlight > td {
        background: #ecfdf5 !important;
        transition: background 1.4s ease;
    }
</style>
<script>
/**
 * App + lightweight PJAX navigation layer.
 *
 * Goal: SPA-like navigation (menu clicks, filters, search, pagination, CRUD
 * submits) with NO full-page reload — while never breaking the existing flow.
 * Anything it can't safely handle falls back to a normal browser navigation.
 *
 *  - GET links / GET forms  -> fetch + swap #app-content (history pushState)
 *  - POST/PUT/DELETE forms  -> fetch (follows Laravel's redirect-with-flash /
 *                              redirect-back-with-errors) + swap
 *  - Re-executes page scripts (the @@stack block) and re-inits layout widgets after swap
 *  - Opt out anywhere with  data-no-pjax  (links, forms, or any ancestor)
 */
(function () {
    'use strict';

    var App = (window.App = window.App || {});
    var content    = document.getElementById('app-content');
    var scriptsBox = document.getElementById('app-page-scripts');

    /* ── Progress bar ───────────────────────────────────────────── */
    var bar;
    function showProgress() {
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'pjax-progress';
            document.body.appendChild(bar);
        }
        bar.className = '';
        // force reflow so the transition restarts
        // eslint-disable-next-line no-unused-expressions
        bar.offsetWidth;
        bar.classList.add('running');
        if (content) content.classList.add('pjax-loading');
    }
    function hideProgress() {
        if (content) content.classList.remove('pjax-loading');
        if (!bar) return;
        bar.classList.add('done');
        var b = bar;
        setTimeout(function () { b.classList.remove('running', 'done'); }, 250);
    }

    /* ── Layout widgets that must (re)init after every swap ─────── */
    App.initPage = function () {
        var bs = window.bootstrap;
        if (bs) {
            document.querySelectorAll('.rating-pop').forEach(function (el) {
                if (bs.Popover.getInstance(el)) return;
                var tpl = el.querySelector('.rating-pop-tpl');
                if (!tpl) return;
                new bs.Popover(el, {
                    html: true, sanitize: false, trigger: 'focus', placement: 'auto',
                    customClass: 'rating-detail-popover', content: tpl.innerHTML,
                });
            });
        }
        initSortableTables();
        if (App.initSearchableSelects) App.initSearchableSelects();
        document.querySelectorAll('[data-toast-msg]:not([data-toast-shown])').forEach(function (el) {
            el.dataset.toastShown = '1';
            if (window.showToast) window.showToast(el.dataset.toastMsg, el.dataset.toastType || 'success');
        });
    };

    function initSortableTables() {
        document.querySelectorAll('table[data-sortable]').forEach(function (table) {
            if (table.dataset.sortBound) return;
            table.dataset.sortBound = '1';
            var headers = table.querySelectorAll('thead th[data-col]');
            headers.forEach(function (th) {
                th.style.cursor = 'pointer';
                th.style.userSelect = 'none';
                th.addEventListener('click', function () {
                    var colIdx    = parseInt(th.getAttribute('data-col'), 10);
                    var ascending = th.dataset.sortDir !== 'asc';
                    var tbody     = table.querySelector('tbody');
                    var rows      = Array.from(tbody.querySelectorAll('tr'));
                    if (rows.length === 1 && rows[0].querySelector('td[colspan]')) return;
                    headers.forEach(function (h) {
                        h.dataset.sortDir = '';
                        var icon = h.querySelector('.sort-icon');
                        if (icon) { icon.textContent = ''; icon.className = 'sort-icon text-muted small'; }
                    });
                    th.dataset.sortDir = ascending ? 'asc' : 'desc';
                    var sortIcon = th.querySelector('.sort-icon');
                    if (sortIcon) {
                        sortIcon.textContent = ascending ? ' ↑' : ' ↓';
                        sortIcon.className   = 'sort-icon small text-brand';
                    }
                    rows.sort(function (a, b) {
                        var aCell = a.querySelectorAll('td')[colIdx];
                        var bCell = b.querySelectorAll('td')[colIdx];
                        if (!aCell || !bCell) return 0;
                        var aVal = aCell.getAttribute('data-sort-val') || aCell.textContent.trim();
                        var bVal = bCell.getAttribute('data-sort-val') || bCell.textContent.trim();
                        var aNum = parseFloat(aVal.replace(/[^0-9.\-]/g, ''));
                        var bNum = parseFloat(bVal.replace(/[^0-9.\-]/g, ''));
                        var cmp = (!isNaN(aNum) && !isNaN(bNum))
                            ? aNum - bNum
                            : aVal.localeCompare(bVal, undefined, { sensitivity: 'base' });
                        return ascending ? cmp : -cmp;
                    });
                    rows.forEach(function (row) { tbody.appendChild(row); });
                });
            });
        });
    }

    /* ── One-time global bindings (survive swaps via delegation) ── */
    function bindOnce() {
        // Sidebar toggle (mobile drawer + desktop collapse)
        var sidebar  = document.getElementById('appSidebar');
        var backdrop = document.getElementById('drawerBackdrop');
        var toggle   = document.getElementById('drawerToggle');
        var shell    = document.querySelector('.app-shell');

        // Restore desktop collapse state
        if (window.innerWidth >= 1024 && localStorage.getItem('sidebarCollapsed') === '1') {
            shell && shell.classList.add('sidebar-collapsed');
        }

        function closeDrawer() { sidebar && sidebar.classList.remove('open'); backdrop && backdrop.classList.remove('show'); }
        toggle && toggle.addEventListener('click', function () {
            if (window.innerWidth < 1024) {
                sidebar && sidebar.classList.add('open');
                backdrop && backdrop.classList.add('show');
            } else {
                shell && shell.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', (shell && shell.classList.contains('sidebar-collapsed')) ? '1' : '0');
            }
        });
        backdrop && backdrop.addEventListener('click', closeDrawer);
        sidebar && sidebar.addEventListener('click', function (e) {
            if (window.innerWidth < 1024 && e.target.closest('a.nav-link')) closeDrawer();
        });

        bindPartyHoverCard();

        // Delegated lazy Bootstrap tooltips (avoids 500+ synchronous allocations on every PJAX swap)
        document.addEventListener('mouseover', function (e) {
            var el = e.target.closest && e.target.closest('[data-bs-toggle="tooltip"]');
            if (!el || !window.bootstrap) return;
            var inst = bootstrap.Tooltip.getInstance(el);
            if (!inst) {
                inst = new bootstrap.Tooltip(el, { trigger: 'hover' });
                inst.show();
            }
        }, true);

        // PJAX interceptors — bubble phase + defaultPrevented check, so any
        // page-level handler that calls preventDefault (inline AJAX forms,
        // bespoke filters/pagination) takes precedence and the engine stands down.
        document.addEventListener('click', onLinkClick);
        document.addEventListener('submit', onSubmit);
        window.addEventListener('popstate', function () { App.navigate(location.href, { push: false, isBack: true }); });

        // Prefetch sidebar / bottom-nav links on hover or touchstart for instant clicks
        function schedulePrefetch(e) {
            var a = e.target && e.target.closest ? e.target.closest('.sidebar a.nav-link, .bottom-nav a') : null;
            if (!a || a.target || a.hasAttribute('download') || a.closest('[data-no-pjax]')) return;
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#') return;
            var u;
            try { u = new URL(href, location.href); } catch (_) { return; }
            if (u.origin !== location.origin) return;
            var key = u.pathname + u.search;
            if (key === getCurrentRelUrl() || getCachedHtml(key)) return;
            clearTimeout(prefetchTimer);
            prefetchTimer = setTimeout(function () { prefetchUrl(u.href, key); }, e.type === 'touchstart' ? 0 : 120);
        }
        document.addEventListener('mouseenter', schedulePrefetch, true);
        document.addEventListener('touchstart', schedulePrefetch, { capture: true, passive: true });
        document.addEventListener('mouseleave', function () { clearTimeout(prefetchTimer); }, true);
    }

    function bindPartyHoverCard() {
        var phc = document.getElementById('partyHoverCard');
        if (!phc) return;
        var phcTimer = null;

        function phcShow(av) {
            clearTimeout(phcTimer);
            var d = av.dataset;
            phc.querySelector('.phc-av').textContent     = av.textContent.trim();
            phc.querySelector('.phc-av').style.background = d.balanceColor || 'var(--brand)';
            phc.querySelector('.phc-name').textContent   = d.name || '—';
            phc.querySelector('.phc-code').textContent   = d.code || '';
            var pr = phc.querySelector('.phc-phone-row');
            phc.querySelector('.phc-phone').textContent  = d.phone || '—';
            pr.style.display = d.phone ? '' : 'none';
            var pa = phc.querySelector('.phc-area-row');
            phc.querySelector('.phc-area').textContent   = d.area || '—';
            pa.style.display = d.area ? '' : 'none';
            var ps = phc.querySelector('.phc-status-row');
            var st = d.status || '';
            phc.querySelector('.phc-status').textContent = st ? st.charAt(0).toUpperCase() + st.slice(1) : '—';
            ps.style.display = st ? '' : 'none';
            var br = phc.querySelector('.phc-balance-row');
            var bv = phc.querySelector('.phc-balance');
            if (d.balance && d.balanceType) {
                bv.textContent   = d.balance + ' · ' + d.balanceType;
                bv.style.color   = d.balanceColor || '#6b7280';
                br.style.display = '';
            } else { br.style.display = 'none'; }
            phc.style.display = 'block';
            phcPos(av);
        }
        function phcPos(av) {
            var r = av.getBoundingClientRect();
            var top = r.top + window.scrollY, left = r.right + 8;
            phc.style.left = '-9999px'; phc.style.top = '-9999px'; phc.style.display = 'block';
            var cw = phc.offsetWidth || 220, ch = phc.offsetHeight || 180;
            if (left + cw > window.innerWidth - 8) left = r.left - cw - 8;
            if (r.top + ch > window.innerHeight - 8) top = r.bottom + window.scrollY - ch;
            phc.style.left = Math.max(4, left) + 'px';
            phc.style.top  = Math.max(4, top)  + 'px';
        }
        document.addEventListener('mouseover', function (e) {
            var av = e.target.closest('.party-avatar-pop');
            if (av) { phcShow(av); return; }
            if (!e.target.closest('#partyHoverCard') && !e.target.closest('.party-avatar-pop')) {
                phcTimer = setTimeout(function () { phc.style.display = 'none'; }, 120);
            }
        });
        document.addEventListener('mouseout', function (e) {
            if (e.target.closest('.party-avatar-pop')) {
                phcTimer = setTimeout(function () { phc.style.display = 'none'; }, 120);
            }
        });
        document.addEventListener('click', function (e) {
            var av = e.target.closest('.party-avatar-pop');
            if (av) {
                if (phc.style.display !== 'none' && phc._av === av) { phc.style.display = 'none'; phc._av = null; }
                else { phc._av = av; phcShow(av); }
                return;
            }
            if (!e.target.closest('#partyHoverCard')) { phc.style.display = 'none'; phc._av = null; }
        });
    }

    var NAV_STACK_KEY = 'fns:navStack';
    var SCROLL_CONTAINERS_SEL = '.collection-scroll-wrap, .khata-customer-list, #khataDetailContent, .table-responsive';

    function getCurrentRelUrl() {
        return location.pathname + location.search;
    }

    function readNavStack() {
        try {
            var arr = JSON.parse(sessionStorage.getItem(NAV_STACK_KEY) || '[]');
            return Array.isArray(arr) ? arr : [];
        } catch (_) { return []; }
    }

    function writeNavStack(arr) {
        try {
            if (arr.length > 40) arr = arr.slice(arr.length - 40);
            sessionStorage.setItem(NAV_STACK_KEY, JSON.stringify(arr));
        } catch (_) {}
    }

    function pushNavUrl(relUrl) {
        if (!relUrl || typeof relUrl !== 'string' || relUrl.charAt(0) !== '/') return;
        var stack = readNavStack();
        if (stack[stack.length - 1] !== relUrl) {
            stack.push(relUrl);
            writeNavStack(stack);
        }
    }

    function saveUniversalPageState(triggerEl) {
        try {
            var cur = getCurrentRelUrl();
            var containers = [];
            document.querySelectorAll(SCROLL_CONTAINERS_SEL).forEach(function (el, idx) {
                if (el.scrollTop > 0 || el.scrollLeft > 0) {
                    containers.push({ idx: idx, top: el.scrollTop, left: el.scrollLeft });
                }
            });
            var row = triggerEl && triggerEl.closest
                ? triggerEl.closest('tr[id], tr[data-loan], .khata-customer-item[data-id], [data-cust-id]')
                : null;
            var rowHint = null;
            if (row) {
                if (row.id) rowHint = '#' + row.id;
                else if (row.dataset.loan) rowHint = 'tr[data-loan="' + row.dataset.loan + '"]';
                else if (row.dataset.id) rowHint = '.khata-customer-item[data-id="' + row.dataset.id + '"]';
            }
            var linkHref = (triggerEl && triggerEl.getAttribute) ? triggerEl.getAttribute('href') : null;
            sessionStorage.setItem('fns:pageState:' + cur, JSON.stringify({
                windowScrollY: window.scrollY || 0,
                containers: containers,
                rowHint: rowHint,
                linkHref: linkHref
            }));
        } catch (_) {}
        if (typeof window.__fnsSaveListState === 'function') {
            window.__fnsSaveListState(triggerEl);
        }
    }

    function restoreUniversalPageState() {
        var cur = getCurrentRelUrl();
        var customRestored = (typeof window.__fnsRestoreListState === 'function')
            ? Boolean(window.__fnsRestoreListState())
            : false;

        var saved = null;
        try {
            var raw = sessionStorage.getItem('fns:pageState:' + cur);
            if (raw) saved = JSON.parse(raw);
        } catch (_) {}

        if (!saved) return customRestored;

        var nodes = document.querySelectorAll(SCROLL_CONTAINERS_SEL);
        var restoredContainerScroll = false;
        if (!customRestored && Array.isArray(saved.containers)) {
            saved.containers.forEach(function (c) {
                var target = nodes[c.idx];
                if (target) {
                    target.scrollTop = c.top || 0;
                    target.scrollLeft = c.left || 0;
                    if (c.top > 0) restoredContainerScroll = true;
                }
            });
        }

        if (!customRestored && typeof saved.windowScrollY === 'number' && saved.windowScrollY > 0) {
            window.scrollTo(0, saved.windowScrollY);
        }

        var highlightEl = null;
        if (saved.rowHint) {
            try { highlightEl = document.querySelector(saved.rowHint); } catch (_) {}
        }
        if (!highlightEl && saved.linkHref) {
            try {
                var anchors = document.querySelectorAll('#app-content a[href]');
                for (var i = 0; i < anchors.length; i++) {
                    if (anchors[i].getAttribute('href') === saved.linkHref) {
                        highlightEl = anchors[i].closest('tr, .card, .list-group-item, .khata-customer-item') || anchors[i];
                        break;
                    }
                }
            } catch (_) {}
        }

        if (highlightEl) {
            if (!customRestored && !(saved.windowScrollY > 0) && !restoredContainerScroll) {
                highlightEl.scrollIntoView({ block: 'center' });
            }
            highlightEl.classList.add('fns-return-highlight');
            setTimeout(function () { highlightEl.classList.remove('fns-return-highlight'); }, 2200);
        }

        return customRestored || restoredContainerScroll || (saved.windowScrollY > 0) || Boolean(highlightEl);
    }

    App.savePageState = saveUniversalPageState;
    App.goBack = function (fallbackUrl, explicitReturnTo) {
        var cur = getCurrentRelUrl();
        var target = null;
        if (explicitReturnTo && typeof explicitReturnTo === 'string' && explicitReturnTo.charAt(0) === '/' && explicitReturnTo.indexOf('//') !== 0 && explicitReturnTo !== cur) {
            target = explicitReturnTo;
        }
        if (!target) {
            var stack = readNavStack();
            while (stack.length && stack[stack.length - 1] === cur) {
                stack.pop();
            }
            if (stack.length) {
                target = stack.pop();
            }
            writeNavStack(stack);
        }
        if (!target) {
            target = fallbackUrl || '/dashboard';
        }
        App.navigate(target, { push: true, isBack: true });
    };

    /* ── Interceptors ──────────────────────────────────────────── */
    function onLinkClick(e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest('a');
        if (!a || a.target || a.hasAttribute('download') || a.closest('[data-no-pjax]')) return;
        if (a.getAttribute('rel') === 'external') return;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        var url;
        try { url = new URL(href, location.href); } catch (_) { return; }
        if (url.origin !== location.origin) return;
        // pure in-page hash change -> let the browser handle it
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
        e.preventDefault();

        if (a.hasAttribute('data-smart-back')) {
            var attrHref = a.getAttribute('href') || '';
            var fallback = a.dataset.fallbackUrl || attrHref || '/dashboard';
            var explicit = (attrHref && (!a.dataset.fallbackUrl || attrHref !== a.dataset.fallbackUrl))
                ? (url.pathname + url.search)
                : null;
            App.goBack(fallback, explicit);
            return;
        }

        saveUniversalPageState(a);
        pushNavUrl(getCurrentRelUrl());

        // Preserve exact origin page (filters, pagination, scroll) when drilling into inner detail/edit/create pages
        var curPath = location.pathname;
        if (!a.closest('.sidebar, .bottom-nav, .topbar') && url.pathname !== curPath) {
            var isDrillTarget = /^\/(customers|suppliers|loans|ledgers|transactions|reminders|areas|users|import)\//.test(url.pathname)
                || url.pathname === '/customers/report'
                || url.pathname === '/profile'
                || url.pathname === '/settings';
            if (isDrillTarget && !url.searchParams.has('return_to')) {
                url.searchParams.set('return_to', getCurrentRelUrl());
            }
            if (curPath === '/collections' && /^\/customers\/\d+/.test(url.pathname) && !url.searchParams.has('from')) {
                url.searchParams.set('from', 'collections');
            }
        }

        App.navigate(url.href, { push: true });
    }

    function onSubmit(e) {
        if (e.defaultPrevented) return;
        var form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.target || form.hasAttribute('data-no-pjax') || form.closest('[data-no-pjax]')) return;
        var action = form.getAttribute('action') || location.href;
        var url;
        try { url = new URL(action, location.href); } catch (_) { return; }
        if (url.origin !== location.origin) return;
        e.preventDefault();
        App.submit(form);
    }

    /* ── In-memory PJAX cache (cleared on ANY write/mutation) ─── */
    var PJAX_CACHE_MAX = 20;
    var PJAX_CACHE_TTL = 45000; // 45s — safe for instant Back/menu clicks
    var pjaxCache = new Map();
    var pjaxCacheGen = 0;
    var prefetchInflight = new Set();
    var activeNavKey = null;
    var prefetchTimer = null;

    function getCacheKey(url) {
        try {
            var u = new URL(url, location.origin);
            return u.pathname + u.search;
        } catch (_) {
            return null;
        }
    }

    function getCachedHtml(key) {
        if (!key) return null;
        var hit = pjaxCache.get(key);
        if (!hit) return null;
        if (Date.now() - hit.ts > PJAX_CACHE_TTL) {
            pjaxCache.delete(key);
            return null;
        }
        // refresh LRU order
        pjaxCache.delete(key);
        pjaxCache.set(key, hit);
        return hit;
    }

    function setCachedHtml(key, html, finalUrl, gen) {
        if (gen !== undefined && gen !== pjaxCacheGen) return;
        if (!key || !html || html.length > 2 * 1024 * 1024) return;
        pjaxCache.set(key, { html: html, url: finalUrl, ts: Date.now() });
        while (pjaxCache.size > PJAX_CACHE_MAX) {
            var oldest = pjaxCache.keys().next().value;
            pjaxCache.delete(oldest);
        }
    }

    App.clearPjaxCache = function () {
        pjaxCacheGen++;
        pjaxCache.clear();
    };

    // Auto-invalidate PJAX cache on ANY same-origin non-GET fetch (collect, edit, delete, area, flag, pin, etc.)
    if (window.fetch && !window.__fnsFetchWrapped) {
        window.__fnsFetchWrapped = true;
        var _origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            var isMutation = false;
            try {
                var method = ((init && init.method) || (input && input.method) || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD') {
                    var reqUrl = typeof input === 'string' ? input : (input && input.url) || '';
                    var parsed = new URL(reqUrl, location.origin);
                    if (parsed.origin === location.origin) {
                        isMutation = true;
                        pjaxCacheGen++;
                        pjaxCache.clear();
                    }
                }
            } catch (_) {}
            var res = _origFetch(input, init);
            if (isMutation && res && typeof res.finally === 'function') {
                return res.finally(function () {
                    pjaxCacheGen++;
                    pjaxCache.clear();
                });
            }
            return res;
        };
    }

    function prefetchUrl(url, key) {
        if (!key || key === activeNavKey || getCachedHtml(key) || prefetchInflight.has(key)) return;
        var gen = pjaxCacheGen;
        prefetchInflight.add(key);
        var f = _origFetch || fetch;
        f(url, {
            headers: { 'X-PJAX': 'true', 'X-PJAX-Prefetch': '1' },
            credentials: 'same-origin',
            priority: 'low',
        })
            .then(function (res) {
                var ct = res.headers.get('Content-Type') || '';
                if (!res.ok || !ct.toLowerCase().includes('text/html')) return null;
                return res.text().then(function (html) {
                    if (html.indexOf('id="app-content"') !== -1 && html.indexOf('data-toast-msg=') === -1) {
                        setCachedHtml(getCacheKey(res.url || url), html, res.url || url, gen);
                    }
                });
            })
            .catch(function () {})
            .finally(function () { prefetchInflight.delete(key); });
    }

    /* ── Core navigation ───────────────────────────────────────── */
    var activeNavCtrl = null;
    App.navigate = function (url, opts) {
        opts = opts || {};
        clearTimeout(prefetchTimer);
        if (activeNavCtrl && typeof activeNavCtrl.abort === 'function') {
            activeNavCtrl.abort();
        }
        var cacheKey = getCacheKey(url);
        if (!opts.bypassCache && cacheKey) {
            var cached = getCachedHtml(cacheKey);
            if (cached) {
                var cDoc = new DOMParser().parseFromString(cached.html, 'text/html');
                if (cDoc.getElementById('app-content')) {
                    activeNavKey = null;
                    swap(cDoc, cached.url || url, opts);
                    return;
                }
                pjaxCache.delete(cacheKey);
            }
        }
        var reqGen = pjaxCacheGen;
        activeNavKey = cacheKey;
        activeNavCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        showProgress();
        fetch(url, {
            headers: { 'X-PJAX': 'true' },
            credentials: 'same-origin',
            signal: activeNavCtrl ? activeNavCtrl.signal : undefined,
        })
            .then(function (res) { return handleResponse(res, url, true, reqGen); })
            .then(function (r) { activeNavKey = null; if (r) swap(r.doc, r.url, opts); })
            .catch(function (err) {
                activeNavKey = null;
                if (err && err.name === 'AbortError') return;
                hardNav(url);
            });
    };

    App.submit = function (form) {
        var method = (form.getAttribute('method') || 'get').toUpperCase();
        var rawAction = form.getAttribute('action');
        if (method === 'GET') {
            var baseUrl = rawAction || location.pathname;
            var cleanParams = new URLSearchParams();
            new FormData(form).forEach(function (val, key) {
                if (typeof val === 'string' && val.trim() !== '') {
                    cleanParams.append(key, val);
                }
            });
            var qs = cleanParams.toString();
            var sep = baseUrl.indexOf('?') >= 0 ? '&' : '?';
            App.navigate(qs ? baseUrl + sep + qs : baseUrl, { push: true });
            return;
        }
        var action = rawAction || location.href;
        pjaxCacheGen++;
        pjaxCache.clear();
        showProgress();
        var submitter = form.querySelector('button[type="submit"], input[type="submit"], button:not([type])');
        if (submitter) submitter.disabled = true;
        fetch(action, {
            method: 'POST',                       // real verb spoofed via _method
            body: new FormData(form),
            headers: { 'X-PJAX': 'true' },        // NB: no X-Requested-With/Accept-json,
            credentials: 'same-origin',           // so Laravel keeps redirect-with-errors flow
        })
            .then(function (res) { return handleResponse(res, action, false, pjaxCacheGen); })
            .then(function (r) {
                if (submitter) submitter.disabled = false;
                if (r) swap(r.doc, r.url, { push: true });
            })
            .catch(function () {
                if (submitter) submitter.disabled = false;
                form.submit(); // native fallback (does not retrigger this handler)
            });
    };

    function handleResponse(res, fallbackUrl, shouldCache, reqGen) {
        var ct = res.headers.get('Content-Type') || '';
        if (!ct.toLowerCase().includes('text/html')) { hardNav(res.url || fallbackUrl); return null; }
        return res.text().then(function (html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');
            // Different layout (e.g. login after session timeout) -> full load
            if (!doc.getElementById('app-content')) { hardNav(res.url || fallbackUrl); return null; }
            var finalUrl = res.url || fallbackUrl;
            // Cache clean GET HTML responses (skip flash-message responses)
            if (shouldCache && res.ok && html.indexOf('data-toast-msg=') === -1) {
                setCachedHtml(getCacheKey(finalUrl), html, finalUrl, reqGen);
            }
            return { doc: doc, url: finalUrl };
        });
    }

    function cleanupOpenModals() {
        try {
            document.querySelectorAll('.modal.show').forEach(function (el) {
                if (window.bootstrap && bootstrap.Modal) {
                    var inst = bootstrap.Modal.getInstance(el);
                    if (inst) { inst.hide(); }
                }
                el.classList.remove('show');
                el.style.display = 'none';
                el.setAttribute('aria-hidden', 'true');
            });
            document.querySelectorAll('.modal-backdrop').forEach(function (b) { b.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
        } catch (e) {}
    }

    function swap(doc, finalUrl, opts) {
        cleanupOpenModals();
        window.__fnsSaveListState = null;
        window.__fnsRestoreListState = null;

        content.innerHTML = doc.getElementById('app-content').innerHTML;

        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            window.Alpine.initTree(content);
        }

        if (doc.title) document.title = doc.title;
        var nt = doc.querySelector('.page-title'), ct = document.querySelector('.page-title');
        if (nt && ct) ct.textContent = nt.textContent;

        runScripts(doc.getElementById('app-page-scripts'));

        if (opts.push !== false) {
            history.pushState({ pjax: true }, '', finalUrl);
            if (!opts.isBack) {
                try {
                    var fu = new URL(finalUrl, location.origin);
                    pushNavUrl(fu.pathname + fu.search);
                } catch (_) {}
            }
        }

        updateActiveNav();
        var isDash  = location.pathname === '/dashboard' || location.pathname === '/';
        var backBtn = document.getElementById('mobileBackBtn');
        var drawBtn = document.getElementById('drawerToggle');
        if (backBtn) backBtn.classList.toggle('d-none', isDash);
        if (drawBtn) {
            drawBtn.classList.toggle('d-inline-flex', isDash);
            drawBtn.classList.toggle('d-none', !isDash);
            drawBtn.classList.toggle('d-lg-inline-flex', !isDash);
        }
        App.initPage();
        var restored = restoreUniversalPageState();
        if (!restored) window.scrollTo(0, 0);
        hideProgress();
    }

    function runScripts(box) {
        if (!scriptsBox) return;
        scriptsBox.innerHTML = '';
        if (!box) return;
        var list = Array.prototype.slice.call(box.querySelectorAll('script'));
        (function next(i) {
            if (i >= list.length) return;
            var old = list[i];
            var s = document.createElement('script');
            for (var j = 0; j < old.attributes.length; j++) {
                s.setAttribute(old.attributes[j].name, old.attributes[j].value);
            }
            if (old.src) {
                s.async = false;
                s.onload = s.onerror = function () { next(i + 1); };
                scriptsBox.appendChild(s);
            } else {
                s.textContent = old.textContent;
                scriptsBox.appendChild(s);
                next(i + 1);
            }
        })(0);
    }

    function updateActiveNav() {
        var path = location.pathname;
        var params = new URLSearchParams(location.search);
        var from = params.get('from');
        var retPath = '';
        try {
            if (params.get('return_to')) {
                retPath = new URL(params.get('return_to'), location.origin).pathname;
            }
        } catch (_) {}

        var isCustDetail = /^\/customers\/\d+(\/|$)/.test(path);
        var fromSimpleCollections = isCustDetail && (retPath === '/collections/simple' || retPath.indexOf('/collections/simple/') === 0);
        var fromCollections = isCustDetail && !fromSimpleCollections && (from === 'collections' || retPath.indexOf('/collections') === 0);
        var fromNonCustomers = isCustDetail && ((from && from !== 'customers') || (retPath && retPath.indexOf('/customers') !== 0));

        document.querySelectorAll('.sidebar .nav-link, .bottom-nav a').forEach(function (a) {
            var href = a.getAttribute('href');
            if (!href) return;
            var lp;
            try { lp = new URL(href, location.origin).pathname; } catch (_) { return; }

            var active;
            if (fromSimpleCollections && lp === '/collections/simple') {
                active = true;
            } else if (fromSimpleCollections && lp === '/collections') {
                active = false;
            } else if (fromCollections && lp === '/collections') {
                active = true;
            } else if (fromNonCustomers && lp === '/customers') {
                active = false;
            } else if (fromNonCustomers && retPath && (retPath === lp || (lp !== '/' && retPath.indexOf(lp + '/') === 0))) {
                active = true;
            } else if (lp === '/collections' && (path === '/collections/simple' || path.indexOf('/collections/simple/') === 0)) {
                active = false;
            } else if (lp === '/collections' && path.indexOf('/loans/') === 0) {
                active = true;
            } else {
                active = path === lp || (lp !== '/' && path.indexOf(lp + '/') === 0);
            }
            a.classList.toggle('active', active);
        });
    }

    function hardNav(url) { hideProgress(); window.location.assign(url); }

    /* ── Boot ──────────────────────────────────────────────────── */
    function start() {
        bindOnce();
        App.initPage();
        pushNavUrl(getCurrentRelUrl());
        restoreUniversalPageState();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
</script>
