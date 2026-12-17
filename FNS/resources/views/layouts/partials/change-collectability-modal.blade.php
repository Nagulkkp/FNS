@can('manage-customers')
{{-- Global Quick Customer Collectability / Trust Flag Switcher Modal --}}
<div class="modal fade modal-bottom-sheet modal-drawer" id="changeCollectabilityModal" tabindex="-1" aria-labelledby="changeCollectabilityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="sheet-drag-handle d-md-none"></div>
            <div class="modal-header pb-2">
                <div>
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="changeCollectabilityModalLabel">
                        <i class="bi bi-shield-check text-brand"></i>
                        <span>Payment Trust Flag</span>
                    </h6>
                    <div class="small text-muted text-truncate" id="changeFlagCustName" style="max-width:250px">Customer</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="changeCollectabilityForm" data-no-pjax>
                <div class="modal-body pt-2 d-flex flex-column gap-2">
                    <input type="hidden" id="changeFlagCustomerId">

                    <label class="p-2 rounded border d-flex align-items-start gap-2 flag-opt-card" style="cursor:pointer">
                        <input type="radio" name="payment_flag_opt" value="reliable" class="form-check-input mt-1">
                        <div>
                            <div class="fw-semibold text-success small"><i class="bi bi-check-circle-fill me-1"></i>Will Pay / Trusted</div>
                            <div class="text-muted" style="font-size:.72rem">Pays regularly & reliably — expected recovery</div>
                        </div>
                    </label>

                    <label class="p-2 rounded border d-flex align-items-start gap-2 flag-opt-card" style="cursor:pointer">
                        <input type="radio" name="payment_flag_opt" value="partial_chance" class="form-check-input mt-1">
                        <div>
                            <div class="fw-semibold text-warning-emphasis small"><i class="bi bi-clock-history me-1"></i>Chance to Pay</div>
                            <div class="text-muted" style="font-size:.72rem">Irregular / delayed — partial chance to recover</div>
                        </div>
                    </label>

                    <label class="p-2 rounded border d-flex align-items-start gap-2 flag-opt-card" style="cursor:pointer">
                        <input type="radio" name="payment_flag_opt" value="not_payable" class="form-check-input mt-1">
                        <div>
                            <div class="fw-semibold text-danger small"><i class="bi bi-exclamation-triangle-fill me-1"></i>Won't Pay / Missing (Nill)</div>
                            <div class="text-muted" style="font-size:.72rem">Missing / 6+ months unpaid — marks Missing (Nill)</div>
                        </div>
                    </label>

                    <label class="p-2 rounded border d-flex align-items-start gap-2 flag-opt-card" style="cursor:pointer">
                        <input type="radio" name="payment_flag_opt" value="" class="form-check-input mt-1">
                        <div>
                            <div class="fw-semibold text-secondary small"><i class="bi bi-magic me-1"></i>Auto (System Calculated)</div>
                            <div class="text-muted" style="font-size:.72rem">Classify automatically from payments &amp; rating</div>
                        </div>
                    </label>
                </div>
                <div class="modal-footer border-0 pt-0 d-flex gap-2">
                    <button type="submit" id="changeFlagSaveBtn" class="btn btn-brand flex-grow-1 fw-semibold" style="min-height:42px">
                        <i class="bi bi-check2-circle me-1"></i> Save Flag
                    </button>
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal" style="min-height:42px">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
