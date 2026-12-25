# Workflow — Shared UI Shell, PJAX, Modals & API (`fns-ui-shell`)

## Trigger
Modifying global navigation, layout CSS, PJAX behavior, global modals, shared Blade components, or Sanctum API endpoints.

## Step-by-Step Flow
1. **PJAX Navigation Lifecycle**:
   - Click same-origin link or submit form → `pjax.blade.php` sends `X-PJAX: true`.
   - `app.blade.php` returns partial (`page-title`, `#app-content`, `#app-page-scripts`).
   - Swaps DOM → calls `Alpine.initTree` → re-executes `#app-page-scripts` → updates active nav & mobile back button → restores `fns:pageState:*` scroll/highlight.
   - Forms that upload files, download PDF/Excel, or switch sheets MUST have `data-no-pjax`.
2. **Global Modals (available on every authenticated page)**:
   - `#quickSearchModal` / `#quickCollectModal` (`collections.quick-customers`, `collections.quick-collect`)
   - `#pinLocationModal` (`[data-pin-customer]` → `PATCH /customers/{id}/location`)
   - `#changeCustomerAreaModal` (`[data-change-area]` → `PATCH /customers/{id}/area`)
   - `#changeCollectabilityModal` (`[data-change-flag]` → `PATCH /customers/{id}/collectability`)
   - `#sheetSwitcherModal` / `#createSheetModal` (`data-no-pjax`)
3. **Mobile Shell (`< 1024px`)**:
   - 5-slot bottom nav (Home, Customers, center Quick Collect FAB, Route Map, Menu).
   - Topbar shows Menu only on Dashboard, smart Back on inner pages.
   - Modals render as bottom sheets; inputs use `>= 16px` font (no iOS zoom); tap targets `>= 44px`.
4. **Sanctum API Flow**:
   - `POST /api/login` → Bearer token → pass `X-Sheet-Id` header or `?sheet_id=` query on protected endpoints.

## V2 Change Verification Checklist
- Guard event listeners in `#app-page-scripts` against double-binding during PJAX reloads.
- Keep `SecurityHeaders` and `PjaxHeaders` (`Vary: X-PJAX`) active.
- Test any shared modal or component on both desktop (`>= 1024px`) and mobile (`< 768px`).
