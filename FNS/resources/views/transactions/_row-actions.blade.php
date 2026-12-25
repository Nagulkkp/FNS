@php
    $redirectTo      = $redirectTo ?? request()->fullUrl();
    $redirectEncoded = $redirectEncoded ?? urlencode($redirectTo);
    $txnBase         = $txnBase ?? url('/transactions');
    $csrfToken       = $csrfToken ?? csrf_token();
    $compact         = (bool) ($compact ?? false);
    $btnCls          = $compact ? 'btn-pill btn-pill--icon btn-pill--mob-sm' : 'btn-pill btn-pill--icon';
    $iconSize        = $compact ? '13' : '16';
@endphp
<div class="d-flex gap-1 align-items-center justify-content-end">
    <a href="{{ $txnBase }}/{{ $txn->id }}/edit?redirect_to={{ $redirectEncoded }}" class="{{ $btnCls }} btn-pill--blue" data-bs-toggle="tooltip" title="Edit"><x-lucide name="pencil" :size="$iconSize" /></a>
    <form action="{{ $txnBase }}/{{ $txn->id }}/toggle-active" method="POST" style="display:contents" onsubmit="return confirm('{{ $txn->is_active ? 'Mark this transaction inactive? It will be excluded from balances.' : 'Reactivate this transaction? It will be included in balances again.' }}')"><input type="hidden" name="_token" value="{{ $csrfToken }}"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="redirect_to" value="{{ $redirectTo }}"><button class="{{ $btnCls }} {{ $txn->is_active ? 'btn-pill--amber' : 'btn-pill--green' }}" data-bs-toggle="tooltip" title="{{ $txn->is_active ? 'Mark inactive' : 'Reactivate' }}"><x-lucide :name="$txn->is_active ? 'pause' : 'play'" :size="$iconSize" /></button></form>
    <form action="{{ $txnBase }}/{{ $txn->id }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this transaction? Balances will be recalculated.')"><input type="hidden" name="_token" value="{{ $csrfToken }}"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="redirect_to" value="{{ $redirectTo }}"><button class="{{ $btnCls }} btn-pill--red" data-bs-toggle="tooltip" title="Delete"><x-lucide name="trash-2" :size="$iconSize" /></button></form>
</div>
