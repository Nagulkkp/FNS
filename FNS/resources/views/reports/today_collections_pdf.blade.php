<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 14px 16px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1e293b; margin: 0; }
        h2 { margin: 0; color: #0f766e; font-size: 15px; }
        h3 { margin: 1px 0; color: #0f172a; font-size: 11px; }
        .muted { color: #64748b; font-size: 7px; }
        .hdr { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0f766e; margin-bottom: 6px; padding-bottom: 4px; }
        .hdr td { padding: 0 0 4px 0; vertical-align: bottom; }
        .sum { width: 100%; border-collapse: collapse; margin-bottom: 6px; table-layout: fixed; }
        .sum td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 3px 6px; font-size: 7.5px; }
        .sum b { display: block; font-size: 10px; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data th {
            background: #0f766e;
            color: #ffffff;
            font-size: 7.2px;
            font-weight: bold;
            padding: 4px 4px;
            border: 1px solid #0f766e;
            text-align: left;
        }
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 3px 4px;
            vertical-align: top;
            font-size: 7.2px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.data tbody tr.alt td { background: #f8fafc; }
        .page-break { page-break-after: always; }
        .r { text-align: right; }
        .c { text-align: center; }
        .map-link { color: #1d4ed8; font-weight: bold; text-decoration: underline; }
        .tel { color: #0f172a; text-decoration: none; }
        .b { font-weight: bold; }
        .paid { color: #166534; font-weight: bold; }
        .pend { color: #991b1b; font-weight: bold; }
        .miss { color: #92400e; font-weight: bold; }
        .setl { color: #475569; }
        .footer { margin-top: 6px; font-size: 7px; color: #64748b; }
    </style>
</head>
<body>
    @php
        $dateFormatted = \Carbon\Carbon::parse($report['date'])->format('d M Y');
        $isCustomer    = $routeMode === 'customer';
        $reportTitle   = $isCustomer ? 'Customer Wise Route Report' : 'Collection Date Route Report';
        $counts        = $report['customer_route_counts'] ?? [];
        $chunks        = empty($rows) ? [[]] : array_chunk(array_values($rows), 25);
        $totalChunks   = count($chunks);
    @endphp

    <table class="hdr">
        <tr>
            <td>
                <h2>{{ $setting->company_name }}</h2>
                <div class="muted">
                    {{ $setting->company_address }}
                    @if($setting->company_phone) &middot; {{ $setting->company_phone }} @endif
                    @if($setting->company_email) &middot; {{ $setting->company_email }} @endif
                </div>
            </td>
            <td class="r">
                <h3>{{ $reportTitle }}</h3>
                <div class="muted">
                    Date: <b>{{ $dateFormatted }}</b>
                    &middot; Area: <b>{{ $areaLabel }}</b>
                    @if($isCustomer && $statusFilter !== 'all')
                        &middot; Filter: <b>{{ ucfirst($statusFilter) }}</b>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="sum">
        @if($isCustomer)
            <tr>
                <td>Total Customers<b>{{ count($rows) }}</b></td>
                <td>Paid Today<b style="color:#166534;">{{ $counts['paid'] ?? 0 }}</b></td>
                <td>Pending<b style="color:#991b1b;">{{ $counts['pending'] ?? 0 }}</b></td>
                <td>Missing (Nill)<b style="color:#92400e;">{{ $counts['missing'] ?? 0 }}</b></td>
                <td>Settled<b>{{ $counts['settled'] ?? 0 }}</b></td>
                <td>Mapped GPS<b style="color:#0f766e;">{{ $counts['mapped'] ?? 0 }}</b></td>
                <td>No GPS<b style="color:#64748b;">{{ $counts['unmapped'] ?? 0 }}</b></td>
            </tr>
        @else
            <tr>
                <td>Total Collected<b style="color:#166534;">{{ money($report['total_collected']) }}</b></td>
                <td>Customers Visited<b>{{ $report['customers_visited'] }}</b></td>
                <td>Entries<b>{{ count($rows) }}</b></td>
                <td>Mapped Stops<b style="color:#0f766e;">{{ count($report['mapped_stops']) }}</b></td>
                <td>Total Distance<b>{{ number_format($report['total_distance_km'], 2) }} km</b></td>
            </tr>
        @endif
    </table>

    @foreach($chunks as $chunkIdx => $chunkRows)
        <table class="data @if($chunkIdx < $totalChunks - 1) page-break @endif">
            <thead>
                <tr>
                    <th style="width:4%;" class="c">#</th>
                    <th style="width:18%;">Customer</th>
                    <th style="width:10%;">Mobile</th>
                    <th style="width:10%;">Area</th>
                    <th style="width:21%;">Address / Location</th>
                    <th style="width:15%;">Location URL</th>
                    <th style="width:8%;" class="c">Status</th>
                    @if($isCustomer)
                        <th style="width:8%;" class="r">Balance</th>
                        <th style="width:6%;" class="r">Paid</th>
                    @else
                        <th style="width:7%;" class="c">Time</th>
                        <th style="width:7%;" class="r">Amount</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($chunkRows as $i => $row)
                    @php
                        $rowNum   = $isCustomer ? (($chunkIdx * 25) + $i + 1) : ($row['visit_order'] ?? (($chunkIdx * 25) + $i + 1));
                        $areaText = trim(implode(' - ', array_filter([$row['area_code'] ?? null, $row['area_name'] ?? null])));
                        $navUrl   = $row['navigation_url'] ?? null;
                        $telUrl   = $row['tel_url'] ?? null;
                        $rStatus  = $row['route_status'] ?? 'paid';
                        $stCls    = match ($rStatus) {
                            'paid'    => 'paid',
                            'missing' => 'miss',
                            'pending' => 'pend',
                            default   => 'setl',
                        };
                    @endphp
                    <tr class="{{ $i % 2 === 1 ? 'alt' : '' }}">
                        <td class="c b">{{ $rowNum }}</td>
                        <td>
                            <span class="b">{{ $row['customer_name'] ?? '' }}</span>
                            @if(!empty($row['customer_code']))<br><span class="muted">{{ $row['customer_code'] }}</span>@endif
                        </td>
                        <td>
                            @if(!empty($row['phone']))
                                @if($telUrl)<a href="{{ $telUrl }}" class="tel">{{ $row['phone'] }}</a>@else{{ $row['phone'] }}@endif
                            @else<span class="muted">—</span>@endif
                        </td>
                        <td>{{ $areaText !== '' ? $areaText : '—' }}</td>
                        <td>
                            {{ !empty($row['location_text']) ? $row['location_text'] : '—' }}
                            @if(!empty($row['has_location']) && $row['latitude'] !== null && $row['longitude'] !== null)
                                <br><span class="muted">{{ number_format((float) $row['latitude'], 5) }}, {{ number_format((float) $row['longitude'], 5) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($navUrl)
                                <a href="{{ $navUrl }}" class="map-link">Open in Google Maps</a>
                            @else
                                <span class="muted">No GPS</span>
                            @endif
                        </td>
                        <td class="c">
                            @if($isCustomer)
                                <span class="{{ $stCls }}">{{ $row['status_label'] ?? 'Active' }}</span>
                                @if(empty($row['has_location']))<br><span class="muted">No GPS</span>@endif
                            @else
                                <span class="paid">Visited</span>
                                @if(!empty($row['has_missing_amount']))<br><span class="miss">Missing</span>@endif
                                @if(empty($row['has_location']))<br><span class="muted">No GPS</span>@endif
                            @endif
                        </td>
                        @if($isCustomer)
                            <td class="r">{{ money($row['balance'] ?? 0) }}</td>
                            <td class="r">{{ (float) ($row['collected_amount_today'] ?? 0) > 0 ? money($row['collected_amount_today']) : '—' }}</td>
                        @else
                            <td class="c">{{ $row['collected_time'] ?? '—' }}</td>
                            <td class="r b">{{ money($row['amount'] ?? 0) }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9" class="c muted" style="padding:12px;">No records found for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        Generated on {{ now()->format('d M Y, h:i A') }} &middot; Page size: A4 Landscape &middot; Click "Open in Google Maps" to open the customer's exact location.
    </div>
</body>
</html>
