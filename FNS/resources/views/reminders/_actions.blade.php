@php
    $cust     = $r->customer;
    $rawPhone = $cust?->phone ? preg_replace('/\D+/', '', $cust->phone) : '';
    $hasPhone = $rawPhone && $rawPhone !== '0000000000' && strlen($rawPhone) >= 7;
    $waPhone  = strlen($rawPhone) === 10 ? '91' . $rawPhone : $rawPhone;
    $waText   = rawurlencode("Hello " . ($cust?->name ?? '') . ", {$r->message} Outstanding: " . money($cust?->current_balance ?? 0) . " — " . app_setting('company_name', 'FNS'));
@endphp
<div class="d-inline-flex gap-1 align-items-center">
    @if($hasPhone)
        <a href="https://wa.me/{{ $waPhone }}?text={{ $waText }}" target="_blank" rel="external" data-no-pjax
           class="btn-icon btn-icon-view text-success" data-bs-toggle="tooltip" title="Send via WhatsApp">
            <i class="bi bi-whatsapp"></i>
        </a>
    @endif
    <form action="{{ route('reminders.send', $r) }}" method="POST" style="display:contents">
        @csrf
        <button class="btn-icon btn-icon-view" data-bs-toggle="tooltip" title="Mark as sent / notify"><i class="bi bi-send"></i></button>
    </form>
    <form action="{{ route('reminders.destroy', $r) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this reminder?')">
        @csrf @method('DELETE')
        <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
    </form>
</div>
