@auth
    @php
        $modalActiveSheet = $activeSheet ?? active_sheet();
        $modalSheets      = $accessibleSheets ?? \App\Support\SheetContext::accessibleFor(auth()->user());
        $canManageSheets  = auth()->user()?->isAdmin();
    @endphp

    {{-- Mobile / Quick Sheet Switcher Modal --}}
    <div class="modal fade" id="sheetSwitcherModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-journal-bookmark-fill text-brand me-1"></i> Select Sheet
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-2">
                    <div class="list-group list-group-flush">
                        @foreach($modalSheets as $sh)
                            @php $isCur = (int) $sh->id === (int) $modalActiveSheet->id; @endphp
                            <form method="POST" action="{{ route('sheets.switch', $sh) }}" data-no-pjax>
                                @csrf
                                <button type="submit"
                                        class="list-group-item list-group-item-action d-flex align-items-center justify-content-between rounded-2 mb-1 {{ $isCur ? 'active' : '' }}">
                                    <span class="fw-semibold text-truncate">
                                        <i class="bi bi-journal-text me-2"></i>{{ $sh->name }}
                                    </span>
                                    @if($isCur)
                                        <i class="bi bi-check2-circle"></i>
                                    @endif
                                </button>
                            </form>
                        @endforeach
                    </div>
                    @if($canManageSheets)
                        <div class="d-grid gap-2 mt-2 pt-2 border-top">
                            <button type="button" class="btn btn-brand btn-sm"
                                    data-bs-dismiss="modal"
                                    data-bs-toggle="modal"
                                    data-bs-target="#createSheetModal">
                                <i class="bi bi-plus-lg me-1"></i> Create New Sheet
                            </button>
                            <a href="{{ route('sheets.index') }}" class="btn btn-soft btn-sm">
                                <i class="bi bi-sliders me-1"></i> Manage Sheets
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Create New Sheet Modal (Admin & Super Admin) --}}
    @if($canManageSheets)
        <div class="modal fade" id="createSheetModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('sheets.store') }}" data-no-pjax>
                        @csrf
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">
                                <i class="bi bi-journal-plus text-brand me-1"></i> Create New Sheet
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="small text-muted mb-3">
                                Each sheet has its own separate Customers, Suppliers, Areas/Routes, Loans, Daily Collections, and Reports (starting fresh from <code>CUST-00001</code>).
                            </p>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Sheet Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control" placeholder="e.g. Shop 2, Personal, Weekly Book" required maxlength="100">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Short Code</label>
                                <input type="text" name="code" class="form-control" placeholder="Optional (e.g. S2)" maxlength="30">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <input type="text" name="description" class="form-control" placeholder="Optional note about this sheet" maxlength="255">
                            </div>
                            <label class="form-check d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input mt-0" name="switch_after" value="1" checked>
                                <span class="small">Switch to this new sheet immediately after creating</span>
                            </label>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-soft btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-brand btn-sm">
                                <i class="bi bi-check-lg me-1"></i> Create Sheet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endauth
