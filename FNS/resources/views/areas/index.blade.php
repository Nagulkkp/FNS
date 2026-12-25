@extends('layouts.app')
@section('title', 'Area Master')

@section('content')
    <x-page-header title="Area Master" subtitle="Drag rows to reorder. Area code appears on customer cards." icon="bi-geo-alt">
        <a href="{{ route('areas.create') }}" class="btn btn-brand btn-sm px-3">
            <i class="bi bi-plus-lg me-1"></i> Add Area
        </a>
    </x-page-header>

    <div class="card">
        <div class="table-responsive table-sticky">
            <table class="table table-hover align-middle mb-0" id="areaTable">
                <thead>
                    <tr>
                        <th class="d-none d-sm-table-cell" style="width:36px"></th>
                        <th style="width:34px">#</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th class="d-none d-sm-table-cell">Location</th>
                        <th class="text-center">Customers</th>
                        <th class="text-end" style="width:88px">Actions</th>
                    </tr>
                </thead>
                <tbody id="sortableBody">
                    @forelse($areas as $area)
                        <tr data-id="{{ $area->id }}" class="draggable-row" draggable="true">
                            <td class="drag-handle ps-3 d-none d-sm-table-cell">
                                <i class="bi bi-grip-vertical fs-5"></i>
                            </td>
                            <td class="text-muted small sort-pos fw-semibold">{{ $loop->iteration }}</td>
                            <td>
                                <span class="area-badge" title="{{ $area->name ? $area->code . ' — ' . $area->name : $area->code }}">{{ $area->code }}</span>
                            </td>
                            <td class="fw-semibold">{{ $area->name ?? '—' }}</td>
                            <td class="text-muted small d-none d-sm-table-cell">{{ $area->location ?? '—' }}</td>
                            <td class="text-center">
                                <a href="{{ route('customers.index', ['area_id' => $area->id]) }}"
                                   class="badge-soft badge-soft--success text-decoration-none">
                                    <i class="bi bi-people"></i> {{ $area->customers_count }}
                                </a>
                            </td>
                            <td class="text-end pe-2 text-nowrap">
                                <a href="{{ route('areas.edit', $area) }}"
                                   class="btn-icon btn-icon-edit"
                                   data-bs-toggle="tooltip" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('areas.destroy', $area) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete area {{ addslashes($area->code) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="btn-icon btn-icon-delete"
                                            data-bs-toggle="tooltip" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-map text-muted" style="font-size:2.5rem;opacity:.3"></i>
                                <p class="text-muted mt-2 mb-0">No areas defined yet.</p>
                                <a href="{{ route('areas.create') }}" class="btn btn-brand btn-sm mt-3">
                                    <i class="bi bi-plus-lg me-1"></i> Add First Area
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-muted small mt-2 d-none d-flex align-items-center gap-1" id="saveHint">
        <i class="bi bi-check-circle-fill text-success"></i> Order saved.
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const tbody = document.getElementById('sortableBody');
    if (!tbody) return;

    let dragging = null;

    tbody.addEventListener('dragstart', e => {
        dragging = e.target.closest('tr');
        dragging.classList.add('dragging');
    });

    tbody.addEventListener('dragend', () => {
        dragging.classList.remove('dragging');
        dragging = null;
        saveOrder();
    });

    tbody.addEventListener('dragover', e => {
        e.preventDefault();
        const over = e.target.closest('tr');
        if (over && over !== dragging) {
            const rect = over.getBoundingClientRect();
            tbody.insertBefore(dragging, e.clientY < rect.top + rect.height / 2 ? over : over.nextSibling);
            tbody.querySelectorAll('.sort-pos').forEach((el, i) => el.textContent = i + 1);
        }
    });

    function saveOrder() {
        const ids = [...tbody.querySelectorAll('tr[data-id]')].map(r => r.dataset.id);
        fetch('{{ route("areas.reorder") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ order: ids }),
        }).then(r => {
            if (r.ok) {
                const hint = document.getElementById('saveHint');
                hint.classList.remove('d-none');
                hint.classList.add('d-flex');
                clearTimeout(hint._t);
                hint._t = setTimeout(() => { hint.classList.add('d-none'); hint.classList.remove('d-flex'); }, 2500);
            }
        });
    }
})();
</script>
@endpush
