@extends('layouts.app')
@section('title', 'Users')

@section('content')
    <x-page-header title="Users" subtitle="Team members who can access this account" icon="bi-person-badge">
        <a href="{{ route('users.create') }}" class="btn btn-brand btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Add User
        </a>
    </x-page-header>

    <form method="GET" class="toolbar">
        <div class="toolbar__row">
            <div class="toolbar__search">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="form-control" placeholder="Search name or email…">
                </div>
            </div>
            <button class="btn btn-brand btn-sm"><i class="bi bi-search me-1"></i>Search</button>
            <a href="{{ route('users.index') }}" class="btn btn-soft btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>

    @if(($appSetting->mobile_layout ?? 'app') === 'app')
        {{-- Mobile App Card Layout --}}
        <div class="d-lg-none">
            <div class="customer-card-list bg-white rounded-3 overflow-hidden" style="box-shadow:0 1px 3px rgba(0,0,0,.06)">
                @forelse($users as $user)
                    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom customer-card-item">
                        <span class="avatar flex-shrink-0">{{ strtoupper(substr($user->name,0,1)) }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-dark text-truncate">{{ $user->name }}</div>
                            <div class="small text-muted text-truncate">{{ $user->email }}</div>
                            @if($user->phone)
                                <div class="small text-muted">{{ $user->phone }}</div>
                            @endif
                        </div>
                        <div class="text-end flex-shrink-0">
                            <div class="mb-1 d-flex gap-1 justify-content-end flex-wrap">
                                @php
                                    $roleBadge = $user->isSuperAdmin() ? 'badge-soft--danger' : ($user->isAdmin() ? 'badge-soft--violet' : 'badge-soft--muted');
                                @endphp
                                <span class="badge-soft {{ $roleBadge }}">{{ $user->roleLabel() }}</span>
                                <span class="badge-soft {{ $user->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">{{ ucfirst($user->status) }}</span>
                            </div>
                            <div class="d-flex gap-1 justify-content-end mt-1">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this user?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">No users found.</div>
                @endforelse
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="d-none d-lg-block card">
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="fw-semibold">{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?? '—' }}</td>
                                <td>
                                    @php
                                        $roleBadge = $user->isSuperAdmin() ? 'badge-soft--danger' : ($user->isAdmin() ? 'badge-soft--violet' : 'badge-soft--muted');
                                    @endphp
                                    <span class="badge-soft {{ $roleBadge }}">
                                        <i class="bi {{ $user->isAdmin() ? 'bi-shield-lock' : 'bi-person' }}"></i>{{ $user->roleLabel() }}
                                    </span>
                                    @if($user->isStaff() && $user->sheets->isNotEmpty())
                                        <div class="small text-muted mt-1" style="font-size:.7rem">
                                            Sheets: {{ $user->sheets->pluck('name')->implode(', ') }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-soft {{ $user->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">
                                        <i class="bi bi-circle-fill" style="font-size:.45rem"></i>{{ ucfirst($user->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 align-items-center justify-content-end">
                                        <a href="{{ route('users.edit', $user) }}" class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('users.destroy', $user) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this user?')">
                                                @csrf @method('DELETE')
                                                <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="card">
            <div class="table-responsive table-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="fw-semibold">{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?? '—' }}</td>
                                <td>
                                    @php
                                        $roleBadge = $user->isSuperAdmin() ? 'badge-soft--danger' : ($user->isAdmin() ? 'badge-soft--violet' : 'badge-soft--muted');
                                    @endphp
                                    <span class="badge-soft {{ $roleBadge }}">
                                        <i class="bi {{ $user->isAdmin() ? 'bi-shield-lock' : 'bi-person' }}"></i>{{ $user->roleLabel() }}
                                    </span>
                                    @if($user->isStaff() && $user->sheets->isNotEmpty())
                                        <div class="small text-muted mt-1" style="font-size:.7rem">
                                            Sheets: {{ $user->sheets->pluck('name')->implode(', ') }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-soft {{ $user->status === 'active' ? 'badge-soft--success' : 'badge-soft--muted' }}">
                                        <i class="bi bi-circle-fill" style="font-size:.45rem"></i>{{ ucfirst($user->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 align-items-center justify-content-end">
                                        <a href="{{ route('users.edit', $user) }}" class="btn-icon btn-icon-edit" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('users.destroy', $user) }}" method="POST" style="display:contents" onsubmit="return confirm('Delete this user?')">
                                                @csrf @method('DELETE')
                                                <button class="btn-icon btn-icon-delete" data-bs-toggle="tooltip" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <x-pagination :paginator="$users" label="users" />
@endsection
