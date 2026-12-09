@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Name <span class="text-danger">*</span></label>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="form-control @error('phone') is-invalid @enderror">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Role <span class="text-danger">*</span></label>
        <select name="role" class="form-select">
            <option value="staff" @selected(old('role', $user->role ?? 'staff')==='staff')>Staff</option>
            <option value="admin" @selected(old('role', $user->role ?? '')==='admin')>Admin</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select">
            <option value="active" @selected(old('status', $user->status ?? 'active')==='active')>Active</option>
            <option value="inactive" @selected(old('status', $user->status ?? '')==='inactive')>Inactive</option>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Password {{ isset($user) ? '(leave blank to keep)' : '' }} @if(!isset($user))<span class="text-danger">*</span>@endif</label>
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ isset($user) ? '' : 'required' }}>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirmation" class="form-control">
    </div>
</div>
<div class="mt-4 d-flex gap-2">
    <button class="btn btn-brand">{{ $submit ?? 'Save' }}</button>
    <a href="{{ route('users.index') }}" class="btn btn-soft">Cancel</a>
</div>
