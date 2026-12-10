@php
    $dayCredit  = (float)$dayTxns->where('transaction_type', 'credit')->sum('amount');
    $dayPayment = (float)$dayTxns->where('transaction_type', 'payment')->sum('amount');
    $dayDebit   = (float)$dayTxns->where('transaction_type', 'debit')->sum('amount');
    $dayNet     = $dayCredit - $dayPayment - $dayDebit;
@endphp
<tr style="background:#f8fafc;border-top:2px solid #e2e8f0">
    <td colspan="5" class="small fw-bold py-2">
        {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
        <span class="ms-2 fw-semibold tabular-nums {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:0.85em">
            {{ $dayNet >= 0 ? '▲ '.money($dayNet).' pending' : '▼ '.money(abs($dayNet)).' surplus' }}
        </span>
    </td>
    <td class="text-end py-2 fw-semibold text-danger tabular-nums text-nowrap" style="font-size:0.85em">{{ $dayCredit > 0 ? money($dayCredit) : '—' }}</td>
    <td class="text-end py-2 fw-semibold text-success tabular-nums text-nowrap pe-3" style="font-size:0.85em">{{ ($dayPayment + $dayDebit) > 0 ? money($dayPayment + $dayDebit) : '—' }}</td>
    <td class="py-2"></td>
</tr>
