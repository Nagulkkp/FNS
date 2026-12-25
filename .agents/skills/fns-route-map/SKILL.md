---
name: fns-route-map
description: >-
  Complete reference for the FNS Route Map & GPS Location Tracking module
  (`TodayCollectionReportService`, `reports/today_collections.blade.php`,
  `today_collections_pdf.blade.php`, `RouteReportExport`,
  `pin-location-modal.blade.php`), covering Leaflet/OSRM road routing,
  direction arrows, nearest-neighbor ordering, live GPS, guided navigation,
  and PDF/Excel/Share/WhatsApp exports.
---

# FNS — Route Map & GPS Tracking Skill

## Scope & Purpose
Visual field-route planner and GPS audit trail. Supports two distinct route modes — **Collection Date Route** (actual visited timeline + optional pending stops) and **Customer Wise Route** (all visible customers grouped by Area Master) — with interactive Leaflet maps, OSRM road polylines + direction arrows, live GPS blue dot, guided step-by-step navigation, inline pin-drop updates, and shareable PDF/Excel/WhatsApp route reports.

## Files
- Service: `FNS/app/Services/TodayCollectionReportService.php`
- Export: `FNS/app/Exports/RouteReportExport.php`
- Controller methods: `ReportController@todayCollections`, `exportTodayCollectionsPdf`, `exportTodayCollectionsExcel`
- Views:
  - `FNS/resources/views/reports/today_collections.blade.php`
  - `FNS/resources/views/reports/today_collections_pdf.blade.php`
  - Global modal: `FNS/resources/views/layouts/partials/pin-location-modal.blade.php`
  - Component: `FNS/resources/views/components/location-cell.blade.php`

## Routes & Access (`auth`, `active`, `can:view-reports`)
| Method | URI | Name | Notes |
|---|---|---|---|
| GET | `/reports/today-collections` | `reports.today-collections` | Interactive map + route list (`mode=collection_date|customer`) |
| GET | `/reports/today-collections/export/pdf` | `reports.today-collections.pdf` | A4 landscape DomPDF (25 rows/page, clickable Maps & `tel:` links) |
| GET | `/reports/today-collections/export/excel` | `reports.today-collections.excel` | `RouteReportExport` (`A:L` collection, `A:K` customer, phone `TYPE_STRING`, clickable URL col `G`) |

Pin save endpoint (`can:manage-customers`): `PATCH /customers/{customer}/location` (`customers.update-location`).

## Data, GPS Priority & Route Ordering
Cached 60s at `AppCache::remember("route_report:v4:{$selectedDate}:" . ($areaId ?? 'all'), 60, ...)`.
1. **GPS Priority per Collection Stop**:
   - Uses `transactions.collector_lat/lng` first (`location_source = 'entry'`).
   - Falls back to `customers.latitude/longitude` (`location_source = 'customer'`).
2. **Collection Date Mode (`collection_date`, default)**:
   - Visited stops ordered chronologically by `COALESCE(collected_at, created_at), id` (or nearest-neighbor route when ordered as a single route).
   - Computes sequential Haversine leg distances.
   - `pending_markers`: unvisited active visible mapped customers (`balance > 0.009` OR active due loan), ordered by Area Master `sort_order` + nearest-neighbor Haversine from last mapped stop. Hidden by default behind Pending Stops toggle.
3. **Customer Wise Mode (`customer`)**:
   - Covers **ALL** visible customers (pending, paid, missing, settled, mapped, unmapped).
   - Status filter chips: `all`, `pending`, `paid`, `missing`, `settled`, `unmapped` (plus `mapped` supported in controller/export).
   - Grouped by Area Master (`sort_order`, `code`); mapped stops ordered via **nearest-neighbor**, unmapped natural-sorted by name.
4. **Live GPS Start**: Routes start from live GPS blue dot when available (Google Maps blue style), else first stop.

## Interactive Map & Controls
- **Map stack**: Leaflet 1.9.4 (CDN `unpkg.com`), layer switcher (`OSM Street`, `Google Hybrid`, `Esri Satellite`), floating Nominatim search, floating live GPS locate button, pulsing blue dot.
- **Road routing**: OSRM road polyline (chunks of 25 waypoints, Haversine fallback) with **direction arrows placed directly along the polyline**.
- **Guided Step-by-Step Navigator**: `Start Route`, `Prev`/`Next`, Google Maps `dir/` `Navigate`, `Exit`.
- **Additional toggles**: Pending Stops toggle (default Off), `Nearest First` GPS sort, `Fit All`.
- **Inline Pin Drop (`[data-pin-customer]`)**: Opens `#pinLocationModal` (lazy-loads Leaflet 1.9.4, Nominatim search, draggable pin, live GPS, saves via `PATCH /customers/{id}/location`).
- **Share Dropdown**: Web Share API (fetches PDF blob), WhatsApp (`wa.me`, capped at 12 rows), Copy Full Route Details, Copy Link. PDF/Excel URLs dynamically sync with active status chip.

## Web vs Mobile Behavior
- **Desktop**: 60/40 `.route-split-grid` (map left, timeline/customer list right) + 4-tile summary (`.only-desktop-grid`).
- **Mobile**: Compact 3-column KPI pill bar (`.only-mobile-grid`), stacked map + scrollable stop list, bottom-sheet pin modal.

## Known Gotchas
1. **PDF OOM protection**: Always keep `isRemoteEnabled=false`, chunk 25 rows/page with `page-break`, and minify HTML whitespace on DomPDF views.
2. **Distance mismatch vs Dashboard**: Dashboard uses permanent customer coords only; Route Map prefers entry `collector_lat/lng`.
3. **Excel phone formatting**: Keep column `D` explicitly typed as `TYPE_STRING` so Excel does not turn phone numbers into scientific notation.
