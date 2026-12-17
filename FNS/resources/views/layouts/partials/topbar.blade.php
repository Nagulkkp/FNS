@php $isDashboard = request()->routeIs('dashboard'); @endphp
<header class="topbar">
    {{-- Desktop always shows sidebar toggle; Mobile shows Menu ONLY on Dashboard and Back ONLY on inner pages --}}
    <button class="btn btn-light btn-sm btn-tap {{ $isDashboard ? 'd-inline-flex' : 'd-none d-lg-inline-flex' }}"
            id="drawerToggle" aria-label="Toggle menu">
        <x-lucide name="menu" size="20" />
    </button>
    <button type="button"
            class="btn btn-light btn-sm btn-tap only-mobile-flex {{ $isDashboard ? 'd-none' : '' }}"
            id="mobileBackBtn"
            aria-label="Go back"
            onclick="if (window.App && typeof App.goBack === 'function') { App.goBack('{{ route('dashboard') }}'); } else if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ route('dashboard') }}'; }">
        <x-lucide name="arrow-left" size="20" />
    </button>
    <h1 class="page-title">@yield('title', 'Dashboard')</h1>
    <div class="ms-auto d-flex align-items-center gap-2">
        @php $topSheet = $activeSheet ?? active_sheet(); @endphp
        <button type="button"
                class="btn btn-soft btn-sm d-inline-flex d-lg-none align-items-center gap-1 px-2"
                data-bs-toggle="modal"
                data-bs-target="#sheetSwitcherModal"
                title="Switch Sheet"
                style="max-width:118px">
            <i class="bi bi-journal-bookmark-fill text-brand flex-shrink-0"></i>
            <span class="text-truncate small fw-semibold">{{ $topSheet->name }}</span>
            <i class="bi bi-chevron-down" style="font-size:.65rem"></i>
        </button>
        <button type="button"
                class="btn btn-light btn-sm btn-tap only-mobile-flex"
                id="mobileQuickSearchBtn"
                data-bs-toggle="modal"
                data-bs-target="#quickSearchModal"
                aria-label="Quick search">
            <x-lucide name="search" size="19" />
        </button>
        @can('manage-transactions')
            <button type="button"
                    class="btn btn-brand btn-sm d-none d-lg-inline-flex align-items-center gap-1"
                    data-bs-toggle="modal"
                    data-bs-target="#quickCollectModal">
                <i class="bi bi-lightning-charge-fill"></i> Quick Collect
            </button>
        @endcan
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2 btn-tap" data-bs-toggle="dropdown" aria-label="Account menu">
                <span class="avatar" style="width:30px;height:30px;font-size:.8rem;">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><span class="dropdown-item-text small text-muted">{{ auth()->user()->roleLabel() }}</span></li>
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
