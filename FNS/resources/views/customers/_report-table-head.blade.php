@php
    $ct = $columnTotals ?? [];
    $gtLent       = (float) ($ct['total_lent'] ?? 0);
    $gtCollected  = (float) ($ct['total_collected'] ?? 0);
    $gtDiscount   = (float) ($ct['total_discount'] ?? 0);
    $gtRefPaid    = (float) ($ct['total_referral_bonus'] ?? 0);
    $gtRefEarned  = (float) ($ct['total_referral_earned'] ?? 0);
    $gtProfit     = (float) ($ct['total_net_profit'] ?? 0);
    $gtOutst      = (float) ($ct['total_outstanding'] ?? 0);
    $gtCompleted  = (int) ($ct['completed_loans'] ?? 0);
    $gtActive     = (int) ($ct['active_loans'] ?? 0);
    $gtCount      = (int) ($ct['count'] ?? 0);
@endphp
<thead class="table-light">
    <tr>
        <th data-col="0">Customer <span class="sort-icon text-muted small"></span></th>
        <th data-col="1">Area <span class="sort-icon text-muted small"></span></th>
        <th data-col="2">Trust Flag / Unpaid</th>
        <th data-col="3">Phone</th>
        <th>Permanent Location</th>
        <th data-col="4" class="text-end">Lent <span class="sort-icon text-muted small"></span></th>
        <th data-col="5" class="text-end">Collected <span class="sort-icon text-muted small"></span></th>
        <th data-col="6" class="text-end">Disc / Ref <span class="sort-icon text-muted small"></span></th>
        <th data-col="7" class="text-end">Net Profit <span class="sort-icon text-muted small"></span></th>
        <th data-col="8">Rating <span class="sort-icon text-muted small"></span></th>
        <th data-col="9" class="text-end">Outstanding <span class="sort-icon text-muted small"></span></th>
        <th data-col="10" class="text-center">Loans (C/A) <span class="sort-icon text-muted small"></span></th>
    </tr>
    <tr class="cr-grand-total-row" style="background:#eef2f6;border-top:1px solid #cbd5e1;border-bottom:2px solid #cbd5e1">
        <td colspan="5" class="small fw-bold text-uppercase text-slate-700 py-2" style="letter-spacing:.04em;font-size:.7rem">
            Total ({{ number_format($gtCount) }} {{ $gtCount === 1 ? 'customer' : 'customers' }})
        </td>
        <td class="text-end small fw-bold tabular-nums py-2">{{ money($gtLent) }}</td>
        <td class="text-end small fw-bold text-credit tabular-nums py-2">{{ money($gtCollected) }}</td>
        <td class="text-end small tabular-nums py-2">
            @if($gtDiscount > 0)
                <div class="text-warning-emphasis fw-bold">D: {{ money($gtDiscount) }}</div>
            @endif
            @if($gtRefPaid > 0)
                <div class="text-info-emphasis fw-bold">R: {{ money($gtRefPaid) }}</div>
            @endif
            @if($gtRefEarned > 0)
                <div class="text-success small">+{{ money($gtRefEarned) }} ref</div>
            @endif
            @if($gtDiscount <= 0 && $gtRefPaid <= 0 && $gtRefEarned <= 0)
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="text-end small fw-bold tabular-nums py-2">
            @if($gtProfit > 0.009)
                <span class="text-success">+{{ money($gtProfit) }}</span>
            @elseif($gtProfit < -0.009)
                <span class="text-danger">−{{ money(abs($gtProfit)) }}</span>
            @else
                <span class="text-muted">₹0.00</span>
            @endif
        </td>
        <td class="small text-muted py-2">—</td>
        <td class="text-end small fw-bold tabular-nums py-2 {{ $gtOutst > 0.009 ? 'text-debit' : 'text-muted' }}">{{ money($gtOutst) }}</td>
        <td class="text-center small fw-bold tabular-nums py-2">
            <span class="text-success">{{ number_format($gtCompleted) }}</span> /
            <span class="text-primary">{{ number_format($gtActive) }}</span>
        </td>
    </tr>
</thead>
