@can('manage-customers')
{{-- Global Quick Interactive Pin-Drop Customer Location Modal --}}
<div class="modal fade modal-bottom-sheet modal-drawer" id="pinLocationModal" tabindex="-1" aria-labelledby="pinLocationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="sheet-drag-handle d-md-none"></div>
            <div class="modal-header pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="pinLocationModalLabel">
                        <x-lucide name="map-pin" size="18" class="text-danger" />
                        <span>Set Location: <span id="pinCustName" class="text-brand">Customer</span></span>
                    </h6>
                    <div class="small text-muted" id="pinModalCoordsHint">Drag the pin or tap the map to mark the exact spot</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="map-container-wrap mb-3">
                    {{-- Floating Search Bar --}}
                    <div class="map-overlay-search">
                        <div class="input-group input-group-sm">
                            <input type="text" id="pinModalSearchInput" class="form-control ps-3"
                                   placeholder="Search street, area, landmark…">
                            <button type="button" id="pinModalSearchBtn" class="btn btn-brand btn-sm px-3" style="border-radius:0 9999px 9999px 0">
                                <x-lucide name="search" size="16" />
                            </button>
                        </div>
                        <div id="pinModalSearchResults" class="list-group map-overlay-results d-none"></div>
                    </div>

                    <div id="pinModalMap" style="height:340px;border-radius:12px;border:1px solid #e2e8f0;z-index:1;"></div>

                    {{-- Floating My Current Location Button --}}
                    <button type="button" id="pinModalLocateBtn" class="map-floating-locate" title="My Current Location">
                        <x-lucide name="locate-fixed" size="20" />
                    </button>
                </div>

                <form id="pinLocationForm" data-no-pjax>
                    <input type="hidden" id="pinModalCustomerId">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small text-muted mb-1">Landmark</label>
                            <input type="text" id="pinModalLandmark" class="form-control form-control-sm"
                                   placeholder="e.g. Near temple, opposite bus stop">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Latitude</label>
                            <input type="number" step="0.00000001" id="pinModalLat" class="form-control form-control-sm tabular-nums" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Longitude</label>
                            <input type="number" step="0.00000001" id="pinModalLng" class="form-control form-control-sm tabular-nums" required>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" id="pinModalSaveBtn" class="btn btn-brand flex-grow-1 fw-semibold" style="min-height:44px">
                            <x-lucide name="check-circle-2" size="18" class="me-1" /> Save Location
                        </button>
                        <button type="button" class="btn btn-soft" data-bs-dismiss="modal" style="min-height:44px">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan
