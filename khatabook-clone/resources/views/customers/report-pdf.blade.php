<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 0; padding: 0; }
    h1 { font-size: 15px; margin: 0 0 4px; color: #111827; }
    .meta { font-size: 9px; color: #6b7280; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f1f5f9; padding: 6px 8px; text-align: left; font-size: 9px;
         text-transform: uppercase; letter-spacing: .04em; color: #475569;
         border-bottom: 2px solid #e2e8f0; }
    td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    tr:nth-child(even) td { background: #fafafa; }
    .num { text-align: right; }
    .profit  { color: #16a34a; font-weight: 700; }
    .loss    { color: #dc2626; font-weight: 700; }
    .badge { display:inline-block; padding:2px 6px; border-radius:4px; font-size:8px; font-weight:700; }
    .badge-profit { background:#dcfce7; color:#15803d; }
    .badge-loss   { background:#fee2e2; color:#b91c1c; }
    .footer { margin-top: 14px; font-size: 8px; color: #9ca3af; text-align: right; }
    .title-bar { margin-bottom: 12px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }
    .summary { display: inline-block; margin-right: 16px; font-size: 9px; }
    .summary b { font-size: 12px; }
</style>
</head>
<body>

<div class="title-bar">
    <h1>Customer Profit / Loss Report</h1>
    <div class="meta">
        Generated: {{ now()->format('d M Y, h:i A') }}
        @if($filter) &nbsp;·&nbsp; Filter: <strong>{{ ucfirst($filter) }} customers</strong> @endif
        &nbsp;·&nbsp; Total: <strong>{{ $customers->count() }}</strong> customers
    </div>
    @php
        $totalProfit   = $customers->where('loan_profit', '>', 0)->sum('loan_profit');
        $totalLoss     = abs($customers->where('loan_profit', '<=', 0)->sum('loan_profit'));
        $profitCount   = $customers->where('loan_profit', '>', 0)->count();
        $lossCount     = $customers->where('loan_profit', '<=', 0)->count();
    @endphp
    <div>
        <span class="summary">Profitable: <b style="color:#16a34a">{{ $profitCount }}</b></span>
        <span class="summary">Loss: <b style="color:#dc2626">{{ $lossCount }}</b></span>
        <span class="summary">Total Profit: <b style="color:#16a34a">₹{{ number_format($totalProfit, 2) }}</b></span>
        <span class="summary">Total Loss: <b style="color:#dc2626">₹{{ number_format($totalLoss, 2) }}</b></span>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Customer</th>
            <th>Area</th>
            <th>Phone</th>
            <th class="num">Total Lent</th>
            <th class="num">Collected</th>
            <th class="num">Profit / Loss</th>
            <th>Status</th>
            <th>Rating</th>
            <th class="num">Outstanding</th>
        </tr>
    </thead>
    <tbody>
        @foreach($customers as $i => $c)
            @php
                $profit = (float) $c->loan_profit;
                $r = $ratings[$c->id] ?? [];
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>
                    <strong>{{ party_name($c) }}</strong><br>
                    <span style="color:#9ca3af;font-size:8px">{{ $c->customer_code }}</span>
                </td>
                <td>{{ $c->area?->code ?? '—' }}</td>
                <td>{{ $c->phone }}</td>
                <td class="num">₹{{ number_format((float)$c->total_lent, 2) }}</td>
                <td class="num">₹{{ number_format((float)$c->total_collected, 2) }}</td>
                <td class="num {{ $profit >= 0 ? 'profit' : 'loss' }}">
                    {{ $profit >= 0 ? '' : '−' }}₹{{ number_format(abs($profit), 2) }}
                </td>
                <td>
                    <span class="badge {{ $profit >= 0 ? 'badge-profit' : 'badge-loss' }}">
                        {{ $profit >= 0 ? 'Profit' : 'Loss' }}
                    </span>
                </td>
                <td>{{ $r['label'] ?? 'Unrated' }} {{ $r['percent'] !== null ? '('.$r['percent'].'%)' : '' }}</td>
                <td class="num {{ ($r['outstanding'] ?? 0) > 0 ? 'loss' : '' }}">
                    {{ ($r['outstanding'] ?? 0) > 0 ? '₹'.number_format($r['outstanding'], 2) : '—' }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="footer">MFNS — Customer Profit Report · {{ now()->format('d M Y') }}</div>
</body>
</html>
