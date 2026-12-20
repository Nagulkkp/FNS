@forelse($customers as $customer)
    @php
        $bal = $customer->current_balance;
        $pct = $returnPercentages[$customer->id] ?? null;
        $colInfo = ($collectability ?? [])[$customer->id] ?? null;
        $colMeta = $colInfo['meta'] ?? null;
    @endphp
    {{-- Desktop: opens right panel via AJAX --}}
    <div class="khata-customer-item d-none d-lg-flex"
         data-id="{{ $customer->id }}"
         data-url="{{ route('customers.panel', $customer) }}"
         onclick="loadCustomerPanel(this)">
        <label class="cust-select-wrap" onclick="event.stopPropagation()" title="Select">
            <input type="checkbox" class="cust-select-chk" value="{{ $customer->id }}" onchange="custSelectChanged(this)">
            <span class="avatar avatar-sm cust-avatar"
                  style="background:{{ $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280') }}"
              data-name="{{ party_name($customer) }}"
              data-code="{{ $customer->customer_code }}"
              data-phone="{{ ($customer->phone && $customer->phone !== '0000000000') ? $customer->phone : '—' }}"
              data-txn-no="{{ $customer->last_txn_no ?? '—' }}"
              data-txn-date="{{ $customer->last_txn_at ? \Carbon\Carbon::parse($customer->last_txn_at)->format('d M Y') : '—' }}"
              data-txn-type="{{ $customer->last_txn_type ? ucfirst($customer->last_txn_type) : '—' }}"
              data-payment-method="{{ $customer->last_payment_method ? ucwords(str_replace('_', ' ', $customer->last_payment_method)) : '—' }}"
              data-txn-amount="{{ $customer->last_txn_amount ? money($customer->last_txn_amount) : '—' }}"
              data-balance="{{ money(abs($bal)) }}"
              data-balance-type="{{ $bal > 0 ? 'You\'ll Get' : ($bal < 0 ? 'You\'ll Give' : 'Settled') }}"
              data-balance-color="{{ $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280') }}">
                {{ strtoupper(substr(party_name($customer), 0, 1)) }}
            </span>
            <span class="cust-av-check"><i class="bi bi-check-lg"></i></span>
        </label>
        {{-- Name + date (always visible) --}}
        <div class="cust-col-info min-w-0 px-2">
            <div class="d-flex align-items-center gap-1 flex-wrap cust-name-line">
                <span class="fw-semibold text-dark text-truncate" style="font-size:.84rem;min-width:0" title="{{ party_name($customer) }}">{{ party_name($customer) }}</span>
                <button type="button"
                        class="area-badge border-0 flex-shrink-0 cust-area-inline {{ $customer->area ? '' : 'opacity-75' }}"
                        style="font-size:.6rem;padding:.1rem .35rem;cursor:pointer"
                        data-change-area
                        data-cust-id="{{ $customer->id }}"
                        data-cust-name="{{ party_name($customer) }}"
                        data-cust-area-id="{{ $customer->area_id ?? '' }}"
                        title="{{ $customer->area ? ($customer->area->name ? $customer->area->code . ' — ' . $customer->area->name : $customer->area->code) . ' · Click to change area' : 'Click to assign area' }}">{{ $customer->area?->code ?? '+ Area' }}</button>
                @if($customer->has_missing_amount)
                    <span class="badge bg-warning text-dark flex-shrink-0" style="font-size:.58rem;padding:.1rem .32rem">Nill</span>
                @endif
                @if($colMeta)
                    <button type="button"
                            class="{{ $colMeta['soft_class'] }} border-0 flex-shrink-0"
                            style="font-size:.58rem;padding:.1rem .35rem;cursor:pointer;white-space:nowrap"
                            data-change-flag
                            data-cust-id="{{ $customer->id }}"
                            data-cust-name="{{ party_name($customer) }}"
                            data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                            title="Trust Flag: {{ $colMeta['label'] }} ({{ $colInfo['is_manual'] ? 'Manual' : 'Auto' }}){{ !empty($colInfo['profitable_trusted']) ? ' · Collected exceeds total cash out (Net Profit > 0)' : '' }} — click to change">{{ $colMeta['short'] }}@if(!empty($colInfo['profitable_trusted'])) · Extra Collected @endif</button>
                @endif
                @if($customer->is_hidden)
                    <span class="badge bg-secondary flex-shrink-0" style="font-size:.58rem;padding:.1rem .32rem"><i class="bi bi-eye-slash"></i> Hidden</span>
                    <form action="{{ route('customers.toggle-hidden', $customer) }}" method="POST" class="d-inline m-0 flex-shrink-0"
                          onclick="event.stopPropagation()"
                          onsubmit="return confirm('Make {{ addslashes(party_name($customer)) }} visible again?')">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-outline-success btn-sm py-0 px-1" title="Unhide" style="font-size:.6rem;line-height:1.2">
                            <i class="bi bi-eye"></i>
                        </button>
                    </form>
                @endif
                @if(isset($customer->distance_km))
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle flex-shrink-0" style="font-size:.6rem">{{ number_format($customer->distance_km, 1) }} km</span>
                @endif
                @if($customer->latitude && $customer->longitude)
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
                       target="_blank" rel="external noopener" data-no-pjax
                       onclick="event.stopPropagation()"
                       class="btn-pill btn-pill--blue py-0 px-2 flex-shrink-0"
                       style="height:22px;font-size:.64rem"
                       title="Navigate to {{ party_name($customer) }}">
                        <x-lucide name="navigation" size="11" />
                    </a>
                @endif
                <button type="button"
                        class="btn-pill btn-pill--amber py-0 px-2 flex-shrink-0"
                        style="height:22px;font-size:.64rem"
                        data-pin-customer
                        data-cust-id="{{ $customer->id }}"
                        data-cust-name="{{ party_name($customer) }}"
                        data-cust-lat="{{ $customer->latitude }}"
                        data-cust-lng="{{ $customer->longitude }}"
                        data-cust-landmark="{{ $customer->landmark }}"
                        title="{{ ($customer->latitude && $customer->longitude) ? 'Change Location' : 'Set Location' }}">
                    <x-lucide name="map-pin" size="11" />
                </button>
            </div>
            <div class="small text-muted d-flex align-items-center gap-1 flex-nowrap text-truncate" style="font-size:.69rem;line-height:1.25;margin-top:2px">
                <span>{{ $customer->last_txn_at ? \Carbon\Carbon::parse($customer->last_txn_at)->diffForHumans() : '—' }}</span>
                @if(($colInfo['days_unpaid'] ?? null) !== null && $colInfo['days_unpaid'] >= 30 && $bal > 0.009)
                    <span class="text-danger fw-semibold" style="font-size:.68rem">· {{ $colInfo['days_unpaid'] }}d unpaid</span>
                @endif
                @if(request()->filled('from') || request()->filled('to'))
                    @php
                        $effectiveAdded = ($customer->pdf_import_id && ! empty($customer->first_txn_date))
                            ? \Carbon\Carbon::parse($customer->first_txn_date)->format('d M Y')
                            : $customer->created_at?->format('d M Y');
                    @endphp
                    <span class="text-muted">· Added {{ $effectiveAdded }}</span>
                @endif
                @if($pct !== null)
                    <span class="ms-1 fw-semibold cust-pct-inline" style="color:{{ $pct>=70?'#16a34a':($pct>=40?'#d97706':'#dc2626') }}">{{ $pct }}%</span>
                @endif
                @if(($ratings[$customer->id]['rated'] ?? false))
                    <x-rating-stars :rating="$ratings[$customer->id]" :show-popover="false" :show-percent="false" bare />
                @endif
            </div>
        </div>
        {{-- Area / Route column (list-expanded only) --}}
        <div class="cust-col-extra min-w-0">
            <button type="button"
                    class="area-badge border-0 {{ $customer->area ? '' : 'opacity-75' }}"
                    style="font-size:.62rem;padding:.1rem .38rem;align-self:flex-start;cursor:pointer"
                    data-change-area
                    data-cust-id="{{ $customer->id }}"
                    data-cust-name="{{ party_name($customer) }}"
                    data-cust-area-id="{{ $customer->area_id ?? '' }}"
                    title="{{ $customer->area ? ($customer->area->name ? $customer->area->code . ' — ' . $customer->area->name : $customer->area->code) . ' · Click to change area' : 'Click to assign area' }}">{{ $customer->area?->code ?? '+ Area' }}</button>
            @if($customer->landmark)
                <div class="small text-muted text-truncate mt-1" style="font-size:.68rem" title="{{ $customer->landmark }}">{{ $customer->landmark }}</div>
            @endif
        </div>
        {{-- Contact & Last Mode column (list-expanded only) --}}
        <div class="cust-col-extra min-w-0">
            <div class="small text-dark tabular-nums text-truncate" style="font-size:.74rem">
                {{ ($customer->phone && $customer->phone !== '0000000000') ? $customer->phone : '—' }}
            </div>
            @if($customer->last_payment_method)
                <span class="badge-soft badge-soft--muted text-uppercase mt-1" style="font-size:.58rem;align-self:flex-start">
                    {{ strtoupper($customer->last_payment_method) }}
                </span>
            @endif
        </div>
        {{-- Signal column (list-expanded only) --}}
        <div class="cust-col-extra cust-col-signal text-center flex-shrink-0">
            @if($pct !== null)
                <div class="fw-semibold tabular-nums" style="font-size:.78rem;line-height:1.15;color:{{ $pct>=70?'#16a34a':($pct>=40?'#d97706':'#dc2626') }}">{{ $pct }}%</div>
            @else
                <div class="text-muted" style="font-size:.78rem;line-height:1.15">—</div>
            @endif
            <div style="font-size:.56rem;text-transform:uppercase;letter-spacing:.04em;color:#9ca3af">Signal</div>
        </div>
        {{-- Given column (list-expanded only) --}}
        <div class="cust-col-extra cust-col-given text-end flex-shrink-0">
            <div class="fw-semibold text-danger tabular-nums" style="font-size:.78rem;line-height:1.15">{{ money($customer->total_given ?? 0) }}</div>
            <div style="font-size:.56rem;text-transform:uppercase;letter-spacing:.04em;color:#9ca3af">Given</div>
        </div>
        {{-- Collected column (list-expanded only) --}}
        <div class="cust-col-extra cust-col-collected text-end flex-shrink-0">
            <div class="fw-semibold text-success tabular-nums" style="font-size:.78rem;line-height:1.15">{{ money($customer->total_collected ?? 0) }}</div>
            <div style="font-size:.56rem;text-transform:uppercase;letter-spacing:.04em;color:#9ca3af">Collected</div>
        </div>
        {{-- Balance (always visible) --}}
        <div class="text-end flex-shrink-0">
            <div class="fw-semibold tabular-nums {{ $bal > 0 ? 'text-success' : ($bal < 0 ? 'text-danger' : 'text-muted') }}" style="font-size:.78rem;line-height:1.15">
                {{ money(abs($bal)) }}
            </div>
            <div style="font-size:.58rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $bal>0?'#16a34a':($bal<0?'#dc2626':'#6b7280') }}">
                {{ $bal > 0 ? "You'll Get" : ($bal < 0 ? "You'll Give" : 'Settled') }}
            </div>
        </div>
    </div>

    {{-- Mobile: navigates to full show page --}}
    <div class="khata-customer-item d-flex d-lg-none flex-column align-items-stretch gap-2"
         data-id="{{ $customer->id }}"
         style="cursor:pointer"
         onclick="if (typeof openMobileCustomerShow === 'function') { openMobileCustomerShow({{ $customer->id }}, '{{ route('customers.show', $customer) }}'); } else { window.location.href='{{ route('customers.show', $customer) }}'; }">
        <div class="d-flex align-items-center w-100">
            <span class="avatar avatar-sm" style="flex-shrink:0;background:{{ $bal > 0 ? '#16a34a' : ($bal < 0 ? '#dc2626' : '#6b7280') }}">
                {{ strtoupper(substr(party_name($customer), 0, 1)) }}
            </span>
            <div class="flex-grow-1 min-w-0 px-2">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <span class="fw-semibold text-dark text-truncate" style="font-size:.9rem">{{ party_name($customer) }}</span>
                    <button type="button"
                            class="area-badge border-0 {{ $customer->area ? '' : 'opacity-75' }}"
                            style="font-size:.6rem;padding:.1rem .35rem;cursor:pointer"
                            data-change-area
                            data-cust-id="{{ $customer->id }}"
                            data-cust-name="{{ party_name($customer) }}"
                            data-cust-area-id="{{ $customer->area_id ?? '' }}"
                            title="{{ $customer->area ? ($customer->area->name ? $customer->area->code . ' — ' . $customer->area->name : $customer->area->code) . ' · Click to change area' : 'Click to assign area' }}">{{ $customer->area?->code ?? '+ Area' }}</button>
                    @if($customer->has_missing_amount)
                        <span class="badge bg-warning text-dark" style="font-size:.6rem;padding:.1rem .35rem">Nill</span>
                    @endif
                    @if($colMeta)
                        <button type="button"
                                class="{{ $colMeta['soft_class'] }} border-0"
                                style="font-size:.6rem;padding:.1rem .38rem;cursor:pointer"
                                data-change-flag
                                data-cust-id="{{ $customer->id }}"
                                data-cust-name="{{ party_name($customer) }}"
                                data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                                onclick="event.stopPropagation()"
                                title="{{ !empty($colInfo['profitable_trusted']) ? 'Collected exceeds total cash out (Net Profit > 0) · ' : '' }}Click to change Trust Flag">{{ $colMeta['short'] }}@if(!empty($colInfo['profitable_trusted'])) · Extra Collected @endif</button>
                    @endif
                    @if($customer->is_hidden)
                        <span class="badge bg-secondary" style="font-size:.6rem;padding:.1rem .35rem"><i class="bi bi-eye-slash"></i> Hidden</span>
                    @endif
                    @if(isset($customer->distance_km))
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size:.62rem">{{ number_format($customer->distance_km, 1) }} km away</span>
                    @endif
                </div>
                <div class="small text-muted" style="font-size:.74rem">
                    {{ $customer->last_txn_at ? \Carbon\Carbon::parse($customer->last_txn_at)->diffForHumans() : '—' }}
                    @if(request()->filled('from') || request()->filled('to'))
                        · Added {{ $effectiveAdded ?? $customer->created_at?->format('d M Y') }}
                    @endif
                </div>
                {{-- Signal / Given / Collected stats strip --}}
                <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                    @if(($ratings[$customer->id]['rated'] ?? false))
                        <span class="cust-stat-chip"><x-rating-stars :rating="$ratings[$customer->id]" :show-popover="false" :show-percent="true" bare /></span>
                    @endif
                    @if($pct !== null)
                        <span class="cust-stat-chip" style="color:{{ $pct>=70?'#16a34a':($pct>=40?'#d97706':'#dc2626') }}">{{ $pct }}% signal</span>
                    @endif
                    @if(($customer->total_given ?? 0) > 0)
                        <span class="cust-stat-chip" style="color:#dc2626">↑ {{ money($customer->total_given) }}</span>
                    @endif
                    @if(($customer->total_collected ?? 0) > 0)
                        <span class="cust-stat-chip" style="color:#16a34a">↓ {{ money($customer->total_collected) }}</span>
                    @endif
                </div>
            </div>
            <div class="text-end flex-shrink-0">
                <div class="fw-semibold {{ $bal > 0 ? 'text-success' : ($bal < 0 ? 'text-danger' : 'text-muted') }}" style="font-size:.85rem">
                    {{ money(abs($bal)) }}
                </div>
                <div style="font-size:.62rem;text-transform:uppercase;letter-spacing:.04em;color:{{ $bal>0?'#16a34a':($bal<0?'#dc2626':'#6b7280') }}">
                    {{ $bal > 0 ? "You'll Get" : ($bal < 0 ? "You'll Give" : 'Settled') }}
                </div>
            </div>
        </div>
        <x-customer-actions-bar :customer="$customer" compact />
    </div>
@empty
    <x-empty-state
        icon="users"
        title="No customers found"
        subtitle="Try clearing your search or filters, or add a new customer."
        :cta-url="request()->hasAny(['search','area_id','filter','missing','show_hidden','hidden_only']) ? route('customers.index') : route('customers.create')"
        :cta-label="request()->hasAny(['search','area_id','filter','missing','show_hidden','hidden_only']) ? 'Clear Filters' : '+ Add First Customer'" />
@endforelse
