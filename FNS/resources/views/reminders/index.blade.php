@extends('layouts.app')
@section('title', 'Reminders')

@section('content')
    <x-page-header title="Payment Reminders" subtitle="Overdue and upcoming follow-ups" icon="bi-bell">
        <form method="GET" action="{{ route('reminders.index') }}" class="d-inline-flex align-items-center gap-1">
            <select name="sort_dir" class="form-select form-select-sm" style="max-width:140px" onchange="this.form.requestSubmit()" title="Order By">
                <option value="desc" @selected(($sortDir ?? 'desc') === 'desc')>Recent First</option>
                <option value="asc"  @selected(($sortDir ?? 'desc') === 'asc')>Oldest First</option>
            </select>
        </form>
        <a href="{{ route('reminders.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> New Reminder
        </a>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-bold text-danger"><i class="bi bi-exclamation-circle"></i> Overdue</div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            @forelse($overdue as $r)
                                <tr>
                                    <td>
                                        <a href="{{ route('customers.show', $r->customer_id) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($r->customer) }}</a>
                                        <div class="small text-muted">{{ $r->message }}</div>
                                    </td>
                                    <td class="small text-danger">{{ $r->reminder_date->format('d M Y') }}</td>
                                    <td class="text-end">
                                        @include('reminders._actions', ['r' => $r])
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">No overdue reminders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <x-pagination :paginator="$overdue" label="reminders" />
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-bold text-warning"><i class="bi bi-bell"></i> Upcoming</div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <tbody>
                            @forelse($upcoming as $r)
                                <tr>
                                    <td>
                                        <a href="{{ route('customers.show', $r->customer_id) }}" class="fw-semibold text-dark text-decoration-none">{{ party_name($r->customer) }}</a>
                                        <div class="small text-muted">{{ $r->message }}</div>
                                    </td>
                                    <td class="small">{{ $r->reminder_date->format('d M Y') }}</td>
                                    <td class="text-end">
                                        @include('reminders._actions', ['r' => $r])
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">No upcoming reminders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <x-pagination :paginator="$upcoming" label="reminders" />
        </div>
    </div>
@endsection
