<div class="d-inline-flex gap-1 align-items-center">
    <form action="{{ route('reminders.send', $r) }}" method="POST" style="display:contents">
        @csrf
        <button class="btn-icon btn-icon-view" data-bs-toggle="tooltip" title="Mark as sent / notify"><i class="bi bi-send"></i></button>
    </form>
    <form action="{{ route('reminders.destroy', $r) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this reminder?')">
        @csrf @method('DELETE')
        <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
    </form>
</div>
