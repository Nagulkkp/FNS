@forelse($grouped as $areaLabel => $loans)
    {{-- Area header row --}}
    <tr class="collection-area-row collection-area-toggle" data-area-toggle="area-{{ $loop->index }}">
        <td class="col-sticky area-sticky">
            <i class="bi bi-chevron-down area-chevron me-1"></i>
            <i class="bi bi-geo-alt me-1"></i>
            <span class="fw-semibold">{{ $areaLabel }}</span>
            <span class="text-muted small ms-1">· {{ $loans->count() }} loan(s)</span>
        </td>
        <td></td>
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
            $todayGiven = $todayDisbursals[$loan->id] ?? 0;
            $installment = $loan->suggestedCollectionAmount();
            $placeholderInst = $installment > 0
                ? (fmod($installment, 1.0) == 0.0 ? number_format($installment, 0, '.', '') : number_format($installment, 2, '.', ''))
                : '0.00';
            $nextDueDate = $nextDue[$loan->id] ?? null;
            $isDueToday  = $loan->status === 'active' && $nextDueDate && $nextDueDate <= today()->toDateString();
            $rowClass   = $todayCount > 1 ? 'has-multiple-entries' : ($todayCount === 1 ? 'has-today-entry' : '');
            if ($todayGiven > 0) { $rowClass .= ' has-new-loan'; }
        @endphp
        <tr id="loan-row-{{ $loan->id }}"
            data-loan="{{ $loan->id }}"
            data-area-group="area-{{ $loop->parent->index }}"
            data-today-count="{{ $todayCount }}"
            data-today-amount="{{ $todayAmt }}"
            data-today-given="{{ $todayGiven }}"
            class="{{ trim($rowClass) }}">
            <td class="col-sticky coll-cell-cust" data-label="Customer">
                <div class="d-flex align-items-center gap-1">
                    <a href="{{ route('customers.show', $loan->customer_id) }}" class="fw-semibold text-decoration-none text-dark">{{ party_name($loan->customer) }}</a>
                    @if($loan->customer?->latitude && $loan->customer?->longitude)
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $loan->customer->latitude }},{{ $loan->customer->longitude }}"
                           target="_blank" rel="external noopener" data-no-pjax
                           class="text-primary small ms-1" title="Navigate to {{ party_name($loan->customer) }}">
                            <i class="bi bi-cursor-fill"></i>
                        </a>
                    @endif
                </div>
                <div class="small text-muted">
                    <a href="{{ route('loans.show', $loan) }}" class="text-muted text-decoration-none">{{ $loan->ledger_no }}</a>
                    · {{ ucfirst($loan->collection_type ?? 'weekly') }}
                    @if($isDueToday && $todayCount === 0)
                        <span class="badge bg-warning text-dark ms-1" style="font-size:.6rem">Due</span>
                    @endif
                </div>
            </td>
            <td data-collect-cell class="coll-cell-collect" data-label="Collect Today">
                @if($loan->status === 'active')
                    <form class="collect-form d-flex gap-1" data-action="{{ route('collections.collect', $loan) }}">
                        @csrf
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control form-control-sm collect-input" placeholder="{{ $placeholderInst }}">
                        <button type="submit" class="btn btn-success btn-sm px-2" title="Save"><i class="bi bi-check-lg"></i></button>
                    </form>
                    @if($installment > 0)
                        <button type="button" class="btn btn-link p-0 text-decoration-none text-muted quick-inst-btn"
                                style="font-size:.68rem"
                                data-amount="{{ number_format($installment, 2, '.', '') }}"
                                title="Tap to fill installment">
                            <i class="bi bi-lightning-charge text-warning"></i> Inst: {{ money($installment) }}
                        </button>
                    @endif
                @else
                    <a href="{{ route('transactions.create', ['type' => 'payment', 'customer_id' => $loan->customer_id, 'ledger_id' => $loan->id, 'redirect_to' => route('collections.index')]) }}"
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
                    <x-rating-stars :rating="$rating" :show-percent="true" :show-popover="false" />
                @else
                    <a href="{{ route('transactions.create', ['type' => 'payment', 'customer_id' => $loan->customer_id, 'ledger_id' => $loan->id, 'redirect_to' => route('collections.index')]) }}"
                       class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:.7rem" title="Add extra entry on this loan">
                        <i class="bi bi-plus-lg"></i> Extra
                    </a>
                @endif
            </td>
            <td data-status class="coll-cell-status" data-label="Status"><span class="badge-soft badge-soft--{{ $statusColor }}">{{ $loan->status_label }}</span></td>
            <td class="text-end coll-cell-actions" data-label="Actions">
                <div class="dropdown">
                    <button class="btn btn-soft btn-sm" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="Loan actions">
                        <i class="bi bi-three-dots"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('loans.create', ['customer_id' => $loan->customer_id]) }}"><i class="bi bi-plus-circle me-2"></i>Add New Loan</a></li>
                        <li><a class="dropdown-item" href="{{ route('loans.edit', $loan) }}"><i class="bi bi-pencil me-2"></i>Edit Loan Details</a></li>
                        @if($loan->disbursalTxn)
                            <li><a class="dropdown-item" href="{{ route('transactions.edit', ['transaction' => $loan->disbursalTxn, 'redirect_to' => route('collections.index')]) }}"><i class="bi bi-receipt me-2"></i>Edit Disbursal Txn</a></li>
                        @endif
                        <li><a class="dropdown-item" href="{{ route('ledgers.show', $loan) }}"><i class="bi bi-journal-text me-2"></i>Ledger Statement</a></li>
                        <li><a class="dropdown-item" href="{{ route('loans.show', $loan) }}"><i class="bi bi-clock-history me-2"></i>Transaction History</a></li>
                        <li><a class="dropdown-item" href="{{ route('loans.show', $loan) }}#collections"><i class="bi bi-list-check me-2"></i>Collection History</a></li>
                        <li><hr class="dropdown-divider"></li>
                        @if($loan->status !== 'completed')
                            <li>
                                <form action="{{ route('loans.complete', $loan) }}" method="POST" data-no-pjax onsubmit="return confirm('Mark this loan as completed?')">
                                    @csrf
                                    <button class="dropdown-item text-success"><i class="bi bi-check2-circle me-2"></i>Mark Completed</button>
                                </form>
                            </li>
                        @endif
                        @if($loan->status !== 'inactive')
                            <li>
                                <form action="{{ route('loans.inactivate', $loan) }}" method="POST" data-no-pjax onsubmit="return confirm('Mark this loan inactive? It will be excluded from balances.')">
                                    @csrf
                                    <button class="dropdown-item text-warning"><i class="bi bi-pause-circle me-2"></i>Mark Inactive</button>
                                </form>
                            </li>
                        @else
                            <li>
                                <form action="{{ route('loans.reactivate', $loan) }}" method="POST" data-no-pjax>
                                    @csrf
                                    <button class="dropdown-item text-primary"><i class="bi bi-play-circle me-2"></i>Reactivate</button>
                                </form>
                            </li>
                        @endif
                    </ul>
                </div>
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
