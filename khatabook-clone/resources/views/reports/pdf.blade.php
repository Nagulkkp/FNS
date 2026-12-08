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

    <table class="summary" style="margin-top:8px;width:60%;">
        <tr><td class="label">Credit Total</td><td class="val text-end">{{ money($report['credit_total']) }}</td></tr>
        <tr><td class="label">Debit Total</td><td class="val text-end">{{ money($report['debit_total']) }}</td></tr>
        <tr><td class="label">Collection Total</td><td class="val text-end">{{ money($report['collection_total']) }}</td></tr>
        <tr><td class="label">Balance Total</td><td class="val text-end">{{ money($report['balance_total']) }}</td></tr>
    </table>

    <table>
        <thead>
            <tr><th>Date</th><th>Txn No</th><th>Party</th><th>Type</th><th>Method</th><th class="text-end">Amount</th></tr>
        </thead>
        <tbody>
            @forelse($report['transactions'] as $txn)
                @php $party = party_name($txn->ledger->customer ?? $txn->ledger->supplier); @endphp
                <tr>
                    <td>{{ $txn->transaction_date->format('d M Y') }}</td>
                    <td>{{ $txn->transaction_no }}</td>
                    <td>{{ $party }}</td>
                    <td>{{ ucfirst($txn->transaction_type) }}</td>
                    <td>{{ ucfirst($txn->payment_method) }}</td>
                    <td class="text-end">{{ money($txn->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">No transactions.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top:16px;">Generated on {{ now()->format('d M Y H:i') }}</p>
</body>
</html>
