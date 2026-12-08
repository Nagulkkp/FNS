<header class="topbar">
    <button class="btn btn-light btn-sm" id="drawerToggle"><i class="bi bi-list fs-5"></i></button>
    <h1 class="page-title">@yield('title', 'Dashboard')</h1>
    <div class="ms-auto d-flex align-items-center gap-2">
        <a href="{{ route('transactions.create') }}" class="btn btn-brand btn-sm d-none d-sm-inline-flex">
            <i class="bi bi-plus-lg"></i> New Entry
        </a>
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <span class="avatar" style="width:30px;height:30px;font-size:.8rem;">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><span class="dropdown-item-text small text-muted">{{ ucfirst(auth()->user()->role) }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Profile</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item"><i class="bi bi-box-arrow-right"></i> Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
