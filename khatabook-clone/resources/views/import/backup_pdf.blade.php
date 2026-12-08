<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Data Backup — {{ now()->format('d M Y') }}</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1f2937; background: #fff; }
.header { border-bottom: 2px solid #0f766e; padding-bottom: 8px; margin-bottom: 12px; }
.header h1 { font-size: 14px; color: #0f766e; }
.header .meta { color: #6b7280; font-size: 8px; margin-top: 2px; }
h2 { font-size: 10px; color: #0f766e; border-bottom: 1px solid #d1fae5; padding-bottom: 3px;
     margin-top: 14px; margin-bottom: 5px; text-transform: uppercase; letter-spacing: .05em; }
table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
thead th { background: #f0fdf4; color: #065f46; padding: 4px 6px; text-align: left;
           font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: .04em;
           border: 1px solid #d1fae5; }
tbody td { padding: 3px 6px; border: 1px solid #e5e7eb; vertical-align: top; }
tbody tr:nth-child(even) td { background: #fafafa; }
.count { font-size: 8px; color: #6b7280; margin-bottom: 4px; }
.page-break { page-break-after: always; }
</style>
</head>
<body>

<div class="header">
    <h1>Data Backup Report</h1>
    <div class="meta">Generated: {{ now()->format('d M Y, H:i') }} &nbsp;·&nbsp; Sections: {{ implode(', ', array_map('ucfirst', $include)) }}</div>
</div>

@if(isset($data['customers']))
<h2>Customers</h2>
<p class="count">{{ $data['customers']->count() }} records</p>
<table>
    <thead>
        <tr><th>Code</th><th>Name</th><th>Phone</th><th>Area</th><th>Balance</th><th>Status</th><th>Missing</th></tr>
    </thead>
    <tbody>
        @foreach($data['customers'] as $c)
        <tr>
            <td>{{ $c->customer_code }}</td>
            <td>{{ $c->name }}</td>
            <td>{{ $c->phone ?? '—' }}</td>
            <td>{{ $c->area?->code ?? '—' }}</td>
            <td>{{ number_format((float) $c->current_balance, 2) }}</td>
            <td>{{ ucfirst($c->status) }}</td>
            <td>{{ $c->has_missing_amount ? 'Yes' : 'No' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

@if(isset($data['transactions']))
<h2>Transactions</h2>
<p class="count">{{ $data['transactions']->count() }} records</p>
<table>
    <thead>
        <tr><th>Txn No</th><th>Date</th><th>Customer</th><th>Type</th><th>Method</th><th>Amount</th><th>Note</th></tr>
    </thead>
    <tbody>
        @foreach($data['transactions'] as $t)
        <tr>
            <td>{{ $t->transaction_no }}</td>
            <td>{{ $t->transaction_date->format('d M Y') }}</td>
            <td>{{ $t->ledger->customer?->name ?? $t->ledger->supplier?->name ?? '—' }}</td>
            <td>{{ ucfirst($t->transaction_type) }}</td>
            <td>{{ ucfirst($t->payment_method) }}</td>
            <td>{{ number_format((float) $t->amount, 2) }}</td>
            <td>{{ $t->note ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

@if(isset($data['ledgers']))
<h2>Ledgers</h2>
<p class="count">{{ $data['ledgers']->count() }} records</p>
<table>
    <thead>
        <tr><th>Ledger No</th><th>Type</th><th>Party</th><th>Total</th><th>Paid</th><th>Balance</th><th>Remarks</th></tr>
    </thead>
    <tbody>
        @foreach($data['ledgers'] as $l)
        <tr>
            <td>{{ $l->ledger_no }}</td>
            <td>{{ ucfirst($l->ledger_type) }}</td>
            <td>{{ $l->customer?->name ?? $l->supplier?->name ?? '—' }}</td>
            <td>{{ number_format((float) $l->total_amount, 2) }}</td>
            <td>{{ number_format((float) $l->paid_amount, 2) }}</td>
            <td>{{ number_format((float) $l->balance_amount, 2) }}</td>
            <td>{{ $l->remarks ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

@if(isset($data['reminders']))
<h2>Reminders</h2>
<p class="count">{{ $data['reminders']->count() }} records</p>
<table>
    <thead>
        <tr><th>Customer</th><th>Date</th><th>Status</th><th>Message</th></tr>
    </thead>
    <tbody>
        @foreach($data['reminders'] as $r)
        <tr>
            <td>{{ $r->customer?->name ?? '—' }}</td>
            <td>{{ $r->reminder_date->format('d M Y') }}</td>
            <td>{{ ucfirst($r->status) }}</td>
            <td>{{ $r->message ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif

</body>
</html>
