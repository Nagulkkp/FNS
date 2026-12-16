@php
    $isAdmin = auth()->user()?->isAdmin();
    $fromSource = request()->query('from');
    $returnPath = (string) parse_url((string) request()->query('return_to', ''), PHP_URL_PATH);
    $viewingCustProfile = request()->routeIs('customers.show', 'customers.edit', 'customers.inactive-transactions');
    $fromCollections = $viewingCustProfile && ($fromSource === 'collections' || str_starts_with($returnPath, '/collections'));
    $fromNonCustomers = $viewingCustProfile && (
        ($fromSource && $fromSource !== 'customers')
        || ($returnPath !== '' && ! str_starts_with($returnPath, '/customers'))
    );
@endphp
<aside class="sidebar" id="appSidebar">
    <div class="brand">
        <i class="bi bi-journal-bookmark-fill"></i>
        <span>{{ app_setting('company_name', 'FNS') }}</span>
    </div>
    <div class="sidebar-summary-pill">
        <span><i class="bi bi-shield-check me-1"></i>{{ $isAdmin ? 'Admin' : 'Staff' }}</span>
        <span class="badge bg-light text-dark" style="font-size:.65rem">{{ app_setting('currency', 'INR') }}</span>
    </div>
    <form action="{{ route('customers.index') }}" method="GET" class="sidebar-quick-search">
        <input type="text" name="search" class="form-control form-control-sm"
               placeholder="Quick search customer…" aria-label="Quick search customer">
    </form>
    <nav class="nav-scroll">
        <ul class="nav flex-column">
            <li><a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a></li>

            <li class="nav-section">Parties</li>
            <li><a class="nav-link {{ (request()->routeIs('customers.*') && ! $fromCollections && ! $fromNonCustomers) ? 'active' : '' }}" href="{{ route('customers.index') }}"><i class="bi bi-people"></i> Customers</a></li>
            <li><a class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}"><i class="bi bi-truck"></i> Suppliers</a></li>

            <li class="nav-section">Collections</li>
            <li><a class="nav-link {{ (request()->routeIs('collections.*') || request()->routeIs('loans.*') || $fromCollections) ? 'active' : '' }}" href="{{ route('collections.index') }}"><i class="bi bi-cash-coin"></i> Daily Collection</a></li>

            <li class="nav-section">Accounts</li>
            <li><a class="nav-link {{ (request()->routeIs('ledgers.*') || ($fromNonCustomers && str_starts_with($returnPath, '/ledgers'))) ? 'active' : '' }}" href="{{ route('ledgers.index') }}"><i class="bi bi-journals"></i> Ledgers</a></li>
            <li><a class="nav-link {{ (request()->routeIs('transactions.*') || ($fromNonCustomers && str_starts_with($returnPath, '/transactions'))) ? 'active' : '' }}" href="{{ route('transactions.index') }}"><i class="bi bi-arrow-left-right"></i> Transactions</a></li>
            <li><a class="nav-link {{ (request()->routeIs('reminders.*') || ($fromNonCustomers && str_starts_with($returnPath, '/reminders'))) ? 'active' : '' }}" href="{{ route('reminders.index') }}"><i class="bi bi-bell"></i> Reminders</a></li>

            <li class="nav-section">Insights</li>
            <li><a class="nav-link {{ (request()->routeIs('reports.today-collections') || ($fromNonCustomers && str_starts_with($returnPath, '/reports/today-collections'))) ? 'active' : '' }}" href="{{ route('reports.today-collections') }}"><i class="bi bi-geo-alt"></i> Collection Route</a></li>
            <li><a class="nav-link {{ (request()->routeIs('reports.index') || ($fromNonCustomers && $returnPath === '/reports')) ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-bar-chart"></i> Reports</a></li>
            <li><a class="nav-link {{ (request()->routeIs('customers.report') || ($fromNonCustomers && str_starts_with($returnPath, '/customers/report'))) ? 'active' : '' }}" href="{{ route('customers.report') }}"><i class="bi bi-people-fill"></i> Customer Report</a></li>

            @if($isAdmin)
                <li class="nav-section">Administration</li>
                <li><a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><i class="bi bi-person-badge"></i> Users</a></li>
                <li><a class="nav-link {{ request()->routeIs('areas.*') ? 'active' : '' }}" href="{{ route('areas.index') }}"><i class="bi bi-map"></i> Area Master</a></li>
                <li><a class="nav-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.index') }}"><i class="bi bi-file-earmark-arrow-up"></i> Import Data</a></li>
                <li><a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><i class="bi bi-gear"></i> Settings</a></li>
            @endif
        </ul>
    </nav>
    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-outline-light btn-sm w-100 opacity-75">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
</aside>
