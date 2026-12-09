<nav class="bottom-nav" aria-label="Primary mobile navigation">
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Home</span>
    </a>
    <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}">
        <i class="bi bi-people"></i>
        <span>Customers</span>
    </a>
    <a href="{{ route('transactions.create') }}" class="nav-fab" aria-label="New Entry">
        <i class="bi bi-plus-lg"></i>
    </a>
    <a href="{{ route('collections.index') }}" class="{{ request()->routeIs('collections.*') || request()->routeIs('loans.*') ? 'active' : '' }}">
        <i class="bi bi-cash-coin"></i>
        <span>Collect</span>
    </a>
    <a href="{{ route('transactions.index') }}" class="{{ request()->routeIs('transactions.index') ? 'active' : '' }}">
        <i class="bi bi-arrow-left-right"></i>
        <span>Entries</span>
    </a>
</nav>
