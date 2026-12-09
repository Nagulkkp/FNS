<nav class="bottom-nav" aria-label="Primary mobile navigation">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
        <i class="bi bi-people"></i>
        <span>Customers</span>
    </a>
    @can('manage-transactions')
        <button type="button" class="nav-fab" id="quickCollectFab"
                data-bs-toggle="modal" data-bs-target="#quickCollectModal"
                aria-label="Quick Collect">
            <i class="bi bi-plus-lg"></i>
        </button>
    @else
        <a href="{{ route('collections.index') }}" class="nav-fab" aria-label="Collect">
            <i class="bi bi-plus-lg"></i>
        </a>
    @endcan
    <a href="{{ route('reports.today-collections') }}" class="{{ request()->routeIs('reports.today-collections') ? 'active' : '' }}">
        <i class="bi bi-geo-alt-fill"></i>
        <span>Route Map</span>
    </a>
    <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.index') ? 'active' : '' }}">
        <i class="bi bi-bar-chart-fill"></i>
        <span>Reports</span>
    </a>
</nav>
