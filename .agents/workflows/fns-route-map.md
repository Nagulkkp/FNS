# Workflow — Route Map & GPS Tracking (`fns-route-map`)

## Trigger
Planning daily field routes, auditing collected GPS stops, pinning missing customer coordinates, or exporting/sharing route reports at `/reports/today-collections`.

## Step-by-Step Flow
1. **Select Mode**:
   - `collection_date` (default): Visited stops on chosen date (entry `collector_lat/lng` preferred, fallback to permanent customer GPS) + optional unvisited `pending_markers`.
   - `customer`: ALL visible customers grouped by Area Master (`sort_order`, `code`), mapped ordered nearest-neighbor, unmapped natural-sorted.
2. **Filter & Controls**:
   - Pick Date (prev/next/Today), `area_id`, Status chip (`all`, `pending`, `paid`, `missing`, `settled`, `unmapped`).
   - Toggle `Pending Stops` (default Off) and `Nearest First` (uses live browser GPS).
   - Switch map layers: `OSM Street`, `Google Hybrid`, `Esri Satellite`.
3. **Follow Route / Navigate**:
   - OSRM draws road polylines (25-waypoint chunks, Haversine fallback) with direction arrows directly along the line.
   - Start **Guided Step-by-Step Navigator** (`Start Route`, `Prev`/`Next`, Google Maps `dir/` `Navigate`, `Exit`).
4. **Pin / Update Customer Location**:
   - Click `[data-pin-customer]` → `#pinLocationModal` opens Leaflet + Nominatim search + draggable pin + live GPS → `PATCH /customers/{id}/location`.
5. **Export / Share**:
   - PDF (A4 landscape, 25 rows/page, clickable Maps & `tel:`), Excel (`RouteReportExport`, phone `TYPE_STRING`, hyperlink col `G`), Web Share API (PDF blob), WhatsApp (capped at 12 rows), Copy Details / Copy Link.

## V2 Change Verification Checklist
- Keep DomPDF `isRemoteEnabled=false` and 25-row chunking (prevents Render free-tier OOM!).
- Keep Excel column `D` forced to `TYPE_STRING`.
- Verify live GPS blue dot, OSRM fallback when OSRM unreachable, and PDF/Excel URL sync with active status chip.
