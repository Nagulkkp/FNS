@csrf
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-semibold">Area Code <span class="text-danger">*</span></label>
        <input type="text" name="code" value="{{ old('code', $area->code ?? '') }}"
               class="form-control text-uppercase @error('code') is-invalid @enderror"
               placeholder="e.g. VV, AM1, YP"
               oninput="this.value=this.value.toUpperCase()" required>
        <div class="form-text">Short code shown on customer cards.</div>
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Area Name</label>
        <input type="text" name="name" value="{{ old('name', $area->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror"
               placeholder="e.g. Veppampattu Village">
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Location / Description</label>
        <input type="text" name="location" value="{{ old('location', $area->location ?? '') }}"
               class="form-control @error('location') is-invalid @enderror"
               placeholder="e.g. North zone, near bus stop">
        @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-brand">{{ $submit ?? 'Save' }}</button>
    <a href="{{ route('areas.index') }}" class="btn btn-soft">Cancel</a>
</div>
