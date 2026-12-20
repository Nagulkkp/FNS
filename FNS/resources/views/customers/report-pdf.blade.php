<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 0; padding: 0; }
    h1 { font-size: 15px; margin: 0 0 4px; color: #111827; }
    .meta { font-size: 9px; color: #6b7280; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .page-break { page-break-after: always; }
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
    .badge-trust-reliable       { background:#dcfce7; color:#15803d; }
    .badge-trust-partial_chance { background:#fef3c7; color:#b45309; }
    .badge-trust-not_payable    { background:#fee2e2; color:#b91c1c; }
    .footer { margin-top: 14px; font-size: 8px; color: #9ca3af; text-align: right; }
    .title-bar { margin-bottom: 12px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; }
    .summary { display: inline-block; margin-right: 16px; font-size: 9px; }
    .summary b { font-size: 12px; }
</style>
</head>
<body>

<div class="title-bar">
    <h1>Customer Collectability &amp; Profit Report</h1>
    <div class="meta">
        Generated: {{ now()->format('d M Y, h:i A') }}
        @if(!empty($filter)) &nbsp;·&nbsp; Profit: <strong>{{ ucfirst($filter) }}</strong> @endif
        @if(!empty($trustFlag)) &nbsp;·&nbsp; Flag: <strong>{{ \App\Services\CustomerCollectabilityService::meta($trustFlag)['label'] }}</strong> @endif
        @if(!empty($unpaidFilter)) &nbsp;·&nbsp; Unpaid: <strong>{{ str_replace('_', ' ', $unpaidFilter) }}</strong> @endif
        &nbsp;·&nbsp; Total: <strong>{{ $customers->count() }}</strong> customers
    </div>
    @php
        $totalProfit   = $customers->where('loan_profit', '>', 0)->sum('loan_profit');
        $totalLoss     = abs($customers->where('loan_profit', '<=', 0)->sum('loan_profit'));
        $profitCount   = $customers->where('loan_profit', '>', 0)->count();
        $lossCount     = $customers->where('loan_profit', '<=', 0)->count();
        $hb            = $headerBreakdown ?? [];
    @endphp
    <div>
        <span class="summary">Profitable: <b style="color:#16a34a">{{ $profitCount }}</b></span>
        <span class="summary">Loss: <b style="color:#dc2626">{{ $lossCount }}</b></span>
        <span class="summary">Total Profit: <b style="color:#16a34a">₹{{ number_format($totalProfit, 2) }}</b></span>
        <span class="summary">Total Loss: <b style="color:#dc2626">₹{{ number_format($totalLoss, 2) }}</b></span>
        @if(!empty($hb))
            <span class="summary">Active Collectable: <b style="color:#0f766e">₹{{ number_format((float) ($hb['active_collectable_amount'] ?? 0), 2) }}</b></span>
            <span class="summary">Will Pay: <b style="color:#15803d">₹{{ number_format((float) ($hb['reliable_amount'] ?? 0), 2) }} ({{ $hb['reliable_count'] ?? 0 }})</b></span>
            <span class="summary">Chance: <b style="color:#b45309">₹{{ number_format((float) ($hb['chance_amount'] ?? 0), 2) }} ({{ $hb['chance_count'] ?? 0 }})</b></span>
            <span class="summary">Won't Pay / Nill: <b style="color:#b91c1c">₹{{ number_format((float) ($hb['not_payable_amount'] ?? 0), 2) }} ({{ $hb['not_payable_count'] ?? 0 }})</b></span>
        @endif
    </div>
</div>

@php
    $custChunks = $customers->isEmpty() ? collect([collect()]) : $customers->values()->chunk(25);
    $totalCustChunks = $custChunks->count();
@endphp
@foreach($custChunks as $chunkIdx => $chunkCustomers)
<table class="@if($chunkIdx < $totalCustChunks - 1) page-break @endif">
    <thead>
        <tr>
            <th style="width:3%">#</th>
            <th style="width:13%">Customer</th>
            <th style="width:5%">Area</th>
            <th style="width:8%">Phone</th>
            <th style="width:14%">Permanent Location</th>
            <th style="width:8%">Trust Flag</th>
            <th style="width:8%">Last Paid</th>
            <th style="width:7%" class="num">Lent</th>
            <th style="width:7%" class="num">Collected</th>
            <th style="width:6%" class="num">Disc</th>
            <th style="width:6%" class="num">Ref</th>
            <th style="width:7%" class="num">Net P/L</th>
            <th style="width:8%" class="num">Outst.</th>
        </tr>
    </thead>
    <tbody>
        @foreach($chunkCustomers as $i => $c)
            @php
                $profit = (float) $c->loan_profit;
                $r   = $ratings[$c->id] ?? [];
                $col = ($collectability ?? [])[$c->id] ?? null;
                $flagKey = $col['flag'] ?? 'reliable';
                $flagLabel = $col['meta']['label'] ?? 'Will Pay';
                $permAddr = \App\Services\TodayCollectionReportService::formatLocationText($c->address, $c->landmark);
            @endphp
            <tr>
                <td>{{ ($chunkIdx * 25) + $loop->iteration }}</td>
                <td>
                    <strong>{{ party_name($c) }}</strong><br>
                    <span style="color:#9ca3af;font-size:7px">{{ $c->customer_code }}</span>
                </td>
                <td>{{ $c->area?->code ?? '—' }}</td>
                <td>{{ $c->phone }}</td>
                <td style="font-size:7.5px">
                    @if($permAddr){{ $permAddr }}<br>@endif
                    @if($c->hasLocation())
                        <a href="{{ $c->navigation_url }}" style="color:#1d4ed8;font-weight:bold;text-decoration:underline;">Permanent Map</a>
                    @elseif(!$permAddr)
                        <span style="color:#9ca3af">No GPS</span>
                    @endif
                </td>
                <td><span class="badge badge-trust-{{ $flagKey }}">{{ $flagLabel }}</span></td>
                <td style="font-size:7.5px">
                    @if(!empty($col['last_payment_date']))
                        {{ \Carbon\Carbon::parse($col['last_payment_date'])->format('d M Y') }}
                        @if(($col['days_unpaid'] ?? null) !== null)<br><span style="color:#6b7280;font-size:7px">{{ $col['days_unpaid'] }}d ago</span>@endif
                    @else
                        <span style="color:#9ca3af">No payment</span>
                    @endif
                </td>
                <td class="num">₹{{ number_format((float)$c->total_lent, 0) }}</td>
                <td class="num">₹{{ number_format((float)$c->total_collected, 0) }}</td>
                <td class="num">{{ (float)($c->total_discount ?? 0) > 0 ? '₹'.number_format((float)$c->total_discount, 0) : '—' }}</td>
                <td class="num">{{ (float)($c->total_referral_bonus ?? 0) > 0 ? '₹'.number_format((float)$c->total_referral_bonus, 0) : '—' }}</td>
                <td class="num {{ $profit >= 0 ? 'profit' : 'loss' }}">{{ $profit >= 0 ? '' : '−' }}₹{{ number_format(abs($profit), 0) }}</td>
                <td class="num {{ ($r['outstanding'] ?? 0) > 0 ? 'loss' : '' }}">{{ ($r['outstanding'] ?? 0) > 0 ? '₹'.number_format($r['outstanding'], 0) : '—' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endforeach

<div class="footer">MFNS — Customer Profit Report · {{ now()->format('d M Y') }}</div>
</body>
</html>
