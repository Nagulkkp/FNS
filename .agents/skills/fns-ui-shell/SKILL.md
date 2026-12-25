---
name: fns-ui-shell
description: >-
  Complete reference for the FNS shared Web/Mobile UI Shell, PJAX navigation,
  state/scroll restoration, dynamic theme CSS, all 5 global modals, all 13
  Blade components, searchable-select, PWA support, and Sanctum REST API.
---

# FNS — Shared UI Shell, PJAX, Modals, Components & API Skill

## Scope & Purpose
Shared layout, responsive Web + Mobile navigation shell, PJAX SPA-like engine, back-button/scroll stack, global quick-action modals, reusable Blade components, and the Sanctum REST API layer.

## Layout & Partial Files (`FNS/resources/views/layouts/`)
- `app.blade.php`: Dual mode — returns minimal fragment when `X-PJAX: true` (`page-title`, `#app-content`, `#app-page-scripts`); full shell loads Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Alpine.js 3.14.8, PWA (`/sw.js`, `#pwaInstallBanner`), `window.showToast()`, `#partyHoverCard`, and global modals.
- `guest.blade.php`: Centered gradient card shell for Auth pages.
- `partials/styles.blade.php`: Dynamic CSS vars from `app_setting()`, Google Fonts, semantic tokens, `.btn-pill`, map/GPS dot styles, `<1024px` bottom-nav + iOS 16px zoom fix + 44px tap targets + bottom-sheet modals, collapsible desktop sidebar, sticky tables.
- `partials/sidebar.blade.php`: Desktop sheet switcher, role/currency pill, customer quick search, nav groups (`Parties`, `Collections`, `Accounts`, `Insights`, `Administration` for admin only), Logout. Preserves originating nav active state via `from=collections` & `return_to`.
- `partials/topbar.blade.php`: Mobile shows Menu **only** on dashboard, smart Back on inner pages; mobile sheet pill (`#sheetSwitcherModal`), mobile search (`#quickSearchModal`), desktop `Quick Collect` button, account dropdown.
- `partials/bottom-nav.blade.php` (`<1024px`): 5 slots — Home, Customers, center FAB (`#quickCollectModal` or `collections.index`), Route Map (`reports.today-collections`), Menu (drawer).
- `partials/pjax.blade.php`: Intercepts same-origin GET links & POST/PUT/DELETE forms with `X-PJAX: true`, swaps `#app-content`, re-runs `Alpine.initTree`, re-executes `#app-page-scripts`, maintains 40-entry `fns:navStack` & per-URL `fns:pageState:*` scroll/highlight state, appends `return_to` & `from=collections`. Opt-outs: `data-no-pjax`, `rel="external"`, `target`, `download`, cross-origin, non-HTML.
- `partials/searchable-select.blade.php`: Enhances `select.form-select` into searchable keyboard dropdown (opt-out: `multiple`, `visually-hidden`, `data-no-search`).

## 5 Global Modals (`layouts/partials/`)
1. `quick-collect-modal.blade.php`: `#quickSearchModal` + `#quickCollectModal` (`GET collections.quick-customers`, `POST collections.quick-collect`, `payment`/`credit`, GPS, WhatsApp receipt).
2. `pin-location-modal.blade.php`: `#pinLocationModal` (lazy Leaflet 1.9.4, Nominatim search, draggable pin, live GPS → `PATCH /customers/{id}/location`).
3. `change-area-modal.blade.php`: `#changeCustomerAreaModal` (`[data-change-area]` → `PATCH /customers/{id}/area`, in-place badge update).
4. `change-collectability-modal.blade.php`: `#changeCollectabilityModal` (`[data-change-flag]` → `PATCH /customers/{id}/collectability`, in-place update or reload when filtered).
5. `sheet-modal.blade.php`: `#sheetSwitcherModal` & admin `#createSheetModal` (`data-no-pjax`).

## 13 Reusable Blade Components (`resources/views/components/`)
`customer-actions-bar`, `empty-state`, `flash` (auto-toasts via `data-toast-msg`), `location-cell` (`collection`/`customer` modes, `compact`), `lucide` (27 inline SVG icons), `money-summary`, `page-header` (auto smart Back), `pagination` (`50/100/200/All`), `party-avatar` (triggers `#partyHoverCard`), `punctuality-badge`, `rating-stars` (lazy popover), `summary-tile`, `txn-signal`.

Pagination views: `vendor/pagination/custom.blade.php`, `custom-simple.blade.php`.

## Sanctum REST API (`FNS/routes/api.php`, `app/Http/Controllers/Api/*`)
- Sheet resolved via `X-Sheet-Id` header or `?sheet_id=` query.
- `POST /api/login` (`throttle:15,1`), `GET /api/me`, `POST /api/logout`.
- `apiResource`: `customers`, `suppliers`, `ledgers` (`index,store,show,destroy`), `transactions`.
- `GET /api/reports` (`view-reports` checked in controller).

## Known Gotchas
1. **PJAX rules**: Forms that upload files, download PDFs/Excel, or switch sheets MUST carry `data-no-pjax`. Always guard event listeners (like `pagehide`, `document.click`) inside `#app-page-scripts` against double-binding on PJAX navigation.
2. **API parity gaps**: `Api\TransactionController::index()` & `Api\LedgerController::index()` omit `excludeHidden()` / `active()`; API resources omit loan fields, flags, `area_id`, `is_hidden`, `is_active`; `Api\ReportController` omits Customer/Supplier credit splits & cash-out metrics.
3. **Middleware headers**: `SecurityHeaders` sets `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=()`; `PjaxHeaders` appends `Vary: X-PJAX` on GET.
