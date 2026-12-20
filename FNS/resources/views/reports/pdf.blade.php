<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #222; }
        h2 { margin: 0; color: #0f766e; }
        .muted { color: #666; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background: #0f766e; color: #fff; font-size: 11px; }
        .text-end { text-align: right; }
        .summary td { border: none; padding: 3px 8px; }
        .summary .label { color: #666; }
        .summary .val { font-weight: bold; }
        .header { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>{{ $setting->company_name }}</h2>
        <div class="muted">
            {{ $setting->company_address }}
            @if($setting->company_phone) &middot; {{ $setting->company_phone }} @endif
            @if($setting->company_email) &middot; {{ $setting->company_email }} @endif
        </div>
    </div>

    <h3 style="margin-bottom:2px;">Transaction Report</h3>
    <div class="muted">Period: {{ ucfirst($report['period']) }} &middot; {{ $report['from'] }} to {{ $report['to'] }}</div>

    <table class="summary" style="margin-top:8px;width:65%;">
        <tr><td class="label">Customer Given (Loans)</td><td class="val text-end">{{ money($report['customer_credit_total'] ?? $report['credit_total']) }}</td></tr>
        <tr><td class="label">Supplier Return</td><td class="val text-end">{{ money($report['supplier_credit_total'] ?? 0) }}</td></tr>
        <tr><td class="label">Credit Total (Combined)</td><td class="val text-end">{{ money($report['credit_total']) }}</td></tr>
        <tr><td class="label">Debit Total</td><td class="val text-end">{{ money($report['debit_total']) }}</td></tr>
        <tr><td class="label">Collection Total</td><td class="val text-end">{{ money($report['collection_total']) }}</td></tr>
        <tr><td class="label">Balance Total</td><td class="val text-end">{{ money($report['balance_total']) }}</td></tr>
        <tr><td class="label">Actual Principal Out</td><td class="val text-end">{{ money($report['actual_principal_total'] ?? 0) }}</td></tr>
        <tr><td class="label">Discounts Given</td><td class="val text-end">{{ money($report['discount_total'] ?? 0) }}</td></tr>
        <tr><td class="label">Referral Bonuses Paid</td><td class="val text-end">{{ money($report['referral_total'] ?? 0) }}</td></tr>
        <tr><td class="label">Total Cash Given Out</td><td class="val text-end">{{ money($report['actual_cash_given_total'] ?? 0) }}</td></tr>
        <tr><td class="label">Net Cash in Hand</td><td class="val text-end">{{ money($report['cash_in_hand_total'] ?? 0) }}</td></tr>
    </table>

    @if(($report['incentive_loans'] ?? collect())->isNotEmpty())
        <h4 style="margin-top:14px;margin-bottom:4px;color:#0f766e;">Discounts &amp; Referral Bonuses Breakdown</h4>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Loan #</th>
                    <th>Customer</th>
                    <th class="text-end">Principal</th>
                    <th class="text-end">Discount</th>
                    <th class="text-end">Referral</th>
                    <th>Referred By</th>
                    <th class="text-end">Total Cash Out</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['incentive_loans'] as $il)
                    <tr>
                        <td>{{ optional($il->start_date)->format('d M Y') }}</td>
                        <td>{{ $il->ledger_no }}</td>
                        <td>{{ party_name($il->customer) }}</td>
                        <td class="text-end">{{ money($il->effectivePrincipal()) }}</td>
                        <td class="text-end">{{ money($il->discount_amount ?? 0) }}</td>
                        <td class="text-end">{{ money($il->referral_bonus ?? 0) }}</td>
                        <td>{{ $il->referrerCustomer ? party_name($il->referrerCustomer) : '—' }}</td>
                        <td class="text-end">{{ money($il->totalCashOut()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table>
        <thead>
            <tr><th>Date</th><th>Txn No</th><th>Party</th><th>Type</th><th>Method</th><th>Collection Location</th><th class="text-end">Amount</th></tr>
        </thead>
        <tbody>
            @forelse($report['transactions'] as $txn)
                @php
                    $partyObj = $txn->ledger?->customer ?? $txn->ledger?->supplier;
                    $party = party_name($partyObj);
                    $cust = $txn->ledger?->customer;
                    $hasEntryGps = $txn->hasCollectionLocation();
                    $hasCustGps = $cust && $cust->hasLocation();
                    $locUrl = $hasEntryGps ? $txn->collection_location_url : ($hasCustGps ? $cust->navigation_url : null);
                    $locLabel = $hasEntryGps ? 'Collection GPS' : ($hasCustGps ? 'Cust Pin' : null);
                    $isSupplier = $txn->ledger?->ledger_type === 'supplier';
                    $typeDisplay = $txn->transaction_type === 'credit'
                        ? ($isSupplier ? 'Supplier Return' : 'Customer Given')
                        : ucfirst($txn->transaction_type);
                @endphp
                <tr>
                    <td>{{ $txn->transaction_date->format('d M Y') }}</td>
                    <td>{{ $txn->transaction_no }}</td>
                    <td>{{ $party }}@if($isSupplier) <span style="color:#6d28d9;font-size:8px;">(Supplier)</span>@endif</td>
                    <td>{{ $typeDisplay }}</td>
                    <td>{{ ucfirst($txn->payment_method) }}</td>
                    <td style="font-size:9px;">
                        @if($locUrl)
                            <a href="{{ $locUrl }}" style="color:#1d4ed8;text-decoration:underline;font-weight:bold;">{{ $locLabel }}</a>
                            <div style="color:#1d4ed8;font-size:7px;word-break:break-all;">{{ $locUrl }}</div>
                        @else
                            <span style="color:#9ca3af;">—</span>
                        @endif
                    </td>
                    <td class="text-end">{{ money($txn->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">No transactions.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top:16px;">Generated on {{ now()->format('d M Y H:i') }}</p>
</body>
</html>
