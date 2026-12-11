@extends('layouts.app')
@section('title', 'Import Data')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        <x-page-header title="Import & Data" subtitle="Import Khatabook PDFs, back up, or clear your data" icon="bi-database" />

        {{-- ── Flash messages ── --}}
        @if(session('import_results'))
            @php $r = session('import_results'); @endphp
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> <strong>Import complete!</strong>
                <ul class="mb-0 mt-1">
                    <li>Customers created: <strong>{{ $r['customers_created'] }}</strong></li>
                    @if(($r['suppliers_matched'] ?? 0) > 0)
                        <li>Suppliers updated automatically: <strong>{{ $r['suppliers_matched'] }}</strong></li>
                    @endif
                    <li>Transactions imported: <strong>{{ $r['transactions_imported'] }}</strong></li>
                    @if($r['parse_errors'] > 0)
                        <li class="text-warning">Rows that could not be parsed: <strong>{{ $r['parse_errors'] }}</strong></li>
                    @endif
                </ul>
                @if(!empty($r['errors']))
                    <hr class="my-2">
                    <div class="small">
                        @foreach(array_slice($r['errors'], 0, 10) as $err)
                            <div>&#x26A0; {{ $err }}</div>
                        @endforeach
                        @if(count($r['errors']) > 10)
                            <div class="text-muted">… and {{ count($r['errors']) - 10 }} more.</div>
                        @endif
                    </div>
                @endif
                @if(session('pdf_import_id'))
                    <hr class="my-2">
                    <a href="{{ route('import.verify', session('pdf_import_id')) }}" class="btn btn-sm btn-outline-success">
                        <i class="bi bi-check2-all me-1"></i> Verify Import
                    </a>
                @endif
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('import_error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('import_error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('export_error'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('export_error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('clear_success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('clear_success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- ── Upload PDF ── --}}
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-arrow-up text-brand"></i> Import Khatabook PDF
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Upload the <strong>Customer All Transactions Report</strong> PDF exported from Khatabook.
                    The system will create customers and transactions automatically.
                </p>
                <div class="alert alert-info py-2 small mb-3">
                    <strong>Expected PDF columns:</strong> Date | Name | Details | Debit(-) | Credit(+)<br>
                    <strong>Type mapping:</strong> PDF Debit(-) → Credit entry &nbsp;·&nbsp; PDF Credit(+) → Payment entry
                </div>
                <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" id="importForm" data-no-pjax>
                    @csrf
                    @error('pdf_file')
                        <div class="alert alert-danger py-2 small mb-2">{{ $message }}</div>
                    @enderror
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select PDF file</label>
                        <input type="file" name="pdf_file" class="form-control" accept=".pdf" required id="pdfInput">
                        <div class="form-text">Max 20 MB · PDF format only</div>
                    </div>
                    <button type="submit" class="btn btn-brand" id="importBtn">
                        <i class="bi bi-cloud-upload me-1"></i> Import PDF
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Backup / Export ── --}}
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-database-down text-brand"></i> Backup Data
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Download a backup of your data before clearing. Choose which data to include and your preferred format.
                </p>
                <form method="GET" action="{{ route('import.export') }}" id="exportForm" data-no-pjax>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small d-block mb-2">Include in backup</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach(['customers' => 'Customers', 'transactions' => 'Transactions', 'ledgers' => 'Ledgers', 'reminders' => 'Reminders'] as $val => $label)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="include[]"
                                       value="{{ $val }}" id="exp_{{ $val }}" checked>
                                <label class="form-check-label small" for="exp_{{ $val }}">{{ $label }}</label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="type" value="excel" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-file-earmark-excel me-1"></i> Download Excel
                        </button>
                        <button type="submit" name="type" value="pdf" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Clear Data ── --}}
        <div class="card border-danger">
            <div class="card-header d-flex align-items-center gap-2 text-danger border-danger"
                 style="background: rgba(220,38,38,.05)">
                <i class="bi bi-trash3"></i> Clear Selected Data
            </div>
            <div class="card-body">
                <p class="text-muted small mb-1">
                    Permanently delete selected data. Suppliers and settings are not affected.
                    <strong class="text-danger">This cannot be undone.</strong>
                </p>
                <p class="small text-muted mb-3">
                    <i class="bi bi-info-circle text-info"></i>
                    Deleting <strong>Customers</strong> automatically removes their Ledgers, Transactions, and Reminders.
                    Deleting <strong>Ledgers</strong> also removes their Transactions.
                    Deleting <strong>Areas</strong> only clears the area assignment from customers — customers are not deleted.
                </p>

                <form method="POST" action="{{ route('import.clear') }}" id="clearForm" onsubmit="return confirmClear()">
                    @csrf @method('DELETE')

                    @error('delete_types')
                        <div class="alert alert-warning py-2 small mb-2">{{ $message }}</div>
                    @enderror

                    <div class="mb-3">
                        <label class="form-label fw-semibold small d-block mb-2">Select what to delete</label>
                        <div class="row g-2">
                            @foreach([
                                'delete_areas'        => ['Areas',        'All area records',         'bi-geo-alt',          'primary'],
                                'delete_customers'    => ['Customers',    'All customer profiles',    'bi-people',           'danger'],
                                'delete_transactions' => ['Transactions', 'All transaction records',  'bi-arrow-left-right', 'warning'],
                                'delete_ledgers'      => ['Ledgers',      'All ledger accounts',      'bi-journals',         'warning'],
                                'delete_reminders'    => ['Reminders',    'All reminder records',     'bi-bell',             'info'],
                            ] as $field => [$label, $desc, $icon, $color])
                            <div class="col-6 col-sm-4 col-md">
                                <label class="delete-card d-block rounded-3 border p-3 cursor-pointer h-100" for="{{ $field }}">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input delete-check" type="checkbox"
                                               name="{{ $field }}" value="1" id="{{ $field }}">
                                    </div>
                                    <i class="bi {{ $icon }} text-{{ $color }} d-block mt-1 mb-1" style="font-size:1.5rem"></i>
                                    <div class="fw-semibold small">{{ $label }}</div>
                                    <div class="text-muted" style="font-size:.7rem">{{ $desc }}</div>
                                </label>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">
                            Type <kbd>DELETE</kbd> to confirm
                        </label>
                        <input type="text" name="confirm"
                               class="form-control form-control-sm @error('confirm') is-invalid @enderror"
                               placeholder="DELETE" autocomplete="off" style="max-width:200px">
                        @error('confirm')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="bi bi-trash3 me-1"></i> Delete Selected Data
                    </button>
                </form>
            </div>
        </div>

        {{-- ── Recent Imports ── --}}
        @if($recentImports->isNotEmpty())
        <div class="card mt-4">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-brand"></i> Recent Imports
            </div>
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0" style="font-size:.82rem">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th class="text-center">Customers</th>
                            <th class="text-center">Transactions</th>
                            <th class="text-center">Errors</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentImports as $imp)
                            @php $r = $imp->import_results; @endphp
                            <tr>
                                <td>
                                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                    <span class="fw-semibold">{{ $imp->original_filename }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-soft badge-soft--success">{{ $r['customers_created'] ?? 0 }}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge-soft badge-soft--blue">{{ $r['transactions_imported'] ?? 0 }}</span>
                                </td>
                                <td class="text-center">
                                    @if(($r['parse_errors'] ?? 0) > 0)
                                        <span class="badge-soft badge-soft--warning">{{ $r['parse_errors'] }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $imp->created_at->format('d M Y, h:i A') }}</td>
                                <td>
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="{{ route('import.verify', $imp) }}" class="btn btn-sm" style="border:1px solid var(--brand);color:var(--brand)">
                                            <i class="bi bi-check2-all me-1"></i> Verify
                                        </a>
                                        <form action="{{ route('import.destroy', $imp) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this import?\n\nThis permanently removes the {{ $r['transactions_imported'] ?? 0 }} transactions and {{ $r['customers_created'] ?? 0 }} customers it created, plus any routes that become empty. This cannot be undone.')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" title="Delete import and its data">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Import button spinner
    document.getElementById('importForm').addEventListener('submit', function () {
        const btn = document.getElementById('importBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Importing…';
    });

    // Delete card highlight on check
    document.querySelectorAll('.delete-check').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const card = this.closest('.delete-card');
            if (this.checked) {
                card.style.borderColor = '#dc2626';
                card.style.background  = 'rgba(220,38,38,.05)';
            } else {
                card.style.borderColor = '';
                card.style.background  = '';
            }
        });
    });

    // Selecting Customers auto-selects dependents
    const cbCustomers = document.getElementById('delete_customers');
    if (cbCustomers) {
        cbCustomers.addEventListener('change', function () {
            if (this.checked) {
                ['delete_ledgers', 'delete_transactions', 'delete_reminders'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el && !el.checked) { el.checked = true; el.dispatchEvent(new Event('change')); }
                });
            }
        });
    }

    // Selecting Ledgers auto-selects Transactions
    const cbLedgers = document.getElementById('delete_ledgers');
    if (cbLedgers) {
        cbLedgers.addEventListener('change', function () {
            if (this.checked) {
                const el = document.getElementById('delete_transactions');
                if (el && !el.checked) { el.checked = true; el.dispatchEvent(new Event('change')); }
            }
        });
    }
})();

function confirmClear() {
    const checked = [...document.querySelectorAll('.delete-check:checked')];
    if (checked.length === 0) {
        alert('Please select at least one data type to delete.');
        return false;
    }
    const names = checked.map(el => el.closest('.delete-card').querySelector('.fw-semibold').textContent.trim());
    return confirm(
        'WARNING: You are about to permanently delete:\n\n  • ' + names.join('\n  • ') +
        '\n\nThis action cannot be undone. Are you absolutely sure?'
    );
}
</script>
@endpush
