@php
    $isHome = request()->routeIs('dashboard');
    $fromSource = request()->query('from');
    $returnPath = (string) parse_url((string) request()->query('return_to', ''), PHP_URL_PATH);
    $viewingCustProfile = request()->routeIs('customers.show', 'customers.edit', 'customers.inactive-transactions');
    $fromNonCustomers = $viewingCustProfile && (
        ($fromSource && $fromSource !== 'customers')
        || ($returnPath !== '' && ! str_starts_with($returnPath, '/customers'))
    );
    $isCust = request()->routeIs('customers.*') && ! $fromNonCustomers;
    $isMap  = request()->routeIs('reports.today-collections');
@endphp
<nav class="bottom-nav" aria-label="Primary mobile navigation">
    <a href="{{ route('dashboard') }}" class="{{ $isHome ? 'active' : '' }}">
        <x-lucide name="home" size="21" :filled="$isHome" />
        <span>Home</span>
    </a>
    <a href="{{ route('customers.index') }}" class="{{ $isCust ? 'active' : '' }}">
        <x-lucide name="users" size="21" :filled="$isCust" />
        <span>Customers</span>
    </a>
    @can('manage-transactions')
        <button type="button" class="nav-fab" id="quickCollectFab"
                data-bs-toggle="modal" data-bs-target="#quickCollectModal"
                aria-label="Quick Collect">
            <x-lucide name="plus" size="24" stroke="2.5" />
        </button>
    @else
        <a href="{{ route('collections.index') }}" class="nav-fab" aria-label="Collect">
            <x-lucide name="plus" size="24" stroke="2.5" />
        </a>
    @endcan
    <a href="{{ route('reports.today-collections') }}" class="{{ $isMap ? 'active' : '' }}">
        <x-lucide name="navigation" size="21" :filled="$isMap" />
        <span>Route Map</span>
    </a>
    <button type="button" onclick="document.getElementById('appSidebar')?.classList.add('open');document.getElementById('drawerBackdrop')?.classList.add('show');" aria-label="Menu">
        <x-lucide name="layout-grid" size="21" />
        <span>Menu</span>
    </button>
</nav>
