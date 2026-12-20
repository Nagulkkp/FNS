@php
    $dayCustCredit = (float)$dayTxns->filter(fn ($t) => $t->transaction_type === 'credit' && $t->ledger?->ledger_type !== 'supplier')->sum('amount');
    $daySuppCredit = (float)$dayTxns->filter(fn ($t) => $t->transaction_type === 'credit' && $t->ledger?->ledger_type === 'supplier')->sum('amount');
    $dayPayment    = (float)$dayTxns->where('transaction_type', 'payment')->sum('amount');
    $dayDebit      = (float)$dayTxns->where('transaction_type', 'debit')->sum('amount');
    $dayNet        = $dayCustCredit - $dayPayment - $dayDebit;
@endphp
<tr style="background:#f8fafc;border-top:2px solid #e2e8f0">
    <td colspan="6" class="small fw-bold py-2">
        {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
        <span class="ms-2 fw-semibold tabular-nums {{ $dayNet >= 0 ? 'text-danger' : 'text-success' }}" style="font-size:0.85em">
            {{ $dayNet >= 0 ? '▲ '.money($dayNet).' cust pending' : '▼ '.money(abs($dayNet)).' cust surplus' }}
        </span>
    </td>
    <td class="text-end py-2 tabular-nums text-nowrap" style="font-size:0.82em;line-height:1.25">
        @if($dayCustCredit > 0)
            <div class="fw-semibold text-danger" title="Given to customers">Cust: {{ money($dayCustCredit) }}</div>
        @endif
        @if($daySuppCredit > 0)
            <div class="fw-semibold" style="color:#6d28d9;font-size:0.9em" title="Returned to suppliers">Supp: {{ money($daySuppCredit) }}</div>
        @endif
        @if($dayCustCredit <= 0 && $daySuppCredit <= 0)
            <span class="text-muted">—</span>
        @endif
    </td>
    <td class="text-end py-2 fw-semibold text-success tabular-nums text-nowrap pe-3" style="font-size:0.85em">{{ ($dayPayment + $dayDebit) > 0 ? money($dayPayment + $dayDebit) : '—' }}</td>
    <td class="py-2"></td>
</tr>
