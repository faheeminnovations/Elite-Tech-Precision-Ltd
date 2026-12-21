<div class="nav-group">
    <div class="nav-label">Overview</div>
    <a class="nav-link eliteflow {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <i class="bi bi-grid-1x2-fill"></i>Dashboard
    </a>
</div>

<div class="nav-group">
    <div class="nav-label">Operations</div>
    <a class="nav-link eliteflow {{ request()->routeIs('quick-entry.*') ? 'active' : '' }}" href="{{ route('quick-entry.create') }}">
        <i class="bi bi-plus-circle-fill"></i>New Entry
    </a>
    <a class="nav-link eliteflow {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}">
        <i class="bi bi-people-fill"></i>Customers
        <span class="badge-count">{{ \App\Models\Customer::count() }}</span>
    </a>
    <a class="nav-link eliteflow {{ request()->routeIs('schedule.*') ? 'active' : '' }}" href="{{ route('schedule.index') }}">
        <i class="bi bi-calendar-check-fill"></i>Schedule & Reminders
        <span class="badge-count">{{ \App\Models\Response::where('response', 'awaiting')->count() }}</span>
    </a>
    <a class="nav-link eliteflow {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
        <i class="bi bi-bar-chart-fill"></i>Reports
    </a>
</div>

<div class="nav-group">
    <div class="nav-label">Administration</div>
    @if(auth()->user()?->isAdmin())
        <a class="nav-link eliteflow {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
            <i class="bi bi-people-fill"></i>Users & Roles
        </a>
    @endif
    <a class="nav-link eliteflow {{ request()->routeIs('settings') || request()->routeIs('regions.*') ? 'active' : '' }}" href="{{ route('settings') }}">
        <i class="bi bi-gear-fill"></i>Settings
    </a>
</div>
