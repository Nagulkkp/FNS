<style>
    .ss-wrap {
        position: relative;
        display: block;
        width: 100%;
    }
    .ss-native {
        position: absolute !important;
        inset: 0 !important;
        width: 100% !important;
        height: 100% !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        opacity: 0 !important;
        pointer-events: none !important;
        z-index: -1 !important;
    }
    .ss-btn {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        text-align: left;
        cursor: pointer;
        background-color: #fff;
        color: #1e293b;
        gap: .4rem;
    }
    .ss-btn:disabled,
    .ss-btn.is-disabled {
        background-color: #e9ecef;
        opacity: .75;
        cursor: not-allowed;
    }
    .ss-btn-text {
        flex: 1 1 auto;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .ss-btn.is-placeholder .ss-btn-text {
        color: #64748b;
    }
    .ss-menu {
        position: fixed;
        z-index: 1095;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: .65rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .16);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }
    .ss-menu.is-open {
        display: flex;
    }
    .ss-search-box {
        padding: .45rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        position: relative;
    }
    .ss-search-box i {
        position: absolute;
        left: .95rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: .8rem;
        pointer-events: none;
    }
    .ss-search-input {
        padding-left: 1.75rem !important;
        font-size: .82rem;
        border-radius: .45rem;
    }
    .ss-list {
        max-height: 240px;
        overflow-y: auto;
        padding: .25rem;
    }
    .ss-opt {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        width: 100%;
        border: 0;
        background: transparent;
        text-align: left;
        padding: .42rem .6rem;
        border-radius: .4rem;
        font-size: .84rem;
        color: #1e293b;
        cursor: pointer;
    }
    .ss-opt:hover,
    .ss-opt.is-highlighted {
        background: #f1f5f9;
    }
    .ss-opt.is-selected {
        background: color-mix(in srgb, var(--brand, #0f766e) 12%, white);
        color: var(--brand, #0f766e);
        font-weight: 600;
    }
    .ss-opt:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .ss-opt-label {
        flex: 1 1 auto;
        min-width: 0;
        word-break: break-word;
    }
    .ss-empty {
        padding: .75rem .6rem;
        text-align: center;
        font-size: .8rem;
        color: #64748b;
    }

    /* Filter-bar / toolbar integration */
    .khata-filter-inline .ss-wrap {
        width: auto;
        max-width: 160px;
        flex: 0 1 auto;
    }
    .khata-filter-inline .ss-btn {
        max-width: 100% !important;
        width: 100%;
    }
    @media (max-width: 767.98px) {
        .khata-filter-inline .ss-wrap {
            max-width: none !important;
            flex: 1 1 calc(50% - .25rem);
            min-width: 120px;
        }
        .ss-search-input {
            font-size: 16px !important;
            min-height: 40px;
        }
        .ss-opt {
            padding: .55rem .65rem;
            font-size: .9rem;
        }
        .ss-list {
            max-height: 260px;
        }
    }
    @media (max-width: 480px) {
        .toolbar__row .ss-wrap {
            max-width: 100% !important;
            width: 100%;
        }
    }
</style>

<script>
(function () {
    'use strict';

    var App = (window.App = window.App || {});
    var activeInstance = null;
    var valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');

    function closeActiveMenu() {
        if (!activeInstance) return;
        activeInstance.close();
    }

    function enhanceSelect(select) {
        if (!select || select.dataset.ssBound) return;
        if (select.multiple || select.classList.contains('visually-hidden') || select.hasAttribute('data-no-search')) return;
        if (select.closest('[data-no-search]')) return;

        select.dataset.ssBound = '1';

        // Build wrapper & preserve responsive/layout classes from original <select>
        var wrap = document.createElement('div');
        wrap.className = 'ss-wrap';
        var layoutClasses = ['d-none', 'd-md-block', 'd-md-none', 'd-lg-block', 'd-lg-none', 'flex-grow-1', 'flex-md-grow-0', 'flex-shrink-0'];
        layoutClasses.forEach(function (cls) {
            if (select.classList.contains(cls)) wrap.classList.add(cls);
        });
        if (select.style.width)    wrap.style.width    = select.style.width;
        if (select.style.minWidth) wrap.style.minWidth = select.style.minWidth;
        if (select.style.maxWidth) wrap.style.maxWidth = select.style.maxWidth;
        if (select.style.height)   wrap.style.height   = select.style.height;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ss-btn form-select';
        if (select.classList.contains('form-select-sm')) btn.classList.add('form-select-sm');
        if (select.classList.contains('form-select-lg')) btn.classList.add('form-select-lg');
        if (select.classList.contains('is-invalid'))     btn.classList.add('is-invalid');
        if (select.classList.contains('border-brand'))   btn.classList.add('border-brand');
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        if (select.title) btn.title = select.title;
        if (select.style.height) btn.style.height = select.style.height;

        var btnText = document.createElement('span');
        btnText.className = 'ss-btn-text';
        btn.appendChild(btnText);

        // Insert wrapper around <select> without moving <select> out of its form/Alpine parent
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(btn);

        select.classList.add('ss-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        // Floating dropdown menu
        var menu = document.createElement('div');
        menu.className = 'ss-menu';
        menu.setAttribute('role', 'listbox');
        menu.innerHTML = '<div class="ss-search-box">'
            + '<i class="bi bi-search"></i>'
            + '<input type="search" class="form-control form-control-sm ss-search-input" placeholder="Search…" autocomplete="off">'
            + '</div>'
            + '<div class="ss-list"></div>';

        var searchInput = menu.querySelector('.ss-search-input');
        var listEl      = menu.querySelector('.ss-list');
        var isOpen      = false;
        var hlIndex     = -1;

        function syncLabel() {
            var opt = select.options[select.selectedIndex];
            var txt = opt ? opt.textContent.trim() : '';
            btnText.textContent = txt || 'Select…';
            btn.classList.toggle('is-placeholder', !select.value);
            btn.disabled = !!select.disabled;
            btn.classList.toggle('is-disabled', !!select.disabled);
            btn.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
        }

        function renderOptions(query) {
            var tokens = (query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            listEl.innerHTML = '';
            hlIndex = -1;

            var matches = [];
            Array.from(select.options).forEach(function (opt) {
                var label = opt.textContent.trim();
                var hay   = label.toLowerCase();
                var ok    = tokens.every(function (t) { return hay.includes(t); });
                if (!ok) return;

                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'ss-opt' + (opt.value === select.value && opt.selected ? ' is-selected' : '');
                item.disabled = !!opt.disabled;
                item.dataset.val = opt.value;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', opt.selected ? 'true' : 'false');

                var lblSpan = document.createElement('span');
                lblSpan.className = 'ss-opt-label';
                lblSpan.textContent = label;
                item.appendChild(lblSpan);

                if (opt.selected) {
                    var chk = document.createElement('i');
                    chk.className = 'bi bi-check2 flex-shrink-0';
                    item.appendChild(chk);
                }

                item.addEventListener('click', function () {
                    if (opt.disabled) return;
                    var changed = select.value !== opt.value;
                    if (valueDescriptor && valueDescriptor.set) {
                        valueDescriptor.set.call(select, opt.value);
                    } else {
                        select.value = opt.value;
                    }
                    opt.selected = true;
                    syncLabel();
                    instance.close();
                    btn.focus();
                    if (changed) {
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                listEl.appendChild(item);
                matches.push(item);
            });

            if (!matches.length) {
                var empty = document.createElement('div');
                empty.className = 'ss-empty';
                empty.textContent = 'No matching options';
                listEl.appendChild(empty);
            } else {
                var selIdx = matches.findIndex(function (el) { return el.classList.contains('is-selected'); });
                if (selIdx >= 0) {
                    hlIndex = selIdx;
                    matches[selIdx].classList.add('is-highlighted');
                }
            }
        }

        function positionMenu() {
            var r = btn.getBoundingClientRect();
            var vw = window.innerWidth;
            var vh = window.innerHeight;
            var menuW = Math.min(Math.max(r.width, 220), vw - 16);
            var left = Math.max(8, Math.min(r.left, vw - menuW - 8));

            menu.style.width = menuW + 'px';
            menu.style.left  = left + 'px';
            menu.style.top   = '0px';

            var mh = menu.offsetHeight || 280;
            var spaceBelow = vh - r.bottom - 8;
            var spaceAbove = r.top - 8;
            var top = (spaceBelow >= Math.min(mh, 200) || spaceBelow >= spaceAbove)
                ? (r.bottom + 4)
                : Math.max(8, r.top - mh - 4);
            menu.style.top = top + 'px';
        }

        var instance = {
            open: function () {
                if (select.disabled) return;
                if (activeInstance && activeInstance !== instance) closeActiveMenu();

                var host = select.closest('.modal') || document.body;
                if (menu.parentNode !== host) host.appendChild(menu);

                searchInput.value = '';
                renderOptions('');
                menu.classList.add('is-open');
                positionMenu();
                isOpen = true;
                activeInstance = instance;
                btn.setAttribute('aria-expanded', 'true');

                var selEl = listEl.querySelector('.ss-opt.is-selected');
                if (selEl) selEl.scrollIntoView({ block: 'nearest' });

                setTimeout(function () { searchInput.focus(); }, 10);
            },
            close: function () {
                if (!isOpen) return;
                menu.classList.remove('is-open');
                isOpen = false;
                if (activeInstance === instance) activeInstance = null;
                btn.setAttribute('aria-expanded', 'false');
            },
            contains: function (target) {
                return wrap.contains(target) || menu.contains(target);
            },
            reposition: function () {
                if (isOpen) positionMenu();
            }
        };

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            isOpen ? instance.close() : instance.open();
        });

        btn.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                instance.open();
            }
        });

        searchInput.addEventListener('input', function () {
            renderOptions(searchInput.value);
            positionMenu();
        });

        searchInput.addEventListener('keydown', function (e) {
            var opts = Array.from(listEl.querySelectorAll('.ss-opt:not(:disabled)'));
            if (e.key === 'Escape') {
                e.preventDefault();
                instance.close();
                btn.focus();
                return;
            }
            if (e.key === 'ArrowDown' && opts.length) {
                e.preventDefault();
                hlIndex = (hlIndex + 1) % opts.length;
                opts.forEach(function (o, idx) { o.classList.toggle('is-highlighted', idx === hlIndex); });
                opts[hlIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp' && opts.length) {
                e.preventDefault();
                hlIndex = hlIndex <= 0 ? opts.length - 1 : hlIndex - 1;
                opts.forEach(function (o, idx) { o.classList.toggle('is-highlighted', idx === hlIndex); });
                opts[hlIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (hlIndex >= 0 && opts[hlIndex]) {
                    opts[hlIndex].click();
                } else if (opts.length === 1) {
                    opts[0].click();
                }
            }
        });

        select.addEventListener('change', syncLabel);
        select.addEventListener('invalid', function () {
            btn.classList.add('is-invalid');
            instance.open();
        });
        if (select.form) {
            select.form.addEventListener('reset', function () {
                setTimeout(syncLabel, 0);
            });
        }

        // Hook programmatic select.value = '...' so visible label stays in sync
        if (valueDescriptor && !select.dataset.ssValueHooked) {
            select.dataset.ssValueHooked = '1';
            Object.defineProperty(select, 'value', {
                configurable: true,
                get: function () { return valueDescriptor.get.call(this); },
                set: function (v) {
                    valueDescriptor.set.call(this, v);
                    syncLabel();
                }
            });
        }

        // Watch for dynamic option changes (e.g. #ledgerSelect) or Alpine disabled attribute
        var observer = new MutationObserver(function () {
            syncLabel();
            if (isOpen) renderOptions(searchInput.value);
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'class'] });

        syncLabel();
    }

    function initSearchableSelects(root) {
        var scope = root || document;
        // Clean up any orphaned menus from previous PJAX swaps
        document.querySelectorAll('.ss-menu').forEach(function (m) {
            if (!activeInstance || !activeInstance.contains(m)) {
                m.remove();
            }
        });
        scope.querySelectorAll('select.form-select').forEach(enhanceSelect);
    }

    document.addEventListener('click', function (e) {
        if (activeInstance && !activeInstance.contains(e.target)) {
            closeActiveMenu();
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && activeInstance) {
            closeActiveMenu();
        }
    });
    window.addEventListener('resize', function () {
        if (activeInstance) activeInstance.reposition();
    });
    document.addEventListener('scroll', function (e) {
        if (!activeInstance) return;
        if (e.target && e.target.closest && e.target.closest('.ss-menu')) return;
        activeInstance.reposition();
    }, true);

    App.initSearchableSelects = initSearchableSelects;
})();
</script>
