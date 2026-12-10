@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert" data-toast-msg="{{ session('success') }}" data-toast-type="success">
        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert" data-toast-msg="{{ session('error') }}" data-toast-type="danger">
        <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show py-2 px-3 small" role="alert" data-toast-msg="{{ session('info') }}" data-toast-type="info">
        <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert">
        <i class="bi bi-exclamation-octagon me-1"></i> Please fix the following:
        <ul class="mb-0 mt-1 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
