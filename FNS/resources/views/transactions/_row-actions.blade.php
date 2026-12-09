@php $redirectTo = $redirectTo ?? request()->fullUrl(); @endphp
<div class="d-flex gap-1 align-items-center justify-content-end">
    <a href="{{ route('transactions.edit', ['transaction' => $txn, 'redirect_to' => $redirectTo]) }}"
       class="btn-pill btn-pill--icon btn-pill--blue" data-bs-toggle="tooltip" title="Edit">
        <x-lucide name="pencil" size="16" />
    </a>
    <form action="{{ route('transactions.toggle-active', $txn) }}" method="POST" style="display:contents"
          onsubmit="return confirm('{{ $txn->is_active ? 'Mark this transaction inactive? It will be excluded from balances.' : 'Reactivate this transaction? It will be included in balances again.' }}')">
        @csrf @method('PATCH')
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <button class="btn-pill btn-pill--icon {{ $txn->is_active ? 'btn-pill--amber' : 'btn-pill--green' }}" data-bs-toggle="tooltip"
                title="{{ $txn->is_active ? 'Mark inactive' : 'Reactivate' }}">
            <x-lucide :name="$txn->is_active ? 'pause' : 'play'" size="16" />
        </button>
    </form>
    <form action="{{ route('transactions.destroy', $txn) }}" method="POST" style="display:contents"
          onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')">
        @csrf @method('DELETE')
        <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
        <button class="btn-pill btn-pill--icon btn-pill--red" data-bs-toggle="tooltip" title="Delete">
            <x-lucide name="trash-2" size="16" />
        </button>
    </form>
</div>
