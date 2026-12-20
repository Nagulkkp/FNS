<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 16px 18px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #1e293b; margin: 0; }
        h2 { margin: 0; color: #0f766e; font-size: 16px; }
        h3 { margin: 2px 0; color: #0f172a; font-size: 12px; }
        .muted { color: #64748b; font-size: 8px; }
        .header { border-bottom: 2px solid #0f766e; padding-bottom: 6px; margin-bottom: 8px; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .summary-table td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 4px 8px; vertical-align: top; }
        .summary-label { font-size: 7px; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; }
        .summary-val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 1px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data th {
            background: #0f766e;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            padding: 5px 5px;
            border: 1px solid #0f766e;
            text-align: left;
        }
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            vertical-align: top;
            font-size: 8px;
        }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .map-link { color: #1d4ed8; font-weight: bold; text-decoration: underline; }
        .map-url { display: block; color: #1d4ed8; font-size: 6.2px; word-break: break-all; margin-top: 2px; text-decoration: none; }
        .tel-link { color: #0f172a; text-decoration: none; }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 3px;
            font-size: 6.8px;
            font-weight: bold;
            border: 1px solid #cbd5e1;
        }
        .badge-paid { background: #dcfce7; color: #166534; border-color: #86efac; }
        .badge-pending { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .badge-missing { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .badge-settled { background: #e2e8f0; color: #334155; border-color: #cbd5e1; }
        .badge-nogps { background: #f1f5f9; color: #64748b; border-color: #cbd5e1; margin-top: 2px; }
        .footer { margin-top: 8px; font-size: 7.5px; color: #64748b; }
    </style>
</head>
<body>
    @php
        $dateFormatted = \Carbon\Carbon::parse($report['date'])->format('d M Y');
        $isCustomer = $routeMode === 'customer';
        $reportTitle = $isCustomer ? 'Customer Wise Route Report' : 'Collection Date Route Report';
        $counts = $report['customer_route_counts'] ?? [];
    @endphp

    <div class="header">
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="border:none; padding:0;">
                    <h2>{{ $setting->company_name }}</h2>
                    <div class="muted">
                        {{ $setting->company_address }}
                        @if($setting->company_phone) &middot; {{ $setting->company_phone }} @endif
                        @if($setting->company_email) &middot; {{ $setting->company_email }} @endif
                    </div>
                </td>
                <td style="border:none; padding:0; text-align:right; vertical-align:bottom;">
                    <h3>{{ $reportTitle }}</h3>
                    <div class="muted">
                        Date: <strong>{{ $dateFormatted }}</strong>
                        &middot; Area: <strong>{{ $areaLabel }}</strong>
                        @if($isCustomer && $statusFilter !== 'all')
                            &middot; Filter: <strong>{{ ucfirst($statusFilter) }}</strong>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-table">
        @if($isCustomer)
            <tr>
                <td><div class="summary-label">Total Customers</div><div class="summary-val">{{ count($rows) }}</div></td>
                <td><div class="summary-label">Paid Today</div><div class="summary-val" style="color:#166534;">{{ $counts['paid'] ?? 0 }}</div></td>
                <td><div class="summary-label">Pending</div><div class="summary-val" style="color:#991b1b;">{{ $counts['pending'] ?? 0 }}</div></td>
                <td><div class="summary-label">Missing (Nill)</div><div class="summary-val" style="color:#92400e;">{{ $counts['missing'] ?? 0 }}</div></td>
                <td><div class="summary-label">Settled</div><div class="summary-val">{{ $counts['settled'] ?? 0 }}</div></td>
                <td><div class="summary-label">Mapped GPS</div><div class="summary-val" style="color:#0f766e;">{{ $counts['mapped'] ?? 0 }}</div></td>
                <td><div class="summary-label">No GPS</div><div class="summary-val" style="color:#64748b;">{{ $counts['unmapped'] ?? 0 }}</div></td>
            </tr>
        @else
            <tr>
                <td><div class="summary-label">Total Collected</div><div class="summary-val" style="color:#166534;">{{ money($report['total_collected']) }}</div></td>
                <td><div class="summary-label">Customers Visited</div><div class="summary-val">{{ $report['customers_visited'] }}</div></td>
                <td><div class="summary-label">Entries</div><div class="summary-val">{{ count($rows) }}</div></td>
                <td><div class="summary-label">Mapped Stops</div><div class="summary-val" style="color:#0f766e;">{{ count($report['mapped_stops']) }}</div></td>
                <td><div class="summary-label">Total Distance (Haversine)</div><div class="summary-val">{{ number_format($report['total_distance_km'], 2) }} km</div></td>
            </tr>
        @endif
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%;" class="text-center">#</th>
                <th style="width:17%;">Customer</th>
                <th style="width:10%;">Mobile</th>
                <th style="width:10%;">Area</th>
                <th style="width:18%;">Address / Location</th>
                <th style="width:20%;">Location URL (Click to Open Map)</th>
                <th style="width:8%;" class="text-center">Status</th>
                @if($isCustomer)
                    <th style="width:7%;" class="text-end">Balance</th>
                    <th style="width:6%;" class="text-end">Paid</th>
                @else
                    <th style="width:6%;" class="text-center">Time</th>
                    <th style="width:7%;" class="text-end">Amount</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                @php
                    $areaText = trim(implode(' — ', array_filter([$row['area_code'] ?? null, $row['area_name'] ?? null])));
                    $navUrl = $row['navigation_url'] ?? null;
                    $telUrl = $row['tel_url'] ?? null;
                    $rStatus = $row['route_status'] ?? 'paid';
                    $badgeClass = match ($rStatus) {
                        'paid'    => 'badge-paid',
                        'missing' => 'badge-missing',
                        'pending' => 'badge-pending',
                        default   => 'badge-settled',
                    };
                @endphp
                <tr>
                    <td class="text-center"><strong>{{ $isCustomer ? ($idx + 1) : ($row['visit_order'] ?? ($idx + 1)) }}</strong></td>
                    <td>
                        <strong>{{ $row['customer_name'] ?? '' }}</strong>
                        @if(!empty($row['customer_code']))
                            <div class="muted">{{ $row['customer_code'] }}</div>
                        @endif
                    </td>
                    <td>
                        @if(!empty($row['phone']))
                            @if($telUrl)
                                <a href="{{ $telUrl }}" class="tel-link">{{ $row['phone'] }}</a>
                            @else
                                {{ $row['phone'] }}
                            @endif
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>{{ $areaText !== '' ? $areaText : '—' }}</td>
                    <td>
                        @if(!empty($row['location_text']))
                            {{ $row['location_text'] }}
                        @else
                            <span class="muted">No address saved</span>
                        @endif
                        @if(!empty($row['has_location']) && $row['latitude'] !== null && $row['longitude'] !== null)
                            <div class="muted">{{ number_format((float) $row['latitude'], 6) }}, {{ number_format((float) $row['longitude'], 6) }}</div>
                        @endif
                    </td>
                    <td>
                        @if($navUrl)
                            <a href="{{ $navUrl }}" class="map-link">Open in Google Maps</a>
                            <a href="{{ $navUrl }}" class="map-url">{{ $navUrl }}</a>
                        @else
                            <span class="muted">No GPS location saved</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($isCustomer)
                            <span class="badge {{ $badgeClass }}">{{ $row['status_label'] ?? 'Active' }}</span>
                            @if(empty($row['has_location']))
                                <div><span class="badge badge-nogps">No GPS</span></div>
                            @endif
                        @else
                            <span class="badge badge-paid">Visited</span>
                            @if(!empty($row['has_missing_amount']))
                                <div><span class="badge badge-missing">Missing</span></div>
                            @endif
                            @if(empty($row['has_location']))
                                <div><span class="badge badge-nogps">No GPS</span></div>
                            @endif
                        @endif
                    </td>
                    @if($isCustomer)
                        <td class="text-end">{{ money($row['balance'] ?? 0) }}</td>
                        <td class="text-end">{{ (float) ($row['collected_amount_today'] ?? 0) > 0 ? money($row['collected_amount_today']) : '—' }}</td>
                    @else
                        <td class="text-center">{{ $row['collected_time'] ?? '—' }}</td>
                        <td class="text-end"><strong>{{ money($row['amount'] ?? 0) }}</strong></td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center muted" style="padding:14px;">No records found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ now()->format('d M Y, h:i A') }} &middot; Click any "Open in Google Maps" link or URL to open the customer's exact location.
    </div>
</body>
</html>
