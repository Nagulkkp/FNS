@can('manage-customers')
{{-- Global Quick Customer Area Switcher Modal --}}
<div class="modal fade modal-bottom-sheet modal-drawer" id="changeCustomerAreaModal" tabindex="-1" aria-labelledby="changeCustomerAreaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="sheet-drag-handle d-md-none"></div>
            <div class="modal-header pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="changeCustomerAreaModalLabel">
                        <x-lucide name="map" size="18" class="text-brand" />
                        <span>Change Area</span>
                    </h6>
                    <div class="small text-muted text-truncate" id="changeAreaCustName" style="max-width:240px">Customer</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="changeCustomerAreaForm" data-no-pjax>
                <div class="modal-body pt-2">
                    <input type="hidden" id="changeAreaCustomerId">
                    <label for="changeAreaSelect" class="form-label small text-muted mb-1">Select Area / Route</label>
                    <select id="changeAreaSelect" class="form-select">
                        <option value="">— No Area —</option>
                        @foreach(\App\Models\Area::allOrdered() as $areaOpt)
                            <option value="{{ $areaOpt->id }}" data-area-code="{{ $areaOpt->code }}" data-area-name="{{ $areaOpt->name }}">
                                {{ $areaOpt->code }}{{ $areaOpt->name ? ' — ' . $areaOpt->name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer border-0 pt-0 d-flex gap-2">
                    <button type="submit" id="changeAreaSaveBtn" class="btn btn-brand flex-grow-1 fw-semibold" style="min-height:42px">
                        <x-lucide name="check-circle-2" size="16" class="me-1" /> Save Area
                    </button>
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal" style="min-height:42px">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
