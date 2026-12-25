@php
    $collTodayStr  = today()->toDateString();
    $collBaseUrl   = url('/collections');
    $custBaseUrl   = url('/customers');
    $loanBaseUrl   = url('/loans');
    $txnCreateBase = url('/transactions/create');
    $collIdxEnc    = urlencode(route('collections.index'));
    $collCsrf      = csrf_token();
@endphp
@forelse($grouped as $areaLabel => $loans)
    @php
        $areaToday = round((float) $loans->sum(fn ($l) => (float) ($todayCollections[$l->id]['amount'] ?? 0)), 2);
        $groupArea = $loans->first()?->customer?->area;
        $areaKey   = $groupArea ? 'area-' . $groupArea->id : 'no-area';
    @endphp
    {{-- Area header row --}}
    <tr class="collection-area-row collection-area-toggle" data-area-toggle="area-{{ $loop->index }}" data-area-key="{{ $areaKey }}">
        <td class="col-sticky area-sticky">
            <i class="bi bi-chevron-down area-chevron me-1"></i>
            <i class="bi bi-geo-alt me-1"></i>
            <span class="fw-semibold">{{ $areaLabel }}</span>
            <span class="text-muted small ms-1">· {{ $loans->count() }} loan(s)</span>
        </td>
        <td class="small fw-semibold text-brand area-today-collected tabular-nums">
            @if($areaToday > 0)
                <span class="text-muted fw-normal">Today:</span> {{ money($areaToday) }}
            @endif
        </td>
        <td class="text-end fw-semibold area-paid">{{ money($loans->sum('paid_amount')) }}</td>
        <td class="text-end fw-semibold area-loan">{{ money($loans->sum('total_amount')) }}</td>
        <td class="text-end fw-semibold area-remaining">{{ money($loans->sum('balance_amount')) }}</td>
        <td colspan="3"></td>
    </tr>
    @foreach($loans as $loan)
        @php
            $rating     = $ratings[$loan->customer_id] ?? null;
            $overdue    = $loan->isOverdue();
            $statusColor = $loan->status === 'completed' ? 'success'
                : ($overdue ? 'danger'
                : ($loan->status === 'inactive' ? 'muted' : 'blue'));
            $todayCount = $todayCollections[$loan->id]['count']  ?? 0;
            $todayAmt   = $todayCollections[$loan->id]['amount'] ?? 0;
            $isStartedToday = $loan->start_date && $loan->start_date->toDateString() === $collTodayStr;
            $todayGiven = $isStartedToday ? ($todayDisbursals[$loan->id] ?? 0) : 0;
            $installment = $loan->suggestedCollectionAmount();
            $placeholderInst = $installment > 0
                ? (fmod($installment, 1.0) == 0.0 ? number_format($installment, 0, '.', '') : number_format($installment, 2, '.', ''))
                : '0.00';
            $nextDueDate = $nextDue[$loan->id] ?? null;
            $isDueToday  = $loan->status === 'active' && $nextDueDate && $nextDueDate <= $collTodayStr;
            $colInfo = $collectability[$loan->customer_id] ?? null;
            $colMeta = $colInfo['meta'] ?? null;
            $custArea = $loan->customer?->area;
            $custAreaTitle = $custArea
                ? ($custArea->name ? $custArea->code . ' — ' . $custArea->name : $custArea->code) . ' · Click to change area'
                : 'Click to assign area';
            $rowClass   = $todayCount > 1 ? 'has-multiple-entries' : ($todayCount === 1 ? 'has-today-entry' : '');
            if ($todayGiven > 0) { $rowClass .= ' has-new-loan'; }
        @endphp
        <tr id="loan-row-{{ $loan->id }}"
            data-loan="{{ $loan->id }}"
            data-customer="{{ $loan->customer_id }}"
            data-area-group="area-{{ $loop->parent->index }}"
            data-area-key="{{ $areaKey }}"
            data-today-count="{{ $todayCount }}"
            data-today-amount="{{ $todayAmt }}"
            data-today-given="{{ $todayGiven }}"
            class="{{ trim($rowClass) }}">
            <td class="col-sticky coll-cell-cust" data-label="Customer">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <a href="{{ $custBaseUrl }}/{{ $loan->customer_id }}?from=collections"
                       data-cust-id="{{ $loan->customer_id }}"
                       data-loan-id="{{ $loan->id }}"
                       class="fw-semibold text-decoration-none text-dark">{{ party_name($loan->customer) }}</a>
                    @if($loan->customer?->latitude && $loan->customer?->longitude)
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $loan->customer->latitude }},{{ $loan->customer->longitude }}"
                           target="_blank" rel="external noopener" data-no-pjax
                           class="text-primary small ms-1" title="Navigate to {{ party_name($loan->customer) }}">
                            <i class="bi bi-cursor-fill"></i>
                        </a>
                    @endif
                </div>
                <div class="small text-muted d-flex align-items-center gap-1 flex-wrap mt-1">
                    <a href="{{ $loanBaseUrl }}/{{ $loan->id }}" class="text-muted text-decoration-none">{{ $loan->ledger_no }}</a>
                    <span>· {{ ucfirst($loan->collection_type ?? 'weekly') }}</span>
                    @if($isDueToday && $todayCount === 0)
                        <span class="badge bg-warning text-dark" style="font-size:.6rem">Due</span>
                    @endif
                    @if($loan->customer)
                        @can('manage-customers')
                            <button type="button"
                                    class="area-badge border-0 flex-shrink-0 coll-inline-area {{ $custArea ? '' : 'opacity-75' }}"
                                    style="font-size:.58rem;padding:.08rem .32rem;cursor:pointer;line-height:1.35"
                                    data-change-area
                                    data-cust-id="{{ $loan->customer_id }}"
                                    data-cust-name="{{ party_name($loan->customer) }}"
                                    data-cust-area-id="{{ $loan->customer->area_id ?? '' }}"
                                    title="{{ $custAreaTitle }}">{{ $custArea?->code ?? '+ Area' }}</button>
                            @if($colMeta)
                                <button type="button"
                                        class="{{ $colMeta['soft_class'] }} border-0 flex-shrink-0 coll-inline-flag"
                                        style="font-size:.58rem;padding:.08rem .32rem;cursor:pointer;white-space:nowrap;line-height:1.35"
                                        data-change-flag
                                        data-cust-id="{{ $loan->customer_id }}"
                                        data-cust-name="{{ party_name($loan->customer) }}"
                                        data-manual-flag="{{ $loan->customer->payment_flag ?? '' }}"
                                        title="Trust Flag: {{ $colMeta['label'] }} ({{ !empty($colInfo['is_manual']) ? 'Manual' : 'Auto' }}){{ !empty($colInfo['profitable_trusted']) ? ' · Collected exceeds total cash out (Net Profit > 0)' : '' }} — click to change">{{ $colMeta['short'] }}@if(!empty($colInfo['profitable_trusted'])) · Extra Collected @endif</button>
                            @endif
                        @endcan
                    @endif
                </div>
            </td>
            <td data-collect-cell class="coll-cell-collect" data-label="Collect Today">
                @if($loan->status === 'active')
                    <form class="collect-form" data-action="{{ $collBaseUrl }}/{{ $loan->id }}/collect">
                        <input type="hidden" name="_token" value="{{ $collCsrf }}">
                        <div class="d-flex gap-1 align-items-center">
                            <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm collect-input" placeholder="{{ $placeholderInst }}">
                            <button type="submit" class="btn btn-success btn-sm px-2" title="Save"><i class="bi bi-check-lg"></i></button>
                        </div>
                        <div class="collect-subrow d-flex align-items-center justify-content-between gap-2 mt-1">
                            @if($installment > 0)
                                <button type="button" class="btn btn-link p-0 text-decoration-none text-muted quick-inst-btn"
                                        style="font-size:.68rem"
                                        data-amount="{{ number_format($installment, 2, '.', '') }}"
                                        title="Tap to fill installment">
                                    <i class="bi bi-lightning-charge text-warning"></i> Inst: {{ money($installment) }}
                                </button>
                            @else
                                <span></span>
                            @endif
                            <input type="date" name="transaction_date"
                                   value="{{ $collTodayStr }}"
                                   max="{{ $collTodayStr }}"
                                   class="form-control form-control-sm collect-date-input"
                                   aria-label="Collection date"
                                   title="Collection entry date">
                        </div>
                    </form>
                @else
                    <a href="{{ $txnCreateBase }}?type=payment&customer_id={{ $loan->customer_id }}&ledger_id={{ $loan->id }}&redirect_to={{ $collIdxEnc }}"
                       class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:.7rem" title="Add extra entry on this loan">
                        <i class="bi bi-plus-lg"></i> Extra
                    </a>
                @endif
                @if($todayCount > 0)
                    <div class="today-badge {{ $todayCount > 1 ? 'today-badge--warn' : 'today-badge--ok' }}" data-today-badge>
                        @if($todayCount > 1)
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>{{ $todayCount }}× today</span>
                        @else
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Collected today</span>
                        @endif
                        <span class="today-badge-amt">{{ money($todayAmt) }}</span>
                    </div>
                @else
                    <div class="today-badge today-badge--none" data-today-badge></div>
                @endif
                @if($todayGiven > 0)
                    <div class="today-badge today-badge--new">
                        <i class="bi bi-cash-stack"></i>
                        <span>New loan today</span>
                        <span class="today-badge-amt">{{ money($todayGiven) }}</span>
                    </div>
                @endif
            </td>
            <td class="text-end text-credit coll-cell-stat" data-paid data-label="Paid">{{ money($loan->collected) }}</td>
            <td class="text-end coll-cell-stat" data-label="Loan Amt">{{ money($loan->loan_amount) }}</td>
            <td class="text-end loan-remaining coll-cell-stat {{ $loan->remaining <= 0.009 ? 'is-zero' : '' }}" data-remaining data-label="Remaining">{{ money($loan->remaining) }}</td>
            <td data-rating class="coll-cell-rating" data-label="Rating">
                @if($rating && ($rating['rated'] ?? false))
                    @php
                        $rStars = (float) ($rating['stars'] ?? 0);
                        $rClr   = match ($rating['color'] ?? 'muted') { 'success' => '#059669', 'info' => '#0284c7', 'warning' => '#d97706', 'danger' => '#dc2626', default => '#6b7280' };
                    @endphp
                    <span class="rating-inline d-inline-flex align-items-center gap-1" style="font-size:.78rem;color:{{ $rClr }}" title="{{ $rating['label'] ?? '' }} · {{ $rating['percent'] ?? 0 }}%">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $rStars >= $i ? 'bi-star-fill' : ($rStars >= $i - 0.5 ? 'bi-star-half' : 'bi-star') }}"></i>
                        @endfor
                        <span class="rating-pct fw-semibold ms-1 tabular-nums" style="font-size:.72rem">{{ $rating['percent'] ?? 0 }}%</span>
                    </span>
                @else
                    <a href="{{ $txnCreateBase }}?type=payment&customer_id={{ $loan->customer_id }}&ledger_id={{ $loan->id }}&redirect_to={{ $collIdxEnc }}"
                       class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:.7rem" title="Add extra entry on this loan">
                        <i class="bi bi-plus-lg"></i> Extra
                    </a>
                @endif
            </td>
            <td data-status class="coll-cell-status" data-label="Status"><span class="badge-soft badge-soft--{{ $statusColor }}">{{ $loan->status_label }}</span></td>
            <td class="text-end coll-cell-actions" data-label="Actions">
                <button type="button"
                        class="btn btn-soft btn-sm coll-action-trigger"
                        data-loan-id="{{ $loan->id }}"
                        data-cust-id="{{ $loan->customer_id }}"
                        data-status="{{ $loan->status }}"
                        data-disbursal-id="{{ $disbursalTxnIds[$loan->id] ?? '' }}"
                        aria-label="Loan actions">
                    <i class="bi bi-three-dots"></i>
                </button>
            </td>
        </tr>
    @endforeach
@empty
    <tr><td colspan="8" class="p-0 border-0">
        <x-empty-state
            icon="wallet"
            title="No loans match the current filters."
            subtitle="Try resetting filters or create a new loan for a customer."
            :cta-url="route('collections.index')"
            cta-label="Reset Filters" />
    </td></tr>
@endforelse
