<p class="text-muted small fw-semibold mb-1">Overdue</p>
@forelse($overdueReminders as $r)
    <div class="d-flex justify-content-between border-bottom py-2 small">
        <a href="{{ route('customers.show', $r->customer_id) }}" class="text-slate-900 text-decoration-none fw-medium">
            <i class="bi bi-exclamation-circle text-debit me-1"></i> {{ party_name($r->customer) }}
        </a>
        <span class="text-muted tabular-nums">{{ $r->reminder_date->format('d M') }}</span>
    </div>
@empty
    <p class="text-muted small mb-2">No overdue reminders.</p>
@endforelse
<p class="text-muted small fw-semibold mb-1 mt-3">Upcoming</p>
@forelse($upcomingReminders as $r)
    <div class="d-flex justify-content-between border-bottom py-2 small">
        <a href="{{ route('customers.show', $r->customer_id) }}" class="text-slate-900 text-decoration-none fw-medium">
            <i class="bi bi-bell text-warning me-1"></i> {{ party_name($r->customer) }}
        </a>
        <span class="text-muted tabular-nums">{{ $r->reminder_date->format('d M') }}</span>
    </div>
@empty
    <p class="text-muted small mb-0">No upcoming reminders.</p>
@endforelse
