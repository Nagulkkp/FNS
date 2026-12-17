@extends('layouts.app')
@section('title', 'Sheets')

@section('content')
    <x-page-header title="Sheets" subtitle="Separate books (like Khatabook) with isolated customers, suppliers, routes &amp; loans" icon="bi-journals">
        <button type="button" class="btn btn-brand btn-sm" data-bs-toggle="modal" data-bs-target="#createSheetModal">
            <i class="bi bi-plus-lg me-1"></i> New Sheet
        </button>
    </x-page-header>

    @php $curSheetId = active_sheet_id(); @endphp

    <div class="row g-3">
        @foreach($sheets as $sheet)
            @php $isCurrent = (int) $sheet->id === (int) $curSheetId; @endphp
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100 {{ $isCurrent ? 'border-success shadow-sm' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h6 class="fw-bold mb-0 text-truncate">{{ $sheet->name }}</h6>
                                    @if($sheet->is_default)
                                        <span class="badge-soft badge-soft--brand">Default</span>
                                    @endif
                                    @if($isCurrent)
                                        <span class="badge-soft badge-soft--success">Active Now</span>
                                    @endif
                                    @if($sheet->status === 'archived')
                                        <span class="badge-soft badge-soft--muted">Archived</span>
                                    @endif
                                </div>
                                @if($sheet->code || $sheet->description)
                                    <div class="small text-muted mt-1">
                                        @if($sheet->code)<code>{{ $sheet->code }}</code>@endif
                                        @if($sheet->code && $sheet->description) · @endif
                                        {{ $sheet->description }}
                                    </div>
                                @endif
                            </div>

                            @if(! $isCurrent && $sheet->status === 'active')
                                <form method="POST" action="{{ route('sheets.switch', $sheet) }}" data-no-pjax>
                                    @csrf
                                    <button type="submit" class="btn btn-brand btn-sm">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> Open
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2 small text-muted mb-3 tabular-nums">
                            <span class="badge bg-light text-dark border">{{ $sheet->customers_count }} Customers</span>
                            <span class="badge bg-light text-dark border">{{ $sheet->suppliers_count }} Suppliers</span>
                            <span class="badge bg-light text-dark border">{{ $sheet->areas_count }} Areas</span>
                            <span class="badge bg-light text-dark border">{{ $sheet->ledgers_count }} Loans</span>
                        </div>

                        <form method="POST" action="{{ route('sheets.update', $sheet) }}" class="mt-auto pt-2 border-top" data-no-pjax>
                            @csrf
                            @method('PUT')
                            <div class="row g-2 align-items-end">
                                <div class="col-6">
                                    <label class="form-label small mb-1">Sheet Name</label>
                                    <input type="text" name="name" value="{{ $sheet->name }}" class="form-control form-control-sm" required maxlength="100">
                                </div>
                                <div class="col-3">
                                    <label class="form-label small mb-1">Code</label>
                                    <input type="text" name="code" value="{{ $sheet->code }}" class="form-control form-control-sm" maxlength="30">
                                </div>
                                <div class="col-3">
                                    @if(! $sheet->is_default)
                                        <label class="form-label small mb-1">Status</label>
                                        <select name="status" class="form-select form-select-sm" data-no-search>
                                            <option value="active" @selected($sheet->status === 'active')>Active</option>
                                            <option value="archived" @selected($sheet->status === 'archived')>Archived</option>
                                        </select>
                                    @endif
                                </div>
                                <div class="col-12 d-flex gap-2 mt-2">
                                    <button type="submit" class="btn btn-soft btn-sm">
                                        <i class="bi bi-check2 me-1"></i> Save
                                    </button>
                                </div>
                            </div>
                        </form>
                        @if(! $sheet->is_default)
                            <form method="POST" action="{{ route('sheets.destroy', $sheet) }}" class="mt-2" data-no-pjax
                                  onsubmit="return confirm('Delete sheet {{ addslashes($sheet->name) }} and ALL its customers, suppliers, routes &amp; transactions? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash me-1"></i> Delete Sheet
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
