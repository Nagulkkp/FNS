@extends('layouts.app')
@section('title', 'Customer Profile')

@section('content')
    @php
        $fromParam = request()->query('from');
        $rawReturn = request()->query('return_to');
        $returnUrl = (is_string($rawReturn) && str_starts_with($rawReturn, '/') && ! str_starts_with($rawReturn, '//'))
            ? $rawReturn
            : null;
        $fromCollections = $fromParam === 'collections'
            || ($returnUrl !== null && str_starts_with((string) parse_url($returnUrl, PHP_URL_PATH), '/collections'));
        $backUrl = $returnUrl ?: ($fromCollections ? route('collections.index') : route('customers.index'));
        $backLabel = $fromCollections ? 'Back to Daily Collection' : 'Back to Customers';
        $profileParams = array_filter([
            'customer'  => $customer->id,
            'from'      => $fromParam,
            'return_to' => $returnUrl,
        ], fn ($v) => $v !== null && $v !== '');
        $profileSelfUrl = route('customers.show', $profileParams);
    @endphp
    <x-page-header title="Customer Profile" :subtitle="$customer->customer_code" icon="bi-person-circle">
        @if($customer->latitude && $customer->longitude)
            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
               target="_blank" rel="external noopener" data-no-pjax
               class="btn btn-primary btn-sm">
                <i class="bi bi-cursor-fill me-1"></i> Navigate
            </a>
        @endif
        <a href="{{ route('customers.edit', $profileParams) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <a href="{{ $backUrl }}"
           id="custProfileBackBtn"
           data-smart-back
           data-fallback-url="{{ $fromCollections ? route('collections.index') : route('customers.index') }}"
           class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> {{ $backLabel }}
        </a>
    </x-page-header>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card cust-profile-sticky">
                <div class="card-body text-center">
                    <span class="avatar mx-auto mb-2" style="width:64px;height:64px;font-size:1.5rem;">{{ strtoupper(substr(party_name($customer),0,1)) }}</span>
                    <h5 class="fw-bold mb-0">{{ party_name($customer) }}</h5>
                    <p class="text-muted small mb-2">{{ $customer->customer_code }}</p>
                    <div class="d-flex justify-content-center gap-2 flex-wrap mb-1">
                        <button type="button"
                                class="badge-soft badge-soft--blue border-0"
                                style="cursor:pointer"
                                data-change-area
                                data-area-variant="profile"
                                data-cust-id="{{ $customer->id }}"
                                data-cust-name="{{ party_name($customer) }}"
                                data-cust-area-id="{{ $customer->area_id ?? '' }}"
                                title="{{ $customer->area ? ($customer->area->name ? $customer->area->code . ' — ' . $customer->area->name : $customer->area->code) . ' · Click to change area' : 'Click to assign area' }}"><i class="bi bi-map"></i> {{ $customer->area ? ($customer->area->code . ($customer->area->name ? ' — '.$customer->area->name : '')) : 'Set Area' }}</button>
                        @if($customer->has_missing_amount)
                            <span class="badge-soft badge-soft--warning"><i class="bi bi-exclamation-triangle-fill"></i> Nill / Missing Amount</span>
                        @endif
                        @if(!empty($collectabilityInfo['meta']))
                            <button type="button"
                                    class="{{ $collectabilityInfo['meta']['soft_class'] }} border-0"
                                    style="cursor:pointer"
                                    data-change-flag
                                    data-cust-id="{{ $customer->id }}"
                                    data-cust-name="{{ party_name($customer) }}"
                                    data-manual-flag="{{ $customer->payment_flag ?? '' }}"
                                    title="Trust Flag ({{ $collectabilityInfo['is_manual'] ? 'Manual' : 'Auto' }}){{ !empty($collectabilityInfo['profitable_trusted']) ? ' · Collected exceeds total cash out (Net Profit > 0)' : '' }} — click to update">
                                {{ $collectabilityInfo['meta']['label'] }}
                                @if(!empty($collectabilityInfo['profitable_trusted']))
                                    · Extra Collected
                                @endif
                                @if(($collectabilityInfo['days_unpaid'] ?? null) !== null)
                                    · {{ $collectabilityInfo['days_unpaid'] }}d unpaid
                                @endif
                            </button>
                        @endif
                    </div>
                    <span class="badge-soft {{ $customer->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">{{ ucfirst($customer->status) }}</span>
                    @if($customer->latitude && $customer->longitude)
                        <span class="badge-soft badge-soft--success"><i class="bi bi-geo-alt-fill"></i> GPS Pin Saved</span>
                    @else
                        <span class="badge-soft badge-soft--muted"><i class="bi bi-geo-alt"></i> No GPS Pin</span>
                    @endif
                    @if($customer->is_hidden)
                        <span class="badge-soft badge-soft--muted"><i class="bi bi-eye-slash"></i> Hidden</span>
                    @endif

                    <hr>
                    <div class="text-start small">
                        <p class="mb-1"><i class="bi bi-telephone"></i> {{ $customer->phone ?: '—' }}</p>
                        <p class="mb-1"><i class="bi bi-envelope"></i> {{ $customer->email ?? '—' }}</p>
                        @if($customer->referred_by)
                            <p class="mb-1"><i class="bi bi-person-check text-success"></i> Ref: <strong>{{ $customer->referred_by }}</strong></p>
                        @endif
                        <p class="mb-1"><i class="bi bi-geo-alt"></i> {{ $customer->address ?? '—' }}</p>
                        @if($customer->landmark)
                            <p class="mb-1"><i class="bi bi-signpost-split text-primary"></i> Landmark: <strong>{{ $customer->landmark }}</strong></p>
                        @endif
                        @if($customer->latitude && $customer->longitude)
                            <p class="mb-0 mt-2 d-flex align-items-center gap-2 flex-wrap">
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $customer->latitude }},{{ $customer->longitude }}"
                                   target="_blank" rel="external noopener" data-no-pjax
                                   class="btn-pill btn-pill--blue">
                                    <x-lucide name="navigation" size="14" /> Navigate
                                </a>
                                <button type="button"
                                        class="btn-pill btn-pill--amber"
                                        data-pin-customer
                                        data-cust-id="{{ $customer->id }}"
                                        data-cust-name="{{ party_name($customer) }}"
                                        data-cust-lat="{{ $customer->latitude }}"
                                        data-cust-lng="{{ $customer->longitude }}"
                                        data-cust-landmark="{{ $customer->landmark }}">
                                    <x-lucide name="map-pin" size="14" /> Change Location
                                </button>
                                <span class="text-muted" style="font-size:.72rem">
                                    {{ number_format((float) $customer->latitude, 5) }}, {{ number_format((float) $customer->longitude, 5) }}
                                </span>
                            </p>
                        @else
                            <p class="mb-0 mt-2">
                                <button type="button"
                                        class="btn-pill btn-pill--brand"
                                        data-pin-customer
                                        data-cust-id="{{ $customer->id }}"
                                        data-cust-name="{{ party_name($customer) }}"
                                        data-cust-lat=""
                                        data-cust-lng=""
                                        data-cust-landmark="{{ $customer->landmark }}">
                                    <x-lucide name="map-pin" size="14" /> Add Permanent Location
                                </button>
                            </p>
                        @endif
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Opening Balance</span>
                        <span class="fw-semibold tabular-nums">{{ money($customer->opening_balance) }}</span>
                    </div>
                    @php
                        $balClass = $currentBalance > 0.009 ? 'net-bal-pill--get' : ($currentBalance < -0.009 ? 'net-bal-pill--give' : 'net-bal-pill--settled');
                        $balLabel = $currentBalance > 0.009 ? 'You will get' : ($currentBalance < -0.009 ? 'You will give' : 'Account Settled');
                    @endphp
                    <div class="net-bal-pill {{ $balClass }}">
                        <div class="text-start">
                            <div class="small fw-semibold" style="line-height:1.15">{{ $balLabel }}</div>
                            <div class="opacity-75" style="font-size:.68rem">Net Current Balance</div>
                        </div>
                        <span class="fs-5 fw-bold tabular-nums">{{ money(abs($currentBalance)) }}</span>
                    </div>

                    <hr>
                    {{-- Customer rating & recommended credit limit --}}
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Rating</span>
                        <x-rating-stars :rating="$rating" size="md" />
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Recommended Limit</span>
                        <span class="fw-bold text-brand">{{ money($rating['recommended_limit']) }}</span>
                    </div>
                    <div class="text-muted mt-1" style="font-size:.72rem;">
                        <i class="bi bi-info-circle"></i> Tap the rating for the full breakdown.
                    </div>

                    <hr>
                    @php
                        $latestPayment = $transactions->firstWhere('transaction_type', 'payment');
                    @endphp
                    <div class="mb-3 d-flex justify-content-center">
                        <x-customer-actions-bar
                            :customer="$customer"
                            :paid-amount="$latestPayment ? (float) $latestPayment->amount : null"
                            :paid-at="$latestPayment?->collected_at ?? $latestPayment?->created_at"
                            :remaining-balance="$currentBalance" />
                    </div>
                    @php
                        $rawCustPhone = $customer->phone ? preg_replace('/\D+/', '', $customer->phone) : '';
                        $hasCustPhone = $rawCustPhone && $rawCustPhone !== '0000000000' && strlen($rawCustPhone) >= 7;
                        $waCustPhone  = strlen($rawCustPhone) === 10 ? '91' . $rawCustPhone : $rawCustPhone;
                        $companyTitle = app_setting('company_name', 'FNS');
                        $balStatusStr = $currentBalance > 0.009 ? ('Pending: ' . money($currentBalance)) : ($currentBalance < -0.009 ? ('Advance: ' . money(abs($currentBalance))) : 'Settled (0.00)');
                        $recentLines  = $transactions->take(5)->map(function ($t) {
                            $sign = $t->transaction_type === 'credit' ? 'Given (+)' : ($t->transaction_type === 'payment' ? 'Paid (-)' : 'Adj (-)');
                            return '• ' . $t->transaction_date->format('d M') . ' — ' . $sign . ' ' . money($t->amount);
                        })->implode("\n");
                        $stmtMessage  = "Account Statement — {$companyTitle}\nCustomer: " . party_name($customer) . "\n{$balStatusStr}" . ($recentLines ? "\n\nRecent Entries:\n{$recentLines}" : '') . "\n\nThank you!";
                        $waCustText   = rawurlencode($stmtMessage);
                        $waStmtHref   = $hasCustPhone ? "https://wa.me/{$waCustPhone}?text={$waCustText}" : "https://wa.me/?text={$waCustText}";
                        $singleActiveLoan = $loans->where('status', 'active')->count() === 1 ? $loans->where('status', 'active')->first() : null;
                    @endphp
                    <a href="{{ $waStmtHref }}"
                       target="_blank" rel="external noopener" data-no-pjax
                       class="btn btn-success btn-sm w-100 d-flex align-items-center justify-content-center gap-2 mb-3 fw-semibold"
                       style="min-height:40px;border-radius:10px">
                        <i class="bi bi-whatsapp"></i> Share Statement / Receipt on WhatsApp
                    </a>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="{{ route('transactions.create', ['type' => 'credit', 'customer_id' => $customer->id, 'redirect_to' => $profileSelfUrl]) }}"
                           class="btn btn-outline-danger btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Add Credit (You Gave)">
                            <i class="bi bi-arrow-up-circle"></i>
                        </a>
                        <a href="{{ route('transactions.create', ['type' => 'payment', 'customer_id' => $customer->id, 'ledger_id' => $singleActiveLoan?->id, 'redirect_to' => $profileSelfUrl]) }}"
                           class="btn btn-outline-success btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Record Payment (You Got)">
                            <i class="bi bi-arrow-down-circle"></i>
                        </a>
                        <a href="{{ route('loans.create', ['customer_id' => $customer->id]) }}"
                           class="btn btn-outline-primary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="New Loan">
                            <i class="bi bi-cash-stack"></i>
                        </a>
                        <a href="{{ route('reminders.create', ['customer_id' => $customer->id]) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Send Reminder">
                            <i class="bi bi-bell"></i>
                        </a>
                        @if($hasCustPhone && $currentBalance > 0.009)
                            <a href="https://wa.me/{{ $waCustPhone }}?text={{ $waCustText }}"
                               target="_blank" rel="external" data-no-pjax
                               class="btn btn-outline-success btn-sm p-0 d-flex align-items-center justify-content-center"
                               style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                               data-bs-toggle="tooltip" title="WhatsApp Balance Reminder">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        @endif
                        <a href="{{ route('customers.edit', $customer) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Edit Profile">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="{{ route('customers.inactive-transactions', $customer) }}"
                           class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center position-relative"
                           style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                           data-bs-toggle="tooltip" title="Inactive Transactions{{ $inactiveCount > 0 ? ' ('.$inactiveCount.')' : '' }}">
                            <i class="bi bi-archive"></i>
                            @if($inactiveCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-warning text-dark" style="font-size:.5rem;padding:.15em .3em">{{ $inactiveCount }}</span>
                            @endif
                        </a>
                        <form action="{{ route('customers.toggle-status', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('PATCH')
                            <button type="button"
                                    class="btn {{ $customer->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }} btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="{{ $customer->status === 'active' ? 'Mark Inactive' : 'Activate Customer' }}"
                                    data-confirm="{{ $customer->status === 'active' ? 'Mark this customer inactive? They will be hidden from the default list.' : 'Reactivate this customer?' }}"
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi {{ $customer->status === 'active' ? 'bi-pause-circle' : 'bi-check-circle' }}"></i>
                            </button>
                        </form>
                        <form action="{{ route('customers.toggle-hidden', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('PATCH')
                            <button type="button"
                                    class="btn {{ $customer->is_hidden ? 'btn-outline-success' : 'btn-outline-secondary' }} btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="{{ $customer->is_hidden ? 'Unhide Customer' : 'Hide Customer' }}"
                                    data-confirm="{{ $customer->is_hidden ? 'Make this customer visible in the default list again?' : 'Hide this customer from the default list? They stay accessible via the Hidden filter.' }}"
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi {{ $customer->is_hidden ? 'bi-eye' : 'bi-eye-slash' }}"></i>
                            </button>
                        </form>
                        <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="d-inline m-0">
                            @csrf @method('DELETE')
                            <button type="button"
                                    class="btn btn-outline-danger btn-sm p-0 d-flex align-items-center justify-content-center"
                                    style="width:2.25rem;height:2.25rem;border-radius:.5rem"
                                    data-bs-toggle="tooltip"
                                    title="Delete Customer"
                                    data-confirm="Delete {{ addslashes(party_name($customer)) }}? This permanently removes the customer and all their data. Cannot be undone."
                                    onclick="if(confirm(this.dataset.confirm))this.closest('form').requestSubmit()">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            {{-- Loan accounts with repayment performance --}}
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
                        <h6 class="fw-bold mb-0"><i class="bi bi-cash-stack me-1"></i> Loans</h6>
                        <a href="{{ route('loans.create', ['customer_id' => $customer->id]) }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i> New Loan
                        </a>
                    </div>
                    @if($loans->isNotEmpty())
                    <div class="summary-grid summary-grid--sm mb-3">
                        <x-summary-tile
                            :value="money($loanSummary['total_lent'])"
                            label="Total Lent"
                            tone="blue"
                            icon="bi-cash-stack"
                            hint="Principal (or 80%)" />
                        <x-summary-tile
                            :value="money($loanSummary['total_collected'])"
                            label="Collected"
                            tone="success"
                            icon="bi-cash-coin"
                            hint="Payments received" />
                        <x-summary-tile
                            :value="money($loanSummary['total_outstanding'])"
                            label="Outstanding"
                            :tone="$loanSummary['total_outstanding'] > 0.009 ? 'danger' : 'muted'"
                            icon="bi-wallet2"
                            hint="Still to collect" />
                        <x-summary-tile
                            :value="money(abs($loanSummary['profit']))"
                            label="{{ $loanSummary['profit'] >= 0 ? 'Net Profit' : 'Net Loss' }}"
                            :tone="$loanSummary['profit'] >= 0 ? 'success' : 'danger'"
                            icon="{{ $loanSummary['profit'] >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' }}"
                            hint="Collected − principal − disc/ref" />
                        @if(($loanSummary['total_discount'] ?? 0) > 0)
                            <x-summary-tile
                                :value="money($loanSummary['total_discount'])"
                                label="Discount Received"
                                tone="warning"
                                icon="bi-percent"
                                hint="Separate from loan" />
                        @endif
                        @if(($loanSummary['total_referral_paid'] ?? 0) > 0)
                            @php
                                $referrerNames = $loans->where('status', '!=', 'inactive')
                                    ->where('referral_bonus', '>', 0)
                                    ->map(fn ($l) => $l->referrerCustomer ? party_name($l->referrerCustomer) : null)
                                    ->filter()
                                    ->unique()
                                    ->values();
                                $refHint = $referrerNames->isNotEmpty()
                                    ? 'Paid to: ' . $referrerNames->implode(', ')
                                    : 'Paid to referrer(s) on these loans';
                            @endphp
                            <x-summary-tile
                                :value="money($loanSummary['total_referral_paid'])"
                                label="Paid to Referrer"
                                tone="blue"
                                icon="bi-people-fill"
                                :hint="$refHint" />
                        @endif
                    </div>
                    @endif

                    @if(($referralsGiven ?? collect())->isNotEmpty())
                        <div class="p-3 mb-3 rounded-3 border" style="background:#eff6ff;border-color:#bfdbfe !important">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="fw-bold small text-dark">
                                    <i class="bi bi-people-fill text-primary me-1"></i>
                                    Referral Bonuses Earned ({{ $referralsGiven->count() }})
                                </span>
                                <span class="badge-soft badge-soft--blue fw-bold">
                                    Total Earned: {{ money($loanSummary['referral_earned_total'] ?? $referralsGiven->sum('referral_bonus')) }}
                                    <span class="fw-normal ms-1">· Non-returnable</span>
                                </span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0 bg-white rounded">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Customer Referred</th>
                                            <th>Loan #</th>
                                            <th class="text-end">Loan Amt</th>
                                            <th class="text-end text-primary">Bonus Paid</th>
                                            <th>Note</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($referralsGiven as $rg)
                                            <tr>
                                                <td class="small tabular-nums">{{ optional($rg->start_date)->format('d M Y') }}</td>
                                                <td class="small">
                                                    @if($rg->customer)
                                                        <a href="{{ route('customers.show', $rg->customer) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($rg->customer) }}</a>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="small"><a href="{{ route('loans.show', $rg) }}" class="text-decoration-none">{{ $rg->ledger_no }}</a></td>
                                                <td class="text-end small tabular-nums">{{ money($rg->total_amount) }}</td>
                                                <td class="text-end small fw-bold text-primary tabular-nums">{{ money($rg->referral_bonus) }}</td>
                                                <td class="small text-muted">{{ $rg->incentive_note ?: '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                    {{-- Mobile Loan Cards (< 768px) --}}
                    <div class="d-md-none">
                        @forelse($loans as $loan)
                            @php
                                $loanColor = $loan->status === 'completed' ? 'success' : ($loan->isOverdue() ? 'danger' : ($loan->status === 'inactive' ? 'muted' : 'blue'));
                                $pl = $plMap->get($loan->ledger_no);
                            @endphp
                            <div class="p-2 px-3 border-bottom {{ (string) $defaultLoanId === (string) $loan->id ? 'bg-primary-subtle' : 'bg-white' }}" data-summary-loan-id="{{ $loan->id }}">
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-1">
                                    <div class="min-w-0">
                                        <button type="button"
                                                class="btn btn-link btn-sm p-0 fw-bold text-decoration-none loan-id-select-btn"
                                                data-loan-id="{{ $loan->id }}">{{ $loan->ledger_no }}</button>
                                        <div class="text-muted tabular-nums" style="font-size:.7rem">
                                            {{ optional($loan->start_date)->format('d M Y') ?? '—' }} → {{ optional($loan->due_date)->format('d M Y') ?? '—' }}
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <span class="badge-soft badge-soft--{{ $loanColor }}" style="font-size:.66rem">{{ $loan->status_label }}</span>
                                        @if($pl)
                                            <div style="font-size:.64rem;white-space:nowrap" class="mt-1">
                                                @if($pl['on_time'])
                                                    <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> On-time</span>
                                                    @if($pl['days'] !== null)<span class="text-muted"> · {{ $pl['days'] }}d</span>@endif
                                                @else
                                                    <span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle-fill"></i> Delayed</span>
                                                    @if(($pl['late_days'] ?? 0) > 0)
                                                        <span class="text-danger"> · +{{ $pl['late_days'] }}d late</span>
                                                    @elseif($pl['days'] !== null)
                                                        <span class="text-muted"> · {{ $pl['days'] }}d</span>
                                                    @endif
                                                @endif
                                            </div>
                                            @if(!empty($pl['last_payment']))
                                                <div class="text-muted tabular-nums" style="font-size:.6rem;white-space:nowrap">
                                                    Paid {{ $pl['last_payment'] }}@if(!$pl['on_time'] && $pl['days'] !== null) · {{ $pl['days'] }}d total @endif
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                <div class="row g-1 text-center mt-1 mb-1">
                                    <div class="col-4">
                                        <div class="bg-light rounded px-1 py-1">
                                            <div class="text-muted" style="font-size:.58rem;text-transform:uppercase">Loan</div>
                                            <div class="fw-semibold tabular-nums" style="font-size:.76rem">{{ money($loan->loan_amount) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bg-light rounded px-1 py-1">
                                            <div class="text-muted" style="font-size:.58rem;text-transform:uppercase">Collected</div>
                                            <div class="fw-semibold text-credit tabular-nums" style="font-size:.76rem">{{ money($loan->collected) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="bg-light rounded px-1 py-1">
                                            <div class="text-muted" style="font-size:.58rem;text-transform:uppercase">Remaining</div>
                                            <div class="fw-semibold tabular-nums loan-remaining {{ $loan->remaining <= 0.009 ? 'is-zero' : '' }}" style="font-size:.76rem">{{ money($loan->remaining) }}</div>
                                        </div>
                                    </div>
                                </div>
                                @if((float) ($loan->principal_amount ?? 0) > 0 || (float) ($loan->discount_amount ?? 0) > 0 || (float) ($loan->referral_bonus ?? 0) > 0)
                                    <div class="d-flex flex-wrap gap-1 mb-1" style="font-size:.6rem">
                                        @if((float) ($loan->principal_amount ?? 0) > 0)
                                            <span class="badge-soft badge-soft--muted">Prin {{ money($loan->principal_amount) }}</span>
                                        @endif
                                        @if((float) ($loan->discount_amount ?? 0) > 0)
                                            <span class="badge-soft badge-soft--warning">Disc {{ money($loan->discount_amount) }}</span>
                                        @endif
                                        @if((float) ($loan->referral_bonus ?? 0) > 0)
                                            <span class="badge-soft badge-soft--blue">Ref {{ money($loan->referral_bonus) }}</span>
                                        @endif
                                    </div>
                                @endif
                                <div class="d-flex justify-content-end gap-1 pt-1">
                                    <a href="{{ route('loans.show', $loan) }}" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:.72rem;min-height:30px">
                                        <i class="bi bi-eye me-1"></i>View
                                    </a>
                                    <a href="{{ route('loans.edit', $loan) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:.72rem;min-height:30px">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-3 small">No loans yet.</div>
                        @endforelse
                    </div>

                    {{-- Desktop Loans Table (>= 768px) --}}
                    <div class="d-none d-md-block table-responsive table-sticky">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Loan #</th>
                                    <th>Start</th>
                                    <th class="text-end">Loan Amount</th>
                                    <th class="text-end">Collected</th>
                                    <th class="text-end">Remaining</th>
                                    <th>Due</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loans as $loan)
                                    @php
                                        $loanColor = $loan->status === 'completed' ? 'success' : ($loan->isOverdue() ? 'danger' : ($loan->status === 'inactive' ? 'muted' : 'blue'));
                                        $pl = $plMap->get($loan->ledger_no);
                                    @endphp
                                    <tr class="loan-summary-row {{ (string) $defaultLoanId === (string) $loan->id ? 'table-primary-subtle' : '' }}" data-summary-loan-id="{{ $loan->id }}">
                                        <td class="small">
                                            <button type="button"
                                                    class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none loan-id-select-btn"
                                                    data-loan-id="{{ $loan->id }}"
                                                    title="Click to show transactions for {{ $loan->ledger_no }} below">{{ $loan->ledger_no }}</button>
                                            @if((float) ($loan->principal_amount ?? 0) > 0 || (float) ($loan->discount_amount ?? 0) > 0 || (float) ($loan->referral_bonus ?? 0) > 0)
                                                <div class="d-flex flex-wrap gap-1 mt-1" style="font-size:.62rem">
                                                    @if((float) ($loan->principal_amount ?? 0) > 0)
                                                        <span class="badge-soft badge-soft--muted" title="Actual cash lent">Prin {{ money($loan->principal_amount) }}</span>
                                                    @endif
                                                    @if((float) ($loan->discount_amount ?? 0) > 0)
                                                        <span class="badge-soft badge-soft--warning" title="Discount (not in loan)">Disc {{ money($loan->discount_amount) }}</span>
                                                    @endif
                                                    @if((float) ($loan->referral_bonus ?? 0) > 0)
                                                        <span class="badge-soft badge-soft--blue" title="Bonus paid to referrer (not added to borrower loan)">
                                                            Ref {{ money($loan->referral_bonus) }}
                                                            @if($loan->referrerCustomer)
                                                                → <a href="{{ route('customers.show', $loan->referrerCustomer) }}" class="text-decoration-none">{{ party_name($loan->referrerCustomer) }}</a>
                                                            @endif
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="small">{{ optional($loan->start_date)->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end">{{ money($loan->loan_amount) }}</td>
                                        <td class="text-end text-credit">{{ money($loan->collected) }}</td>
                                        <td class="text-end loan-remaining {{ $loan->remaining <= 0.009 ? 'is-zero' : '' }}">{{ money($loan->remaining) }}</td>
                                        <td class="small">{{ optional($loan->due_date)->format('d M Y') ?? '—' }}</td>
                                        <td>
                                            <span class="badge-soft badge-soft--{{ $loanColor }}">{{ $loan->status_label }}</span>
                                            @if($pl)
                                                <div class="mt-1" style="font-size:.68rem;line-height:1.3;white-space:nowrap">
                                                    @if($pl['on_time'])
                                                        <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> On-time</span>
                                                        @if($pl['days'] !== null)
                                                            <span class="text-muted" title="Start → last payment: {{ $pl['last_payment'] }}"> · {{ $pl['days'] }}d</span>
                                                        @endif
                                                    @else
                                                        <span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle-fill"></i> Delayed</span>
                                                        @if(($pl['late_days'] ?? 0) > 0)
                                                            <span class="text-danger" title="Due {{ $pl['due'] }} → Last paid {{ $pl['last_payment'] }} ({{ $pl['days'] }}d total)"> · +{{ $pl['late_days'] }}d late</span>
                                                        @elseif($pl['days'] !== null)
                                                            <span class="text-muted" title="Last payment: {{ $pl['last_payment'] }}"> · {{ $pl['days'] }}d</span>
                                                        @endif
                                                    @endif
                                                </div>
                                                @if(!empty($pl['last_payment']))
                                                    <div class="text-muted tabular-nums" style="font-size:.63rem;white-space:nowrap">
                                                        Paid {{ $pl['last_payment'] }}@if(!$pl['on_time'] && $pl['days'] !== null) · {{ $pl['days'] }}d total @endif
                                                    </div>
                                                @endif
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 justify-content-end">
                                                <a href="{{ route('loans.show', $loan) }}"
                                                   class="btn btn-outline-primary btn-sm p-0 d-flex align-items-center justify-content-center"
                                                   style="width:1.9rem;height:1.9rem;border-radius:.4rem"
                                                   data-bs-toggle="tooltip" title="Loan Details & Collect">
                                                    <i class="bi bi-eye" style="font-size:.75rem"></i>
                                                </a>
                                                <a href="{{ route('loans.edit', $loan) }}"
                                                   class="btn btn-outline-secondary btn-sm p-0 d-flex align-items-center justify-content-center"
                                                   style="width:1.9rem;height:1.9rem;border-radius:.4rem"
                                                   data-bs-toggle="tooltip" title="Edit Loan">
                                                    <i class="bi bi-pencil" style="font-size:.75rem"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-3">No loans yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($rating['rated'] && $rating['avg_repayment_days'] !== null)
                        <div class="text-muted mt-2 mb-0" style="font-size:.72rem">
                            <i class="bi bi-bar-chart-line me-1"></i>
                            Avg repayment: <strong class="{{ $rating['avg_repayment_days'] > $refDays ? 'text-danger' : 'text-success' }}">{{ $rating['avg_repayment_days'] }}d</strong>
                            &nbsp;·&nbsp; On-time: <strong>{{ $rating['on_time_pct'] }}%</strong>
                            &nbsp;·&nbsp; <span title="Total days = loan start → last payment; Late days = due date → last payment"><i class="bi bi-info-circle"></i> total = start → last paid · late = due → last paid</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    {{-- ── Ledger history header + loan filter tabs ── --}}
                    @php
                        $newEntryBaseUrl = route('transactions.create', [
                            'type'        => 'payment',
                            'customer_id' => $customer->id,
                            'redirect_to' => $profileSelfUrl,
                        ]);
                        $defaultNewEntryUrl = $defaultLoanId !== 'all'
                            ? route('transactions.create', [
                                'type'        => 'payment',
                                'customer_id' => $customer->id,
                                'ledger_id'   => $defaultLoanId,
                                'redirect_to' => $profileSelfUrl,
                            ])
                            : $newEntryBaseUrl;
                    @endphp
                    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                        <h6 class="fw-bold mb-0 me-1">Ledger History</h6>
                        @if($loans->isNotEmpty())
                            <div class="d-flex gap-1 flex-wrap" id="loan-filter-tabs">
                                @foreach($loans as $loan)
                                    @php $isDefaultTab = (string) $defaultLoanId === (string) $loan->id; @endphp
                                    <button
                                        type="button"
                                        class="btn btn-sm loan-tab {{ $isDefaultTab ? 'btn-primary' : 'btn-outline-secondary' }}"
                                        data-loan-id="{{ $loan->id }}"
                                        title="{{ optional($loan->start_date)->format('d M Y') }}{{ $loan->due_date ? ' – '.optional($loan->due_date)->format('d M Y') : '' }}"
                                        style="font-size:.72rem;padding:.2rem .6rem;line-height:1.4"
                                    >{{ $loan->ledger_no }}</button>
                                @endforeach
                                <button
                                    type="button"
                                    class="btn btn-sm loan-tab {{ $defaultLoanId === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}"
                                    data-loan-id="all"
                                    style="font-size:.72rem;padding:.2rem .6rem;line-height:1.4"
                                >All History</button>
                            </div>
                        @endif
                        <a href="{{ $defaultNewEntryUrl }}"
                           id="customerNewEntryBtn"
                           data-base-url="{{ $newEntryBaseUrl }}"
                           class="btn btn-brand btn-sm ms-auto">
                            <i class="bi bi-plus-lg me-1"></i> New Entry
                        </a>
                    </div>

                        {{-- Mobile App Passbook Timeline (< 768px, unconditional) --}}
                        <div class="d-md-none">
                            <div class="passbook-timeline" id="card-list-mobile">
                                @forelse($transactions as $txn)
                                    @php
                                        $entryMod = $txn->transaction_type === 'payment' ? 'passbook-entry--in' : ($txn->transaction_type === 'credit' ? 'passbook-entry--out' : 'passbook-entry--adj');
                                        $typeLabel = $txn->transaction_type === 'payment' ? 'Collected (IN)' : ($txn->transaction_type === 'credit' ? 'Given (OUT)' : 'Adjustment');
                                        $typePillCls = $txn->transaction_type === 'payment' ? 'badge-soft--success' : ($txn->transaction_type === 'credit' ? 'badge-soft--danger' : 'badge-soft--warning');
                                        $amtCls = $txn->transaction_type === 'payment' ? 'text-credit' : ($txn->transaction_type === 'credit' ? 'text-debit' : 'text-warning');
                                        $allBal = $runningBalMap[$txn->id] ?? 0;
                                        $ledgerBal = $ledgerRunningBalMap[$txn->id] ?? $allBal;
                                        $entryBal = $defaultLoanId === 'all' ? $allBal : $ledgerBal;
                                        $hideOnInit = $defaultLoanId !== 'all' && (string) $txn->ledger_id !== (string) $defaultLoanId;
                                    @endphp
                                    <div class="passbook-entry {{ $entryMod }} txn-row" data-loan-id="{{ $txn->ledger_id }}" @if($hideOnInit) style="display:none" @endif>
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <span class="badge-soft {{ $typePillCls }}" style="font-size:.62rem;padding:.14rem .42rem">{{ $typeLabel }}</span>
                                                    <span class="badge-soft badge-soft--muted text-uppercase" style="font-size:.6rem;padding:.12rem .36rem">{{ $txn->payment_method }}</span>
                                                    <span class="text-muted tabular-nums" style="font-size:.7rem">{{ $txn->transaction_no }}</span>
                                                </div>
                                                <div class="text-muted tabular-nums mt-1" style="font-size:.73rem;line-height:1.3">
                                                    {{ $txn->transaction_date->format('d M Y') }} · {{ ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))->format('h:i A') }}
                                                </div>
                                                @if($txn->note)
                                                    <div class="small text-dark text-truncate mt-1" style="font-size:.72rem" title="{{ $txn->note }}">{{ $txn->note }}</div>
                                                @endif
                                            </div>
                                            <div class="text-end flex-shrink-0">
                                                <div class="fw-bold tabular-nums {{ $amtCls }}" style="font-size:.96rem;line-height:1.25">
                                                    {{ $txn->transaction_type === 'payment' ? '+' : '-' }}{{ money($txn->amount) }}
                                                </div>
                                                <div class="text-muted tabular-nums running-bal-cell"
                                                     style="font-size:.68rem;line-height:1.3"
                                                     data-bal-prefix="Bal: "
                                                     data-bal-all="{{ money($allBal) }}"
                                                     data-bal-ledger="{{ money($ledgerBal) }}"
                                                     data-bal-all-num="{{ $allBal }}"
                                                     data-bal-ledger-num="{{ $ledgerBal }}">
                                                    Bal: {{ money($entryBal) }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mob-card-footer">
                                            <div class="mob-card-meta">
                                                @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                                    <x-punctuality-badge :punctuality="$txn->punctuality" />
                                                @endif
                                                <x-location-cell :txn="$txn" :customer="$customer" mode="collection" compact />
                                            </div>
                                            <div class="mob-card-actions">
                                                <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $profileSelfUrl]) }}"
                                                   class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--blue" title="Edit">
                                                    <x-lucide name="pencil" size="13" />
                                                </a>
                                                <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="redirect_to" value="{{ $profileSelfUrl }}">
                                                    <button class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--amber" title="Mark inactive">
                                                        <x-lucide name="pause" size="13" />
                                                    </button>
                                                </form>
                                                <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Cannot be undone.')">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="redirect_to" value="{{ $profileSelfUrl }}">
                                                    <button class="btn-pill btn-pill--icon btn-pill--mob-sm btn-pill--red" title="Delete">
                                                        <x-lucide name="trash-2" size="13" />
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <x-empty-state icon="receipt" title="No transactions yet" subtitle="Record a Given or Collected entry to start this passbook." />
                                @endforelse
                                @if((float) $customer->opening_balance != 0.0)
                                    <div class="passbook-entry passbook-entry--adj txn-row" data-loan-id="all-opening" style="display:none">
                                        <div class="d-flex align-items-center justify-content-between gap-2">
                                            <div>
                                                <span class="badge-soft badge-soft--muted">Opening Balance</span>
                                                <div class="small text-muted mt-1">Carried forward balance</div>
                                            </div>
                                            <div class="text-end fw-bold tabular-nums {{ $customer->opening_balance > 0 ? 'text-credit' : 'text-debit' }}">
                                                {{ money($customer->opening_balance) }}
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="text-center mt-2" id="show-more-mobile-wrap" style="display:none">
                                <button class="btn btn-sm btn-outline-secondary" id="show-more-mobile-btn">
                                    <i class="bi bi-chevron-down me-1" id="mobile-chevron"></i><span id="mobile-btn-label">Show More</span>&nbsp;<span id="mobile-hidden-count" class="text-muted fw-normal"></span>
                                </button>
                            </div>
                        </div>

                        {{-- Desktop Table (>= 768px) --}}
                        <div class="d-none d-md-block">
                            <div class="table-responsive table-sticky table-sticky-page">
                                <table class="table table-hover align-middle mb-0" data-sortable>
                                    <thead class="table-light">
                                        <tr>
                                            <th data-col="0">Date &amp; Time <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="1">Txn No <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="2">Type &amp; Mode <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="3">Note <span class="sort-icon text-muted small"></span></th>
                                            <th>Location</th>
                                            <th data-col="4" class="text-end">Amount <span class="sort-icon text-muted small"></span></th>
                                            <th data-col="5" class="text-end">Running Bal <span class="sort-icon text-muted small"></span></th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="txn-table-body">
                                        @forelse($transactions as $txn)
                                            @php
                                                $typePillCls = $txn->transaction_type === 'payment' ? 'badge-soft--success' : ($txn->transaction_type === 'credit' ? 'badge-soft--danger' : 'badge-soft--warning');
                                                $typeLabel   = $txn->transaction_type === 'payment' ? 'Collected (IN)' : ($txn->transaction_type === 'credit' ? 'Given (OUT)' : 'Adjustment');
                                                $amtCls      = $txn->transaction_type === 'payment' ? 'text-credit' : ($txn->transaction_type === 'credit' ? 'text-debit' : 'text-warning');
                                                $allBal      = $runningBalMap[$txn->id] ?? 0;
                                                $ledgerBal   = $ledgerRunningBalMap[$txn->id] ?? $allBal;
                                                $entryBal    = $defaultLoanId === 'all' ? $allBal : $ledgerBal;
                                                $hideOnInit  = $defaultLoanId !== 'all' && (string) $txn->ledger_id !== (string) $defaultLoanId;
                                            @endphp
                                            <tr class="txn-row" data-loan-id="{{ $txn->ledger_id }}" @if($hideOnInit) style="display:none" @endif>
                                                <td class="small tabular-nums" data-sort-val="{{ ($txn->collected_at ?? $txn->created_at)->timestamp }}">
                                                    <div class="fw-medium">{{ $txn->transaction_date->format('d M Y') }}</div>
                                                    <div class="text-muted" style="font-size:.7rem">{{ ($txn->collected_at ?? $txn->created_at)?->timezone(config('app.timezone'))->format('h:i A') }}</div>
                                                </td>
                                                <td class="small text-muted tabular-nums">{{ $txn->transaction_no }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        <span class="badge-soft {{ $typePillCls }}">{{ $typeLabel }}</span>
                                                        <span class="badge-soft badge-soft--muted text-uppercase">{{ $txn->payment_method }}</span>
                                                    </div>
                                                    @if($txn->transaction_type === 'payment' && $txn->punctuality)
                                                        <div class="mt-1"><x-punctuality-badge :punctuality="$txn->punctuality" /></div>
                                                    @endif
                                                </td>
                                                <td class="small">{{ $txn->note ?? '—' }}</td>
                                                <td><x-location-cell :txn="$txn" :customer="$customer" mode="collection" /></td>
                                                <td class="text-end fw-bold tabular-nums text-nowrap {{ $amtCls }}" data-sort-val="{{ $txn->amount }}">
                                                    {{ $txn->transaction_type === 'payment' ? '+' : '-' }}{{ money($txn->amount) }}
                                                </td>
                                                <td class="text-end small fw-semibold tabular-nums text-nowrap running-bal-cell {{ $entryBal > 0 ? 'text-credit' : ($entryBal < 0 ? 'text-debit' : 'text-muted') }}"
                                                    data-sort-val="{{ $entryBal }}"
                                                    data-bal-all="{{ money($allBal) }}"
                                                    data-bal-ledger="{{ money($ledgerBal) }}"
                                                    data-bal-all-num="{{ $allBal }}"
                                                    data-bal-ledger-num="{{ $ledgerBal }}">
                                                    {{ money($entryBal) }}
                                                </td>
                                                <td class="text-end">
                                                    <div class="d-flex gap-1 justify-content-end">
                                                        <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $profileSelfUrl]) }}"
                                                           class="btn-pill btn-pill--icon btn-pill--blue" title="Edit">
                                                            <x-lucide name="pencil" size="15" />
                                                        </a>
                                                        <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" class="d-inline"
                                                              onsubmit="return confirm('Mark {{ $txn->transaction_no }} inactive? It will be excluded from balances.')">
                                                            @csrf @method('PATCH')
                                                            <input type="hidden" name="redirect_to" value="{{ $profileSelfUrl }}">
                                                            <button class="btn-pill btn-pill--icon btn-pill--amber" title="Mark inactive">
                                                                <x-lucide name="pause" size="15" />
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('transactions.destroy', $txn) }}" method="POST" class="d-inline"
                                                              onsubmit="return confirm('Delete {{ $txn->transaction_no }} ({{ money($txn->amount) }})? Cannot be undone.')">
                                                            @csrf @method('DELETE')
                                                            <input type="hidden" name="redirect_to" value="{{ $profileSelfUrl }}">
                                                            <button class="btn-pill btn-pill--icon btn-pill--red" title="Delete">
                                                                <x-lucide name="trash-2" size="15" />
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="p-0"><x-empty-state icon="receipt" title="No transactions yet" subtitle="Record a Given or Collected entry to start this passbook." /></td></tr>
                                        @endforelse
                                        <tr id="ledger-empty-table-row" style="display:none">
                                            <td colspan="8" class="text-center text-muted py-4 small">
                                                <i class="bi bi-inbox fs-4 d-block mb-1 opacity-50"></i>
                                                No entries recorded for this loan yet.
                                            </td>
                                        </tr>
                                        @if((float) $customer->opening_balance != 0.0)
                                            <tr class="txn-row table-light" data-loan-id="all-opening" style="display:none">
                                                <td class="small text-muted">—</td>
                                                <td class="small text-muted">—</td>
                                                <td><span class="badge-soft badge-soft--muted">Opening Balance</span></td>
                                                <td class="small text-muted">Carried forward balance</td>
                                                <td class="small text-muted">—</td>
                                                <td class="text-end small text-muted">—</td>
                                                <td class="text-end small fw-semibold tabular-nums text-nowrap {{ $customer->opening_balance > 0 ? 'text-credit' : 'text-debit' }}">
                                                    {{ money($customer->opening_balance) }}
                                                </td>
                                                <td></td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                            <div class="text-center mt-2" id="show-more-table-wrap" style="display:none">
                                <button class="btn btn-sm btn-outline-secondary" id="show-more-table-btn">
                                    <i class="bi bi-chevron-down me-1" id="table-chevron"></i><span id="table-btn-label">Show More</span>&nbsp;<span id="table-hidden-count" class="text-muted fw-normal"></span>
                                </button>
                            </div>
                        </div>
                </div>
            </div>

            <div id="ledger-empty-mobile-msg" class="d-md-none text-center text-muted py-4 small" style="display:none">
                <i class="bi bi-inbox fs-4 d-block mb-1 opacity-50"></i>
                No entries recorded for this loan yet.
            </div>
        </div>
    </div>
@endsection

@push('scripts')
            <script>
            (function () {
                const LIMIT = 15;
                const defaultLoanId = '{{ $defaultLoanId }}';
                let activeTab = defaultLoanId;
                let tableExpanded = false;
                let mobileExpanded = false;

                function applyToList(tbodyId, cardListId, loanId, tblExp, mobExp) {
                    const tblVisible = applyFilter(tbodyId, loanId, tblExp, 'show-more-table-wrap', 'table-hidden-count', 'table-btn-label', 'table-chevron');
                    const mobVisible = applyFilter(cardListId, loanId, mobExp, 'show-more-mobile-wrap', 'mobile-hidden-count', 'mobile-btn-label', 'mobile-chevron');

                    const emptyTbl = document.getElementById('ledger-empty-table-row');
                    if (emptyTbl) emptyTbl.style.display = (tblVisible === 0 && document.querySelectorAll('#' + tbodyId + ' .txn-row').length > 0) ? '' : 'none';
                    const emptyMob = document.getElementById('ledger-empty-mobile-msg');
                    if (emptyMob) emptyMob.style.display = (mobVisible === 0 && document.querySelectorAll('#' + cardListId + ' .txn-row').length > 0) ? '' : 'none';
                }

                function applyFilter(containerId, loanId, expanded, wrapId, countId, labelId, chevronId) {
                    const container = document.getElementById(containerId);
                    if (!container) return 0;
                    const rows = container.querySelectorAll('.txn-row');
                    const isAll = loanId === 'all';
                    let visible = 0, hidden = 0;
                    rows.forEach(function (row) {
                        const rowLoan = row.dataset.loanId;
                        const match = isAll ? true : rowLoan === loanId;
                        if (match) {
                            const balCell = row.querySelector('.running-bal-cell');
                            if (balCell) {
                                const prefix = balCell.dataset.balPrefix || '';
                                const txt    = isAll ? balCell.dataset.balAll : balCell.dataset.balLedger;
                                const num    = parseFloat(isAll ? balCell.dataset.balAllNum : balCell.dataset.balLedgerNum) || 0;
                                balCell.textContent = prefix + txt;
                                if (!prefix) {
                                    balCell.classList.remove('text-credit', 'text-debit', 'text-muted');
                                    balCell.classList.add(num > 0 ? 'text-credit' : (num < 0 ? 'text-debit' : 'text-muted'));
                                }
                                balCell.setAttribute('data-sort-val', String(num));
                            }
                            if (expanded || visible < LIMIT) {
                                row.style.display = '';
                                visible++;
                            } else {
                                row.style.display = 'none';
                                hidden++;
                            }
                        } else {
                            row.style.display = 'none';
                        }
                    });
                    const wrap = document.getElementById(wrapId);
                    if (!wrap) return visible;
                    if (hidden > 0 || expanded) {
                        wrap.style.display = '';
                        const lbl = document.getElementById(labelId);
                        const cnt = document.getElementById(countId);
                        const chv = document.getElementById(chevronId);
                        if (expanded) {
                            if (lbl) lbl.textContent = 'Show Less';
                            if (cnt) cnt.textContent = '';
                            if (chv) { chv.classList.remove('bi-chevron-down'); chv.classList.add('bi-chevron-up'); }
                        } else {
                            if (lbl) lbl.textContent = 'Show More';
                            if (cnt) cnt.textContent = '(' + hidden + ' more)';
                            if (chv) { chv.classList.remove('bi-chevron-up'); chv.classList.add('bi-chevron-down'); }
                        }
                    } else {
                        wrap.style.display = 'none';
                    }
                    return visible;
                }

                function setActiveTabs(loanId) {
                    document.querySelectorAll('.loan-tab').forEach(function (btn) {
                        const active = btn.dataset.loanId === loanId;
                        btn.classList.toggle('btn-primary', active);
                        btn.classList.toggle('btn-outline-secondary', !active);
                    });
                    document.querySelectorAll('.loan-summary-row').forEach(function (tr) {
                        tr.classList.toggle('table-primary-subtle', tr.dataset.summaryLoanId === loanId);
                    });
                }

                function go(loanId, tblExp, mobExp) {
                    activeTab = loanId;
                    tableExpanded = tblExp;
                    mobileExpanded = mobExp;
                    applyToList('txn-table-body', 'card-list-mobile', loanId, tblExp, mobExp);
                    setActiveTabs(loanId);
                    const newEntryBtn = document.getElementById('customerNewEntryBtn');
                    if (newEntryBtn && newEntryBtn.dataset.baseUrl) {
                        const base = newEntryBtn.dataset.baseUrl;
                        newEntryBtn.href = (loanId && loanId !== 'all')
                            ? base + (base.includes('?') ? '&' : '?') + 'ledger_id=' + encodeURIComponent(loanId)
                            : base;
                    }
                }

                // Tab clicks inside Ledger History
                var tabs = document.getElementById('loan-filter-tabs');
                if (tabs) {
                    tabs.addEventListener('click', function (e) {
                        var btn = e.target.closest('.loan-tab');
                        if (btn) go(btn.dataset.loanId, false, false);
                    });
                }

                // Loan ID clicks inside the top Loans summary table switch Ledger History below
                document.querySelectorAll('.loan-id-select-btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        go(btn.dataset.loanId, false, false);
                        var tabsEl = document.getElementById('loan-filter-tabs');
                        if (tabsEl) {
                            tabsEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    });
                });

                // Show more/less — table
                var tblBtn = document.getElementById('show-more-table-btn');
                if (tblBtn) {
                    tblBtn.addEventListener('click', function () {
                        go(activeTab, !tableExpanded, mobileExpanded);
                    });
                }

                // Show more/less — mobile
                var mobBtn = document.getElementById('show-more-mobile-btn');
                if (mobBtn) {
                    mobBtn.addEventListener('click', function () {
                        go(activeTab, tableExpanded, !mobileExpanded);
                    });
                }

                // Initialise on load (works on both full page load AND PJAX navigation!)
                go(defaultLoanId, false, false);
            })();
            </script>
@endpush
