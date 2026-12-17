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
        @php $curRole = old('role', $user->role ?? 'staff'); @endphp
        <select name="role" id="userRoleSelect" class="form-select" data-no-search>
            <option value="staff" @selected($curRole === 'staff')>Staff</option>
            <option value="admin" @selected($curRole === 'admin')>Admin</option>
            @if(auth()->user()?->isSuperAdmin() || $curRole === 'super_admin')
                <option value="super_admin" @selected($curRole === 'super_admin')>Super Admin</option>
            @endif
        </select>
        @error('role') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select" data-no-search>
            <option value="active" @selected(old('status', $user->status ?? 'active')==='active')>Active</option>
            <option value="inactive" @selected(old('status', $user->status ?? '')==='inactive')>Inactive</option>
        </select>
    </div>
    <div class="col-12" id="userSheetAccessBox">
        <label class="form-label fw-semibold">Allowed Sheets (for Staff)</label>
        @php
            $selSheetIds = collect(old('sheet_ids', $assignedSheetIds ?? []))->map(fn ($id) => (int) $id)->all();
        @endphp
        <div class="d-flex flex-wrap gap-3 p-2 border rounded bg-light-subtle">
            @foreach($sheets ?? collect() as $sh)
                <label class="form-check d-flex align-items-center gap-2 mb-0">
                    <input type="checkbox" class="form-check-input mt-0" name="sheet_ids[]" value="{{ $sh->id }}"
                           @checked(in_array((int) $sh->id, $selSheetIds, true))>
                    <span class="small fw-semibold">{{ $sh->name }}</span>
                </label>
            @endforeach
        </div>
        <div class="form-text">
            Super Admin &amp; Admin always access and manage all sheets. For Staff: check specific sheets to restrict them, or leave unchecked to allow switching across all active sheets.
        </div>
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
