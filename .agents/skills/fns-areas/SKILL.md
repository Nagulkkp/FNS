---
name: fns-areas
description: >-
  Complete reference for the FNS Areas Master module (`AreaController`, `Area`
  model, all `areas/*` views), covering area CRUD, drag-and-drop route
  ordering, per-sheet cache invalidation, and delete protection.
---

# FNS — Areas Master Module Skill

## Scope & Purpose
Master table defining collection areas and their **default route sequence** (`sort_order`). Drives grouping and ordering across Daily Collection, Route Map, Customer filters, Customer Report multi-area pills, Transactions, Reports, and PDF Imports.

## Files
- Controller: `FNS/app/Http/Controllers/AreaController.php`
- Model: `FNS/app/Models/Area.php` (uses `BelongsToSheet`)
- Views (`FNS/resources/views/areas/`): `index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`

## Routes & Access (`auth`, `active`, `role:admin`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/areas` | `areas.index` | Drag-and-drop sortable table + customer counts |
| GET/POST | `/areas/create`, `/areas` | `areas.create`, `areas.store` | Auto-uppercases `code` client-side |
| GET/PUT | `/areas/{area}/edit`, `/areas/{area}` | `areas.edit`, `areas.update` | Unique `code` per `sheet_id` |
| DELETE | `/areas/{area}` | `areas.destroy` | Blocked if any customer belongs to the area |
| POST | `/areas/reorder` | `areas.reorder` | AJAX JSON `{ order: [ids] }` → `{ ok: true }` |

## Database Columns (`areas`, sheet-scoped)
`sheet_id`, `code` (string 20, unique per `sheet_id`), `name` (nullable), `location` (nullable), `sort_order` (unsignedSmallInt, default 0), `pdf_import_id` (nullable FK).

## Core Behavior & Caching
- `Area::allOrdered()`: request-bound + `Cache::rememberForever('areas_ordered:s' . $sheetId)`, ordered by `sort_order ASC, code ASC`.
- `saved` / `deleted` hooks call `Area::clearCache()` and `AppCache::bump()`.
- Reordering immediately updates route order in **Daily Collection** and **Route Map** (`TodayCollectionReportService`).
- Customer count pill links to `customers.index?area_id={id}`.
- Delete invariant: refuses deletion with error flash if `$area->customers()->exists()`.

## Known Gotchas
1. **Mobile drag-and-drop gap**: `areas/index.blade.php` uses HTML5 drag events (`draggable="true"`) without touch polyfill, and renders a `.table-responsive` table (no mobile card layout).
2. **Tooltip convention**: Area badges across the app display `code` with full `name` tooltip.
