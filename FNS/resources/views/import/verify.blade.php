@extends('layouts.app')
@section('title', 'Verify Import — ' . $pdfImport->original_filename)

@section('content')
@php $verifyBack = safe_return_url(route('import.index')); @endphp
<x-page-header title="Verify Import" subtitle="Reconcile imported rows against your database" icon="bi-check2-all">
    <a href="{{ $verifyBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('import.index') }}">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>

{{-- ── Summary cards ── --}}
<div class="summary-grid mb-4">
    <x-summary-tile :value="$matchedCount"  label="Matched"                      tone="success" icon="bi-check-circle" />
    <x-summary-tile :value="$missingCount"  label="Not Found in DB"              tone="danger"  icon="bi-x-circle" />
    <x-summary-tile :value="$mismatchCount" label="Customer Found / Txn Missing" tone="warning" icon="bi-exclamation-circle" />
    <x-summary-tile :value="$errorCount"    label="Parse Errors"                 tone="muted"   icon="bi-dash-circle" />
</div>

{{-- ── Import meta ── --}}
<div class="card mb-4">
    <div class="card-body py-2 d-flex flex-wrap gap-3 align-items-center">
        <span><i class="bi bi-file-earmark-pdf text-danger me-1"></i><strong>{{ $pdfImport->original_filename }}</strong></span>
        <span class="text-muted small">Imported: {{ $pdfImport->created_at->format('d M Y, h:i A') }}</span>
        @php $r = $pdfImport->import_results; @endphp
        <span class="badge-soft badge-soft--success">{{ $r['customers_created'] ?? 0 }} Customers Created</span>
        <span class="badge-soft badge-soft--blue">{{ $r['transactions_imported'] ?? 0 }} Transactions Imported</span>
        @if(($r['parse_errors'] ?? 0) > 0)
            <span class="badge-soft badge-soft--warning">{{ $r['parse_errors'] }} Parse Errors</span>
        @endif
    </div>
</div>

{{-- ── Import totals (reconcile against the PDF Account Statement) ── --}}
<x-money-summary
    :debit="$totalDebit"
    :credit="$totalCredit"
    :net="$netTotal"
    title="Import Totals"
    subtitle="— compare with the PDF's Account Statement / Grand Total"
    :showGrandTotal="true"
    class="mb-4" />

{{-- ── Legend ── --}}
<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
    <span class="badge-soft badge-soft--success"><i class="bi bi-check-circle-fill"></i> Matched</span>
    <span class="badge-soft badge-soft--danger"><i class="bi bi-x-circle-fill"></i> Customer Not Found in DB</span>
    <span class="badge-soft badge-soft--warning"><i class="bi bi-exclamation-circle-fill"></i> Customer Found, Transaction Missing</span>
    <span class="badge-soft badge-soft--muted"><i class="bi bi-dash-circle-fill"></i> Parse Error</span>
</div>

{{-- ── Filter by status ── --}}
<div class="d-flex gap-2 mb-3 flex-wrap">
    <button type="button" class="badge-soft badge-soft--brand is-clickable active" onclick="filterRows('all', this)">All ({{ count($verifiedRows) }})</button>
    <button type="button" class="badge-soft badge-soft--success is-clickable" onclick="filterRows('matched', this)">Matched ({{ $matchedCount }})</button>
    <button type="button" class="badge-soft badge-soft--danger is-clickable" onclick="filterRows('not_found', this)">Not Found ({{ $missingCount }})</button>
    <button type="button" class="badge-soft badge-soft--warning is-clickable" onclick="filterRows('amount_mismatch', this)">Txn Missing ({{ $mismatchCount }})</button>
    @if($errorCount)
    <button type="button" class="badge-soft badge-soft--muted is-clickable" onclick="filterRows('error', this)">Errors ({{ $errorCount }})</button>
    @endif
</div>

{{-- ── Verification table ── --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.82rem">
            <thead>
                <tr>
                    <th style="width:100px">Date</th>
                    <th>PDF Name / Details</th>
                    <th style="width:80px">Area</th>
                    <th style="width:80px;text-align:right">PDF Debit</th>
                    <th style="width:80px;text-align:right">PDF Credit</th>
                    <th>DB Customer</th>
                    <th>DB Transaction</th>
                    <th style="width:120px">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($verifiedRows as $row)
                    @php
                        $status = $row['status'] ?? 'error';
                        $rowBg  = match($status) {
                            'matched'          => 'background:#f0fdf4',
                            'not_found'        => 'background:#fef2f2',
                            'amount_mismatch'  => 'background:#fffbeb',
                            default            => '',
                        };
                    @endphp
                    <tr data-status="{{ $status }}" style="{{ $rowBg }}">
                        {{-- Date --}}
                        <td class="text-nowrap small">{{ $row['date'] ?? '—' }}</td>

                        {{-- PDF Name / Note --}}
                        <td>
                            @if(!empty($row['stored_name']))
                                <div class="fw-semibold">{{ $row['stored_name'] }}</div>
                            @elseif(!empty($row['raw_middle']))
                                <div class="text-muted fst-italic small">{{ Str::limit($row['raw_middle'], 60) }}</div>
                            @endif
                            @if(!empty($row['note']))
                                <div class="text-muted small mt-1" style="font-size:.72rem;font-style:italic">
                                    {{ Str::limit($row['note'], 80) }}
                                </div>
                            @endif
                            @if(!empty($row['error']))
                                <div class="text-danger small">⚠ {{ $row['error'] }}</div>
                            @endif
                        </td>

                        {{-- Area --}}
                        <td>
                            @if(!empty($row['area_code']))
                                <span class="area-badge" style="font-size:.65rem;padding:.15rem .4rem">{{ $row['area_code'] }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>

                        {{-- PDF amounts --}}
                        <td class="text-end text-danger fw-semibold">
                            {{ !empty($row['debit']) && $row['debit'] > 0 ? money($row['debit']) : '—' }}
                        </td>
                        <td class="text-end text-success fw-semibold">
                            {{ !empty($row['credit']) && $row['credit'] > 0 ? money($row['credit']) : '—' }}
                        </td>

                        {{-- DB Party (Customer / Supplier) --}}
                        <td>
                            @if(!empty($row['db_supplier']))
                                <a href="{{ route('suppliers.show', $row['db_supplier']) }}" class="text-decoration-none fw-semibold text-dark">
                                    {{ $row['db_supplier']->name }}
                                </a>
                                <div class="text-muted" style="font-size:.7rem">{{ $row['db_supplier']->supplier_code }} · <span class="text-primary">Supplier</span></div>
                            @elseif($row['db_customer'])
                                <a href="{{ route('customers.show', $row['db_customer']) }}" class="text-decoration-none fw-semibold text-dark">
                                    {{ $row['db_customer']->name }}
                                </a>
                                <div class="text-muted" style="font-size:.7rem">{{ $row['db_customer']->customer_code }}</div>
                            @else
                                <span class="text-muted small">Not found</span>
                            @endif
                        </td>

                        {{-- DB Transaction --}}
                        <td>
                            @if($row['db_transaction'])
                                <div class="text-success small fw-semibold">{{ money($row['db_transaction']->amount) }}</div>
                                <div class="text-muted" style="font-size:.7rem">
                                    {{ $row['db_transaction']->transaction_no }} ·
                                    {{ ucfirst($row['db_transaction']->transaction_type) }}
                                </div>
                            @elseif($status === 'matched')
                                <span class="text-success small">✓</span>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>

                        {{-- Status badge --}}
                        <td>
                            @if($status === 'matched')
                                <span class="badge-soft badge-soft--success"><i class="bi bi-check-circle-fill"></i> Matched</span>
                            @elseif($status === 'not_found')
                                <span class="badge-soft badge-soft--danger"><i class="bi bi-x-circle-fill"></i> Not Found</span>
                            @elseif($status === 'amount_mismatch')
                                <span class="badge-soft badge-soft--warning"><i class="bi bi-exclamation-circle-fill"></i> Txn Missing</span>
                            @else
                                <span class="badge-soft badge-soft--muted"><i class="bi bi-dash-circle-fill"></i> Error</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function filterRows(status, btn) {
    document.querySelectorAll('[onclick^="filterRows"]').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
    document.querySelectorAll('tbody tr').forEach(function(row) {
        if (status === 'all' || row.dataset.status === status) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>
@endpush
