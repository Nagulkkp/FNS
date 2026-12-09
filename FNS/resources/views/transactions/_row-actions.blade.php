@php $redirectTo = $redirectTo ?? request()->fullUrl(); @endphp
<div class="d-flex gap-1 align-items-center justify-content-end">
    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $redirectTo]) }}"
       class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
          onsubmit="return confirm('{{ $txn->is_active ? 'Mark this transaction inactive? It will be excluded from balances.' : 'Reactivate this transaction? It will be included in balances again.' }}')">
        @csrf @method('PATCH')
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <button class="btn-icon btn-icon-view" data-bs-toggle="tooltip"
                title="{{ $txn->is_active ? 'Mark inactive' : 'Reactivate' }}">
            <i class="bi {{ $txn->is_active ? 'bi-pause-circle' : 'bi-arrow-counterclockwise' }}"></i>
        </button>
    </form>
    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
          onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
        @csrf @method('DELETE')
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete">
            <i class="bi bi-trash"></i>
        </button>
    </form>
</div>
