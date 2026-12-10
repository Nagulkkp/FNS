@props([
    'debit'          => 0,        // total debit / "given out"
    'credit'         => 0,        // total credit / "received"
    'net'            => null,     // signed net; if null, computed as debit - credit
    'title'          => null,     // optional card heading
    'subtitle'       => null,     // optional muted heading note
    'icon'           => 'bi-calculator',
    'debitLabel'     => 'Total Debit (−)',
    'creditLabel'    => 'Total Credit (+)',
    'netLabel'       => 'Net Balance',
    'debitHint'      => null,
    'creditHint'     => null,
    'netHint'        => null,
    'progressPct'    => null,
    'showGrandTotal' => false,
])
@php
    $netVal = is_null($net) ? ((float) $debit - (float) $credit) : (float) $net;
    $netRounded = round($netVal, 2);
@endphp
<div {{ $attributes->merge(['class' => 'metric-card']) }}>
    @if($title)
        <div class="metric-card__head">
            <i class="bi {{ $icon }}"></i>
            <span>{{ $title }}</span>
            @if($subtitle)<span class="metric-card__sub">{{ $subtitle }}</span>@endif
        </div>
    @endif
    <div class="metric-card__body">
        <div class="metric-grid">
            <div class="metric-tile metric-tile--debit">
                <div class="metric-tile__label">{{ $debitLabel }}</div>
                <div class="metric-tile__value tabular-nums">{{ money($debit) }}</div>
                @if($debitHint)<div class="small text-muted mt-1 tabular-nums" style="font-size:.7rem">{{ $debitHint }}</div>@endif
            </div>
            <div class="metric-tile metric-tile--credit">
                <div class="metric-tile__label">{{ $creditLabel }}</div>
                <div class="metric-tile__value tabular-nums">{{ money($credit) }}</div>
                @if($creditHint)<div class="small text-muted mt-1 tabular-nums" style="font-size:.7rem">{{ $creditHint }}</div>@endif
            </div>
            <div class="metric-tile metric-tile--net">
                <div class="metric-tile__label">{{ $netLabel }}</div>
                <div class="metric-tile__value tabular-nums">
                    @if($netRounded > 0)
                        <span class="text-debit">{{ money(abs($netVal)) }} <small>Dr</small></span>
                    @elseif($netRounded < 0)
                        <span class="text-credit">{{ money(abs($netVal)) }} <small>Cr</small></span>
                    @else
                        <span class="text-muted">{{ money(0) }}</span>
                    @endif
                </div>
                @if($netHint)<div class="small text-muted mt-1 tabular-nums" style="font-size:.7rem">{{ $netHint }}</div>@endif
                @if(!is_null($progressPct))
                    <div class="mini-progress" style="max-width:160px;margin:.35rem auto 0">
                        <div class="mini-progress__fill" style="width:{{ max(0, min(100, (int) $progressPct)) }}%"></div>
                    </div>
                @endif
            </div>
        </div>
        @if($showGrandTotal)
            <div class="metric-foot">
                <span class="metric-foot__label">Grand Total</span>
                <div class="metric-foot__vals tabular-nums">
                    <span class="fw-bold text-debit">{{ money($debit) }}</span>
                    <span class="fw-bold text-credit">{{ money($credit) }}</span>
                </div>
            </div>
        @endif
    </div>
</div>
