<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SmartStock') | SmartStock ERP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --erp-cream: #F9F4EC;
            --erp-offwhite: #FAF6F0;
            --erp-wheat: #EADBC8;
            --erp-wheat-soft: #F3E9DC;
            --erp-terracotta: #C25E3A;
            --erp-terracotta-hover: #A64B2B;
            --erp-coffee: #3B2314;
            --erp-coffee-deep: #2A180D;
            --erp-coffee-muted: #6F5647;
            --erp-white: #FFFFFF;
            --erp-sidebar-width: 252px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--erp-offwhite);
            color: var(--erp-coffee);
            min-height: 100vh;
            margin: 0;
        }

        /* Cohesive ERP Bootstrap overrides */
        .btn-primary {
            background-color: var(--erp-terracotta);
            border-color: var(--erp-terracotta);
        }
        .btn-primary:hover,
        .btn-primary:focus,
        .btn-primary:active {
            background-color: var(--erp-terracotta-hover) !important;
            border-color: var(--erp-terracotta-hover) !important;
        }
        .btn-outline-primary {
            color: var(--erp-terracotta);
            border-color: var(--erp-terracotta);
        }
        .btn-outline-primary:hover {
            background-color: var(--erp-terracotta);
            border-color: var(--erp-terracotta);
            color: var(--erp-white);
        }
        .card {
            border-color: var(--erp-wheat);
            box-shadow: 0 2px 10px rgba(59, 35, 20, 0.04);
        }
        .table thead.table-light th {
            background-color: var(--erp-wheat-soft);
            color: var(--erp-coffee);
            border-bottom-color: var(--erp-wheat);
            font-weight: 600;
            font-size: 0.85rem;
        }

        /* App Shell */
        .erp-shell {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .erp-sidebar {
            width: var(--erp-sidebar-width);
            flex-shrink: 0;
            background-color: var(--erp-coffee);
            color: var(--erp-white);
            display: flex;
            flex-direction: column;
            border-right: 3px solid var(--erp-terracotta);
        }

        .erp-sidebar-brand {
            padding: 1.2rem 1.25rem;
            border-bottom: 1px solid rgba(234, 219, 200, 0.14);
            display: flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
        }

        .erp-nav-section {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: rgba(234, 219, 200, 0.55);
            padding: 1rem 1.25rem 0.4rem;
        }

        .erp-nav {
            list-style: none;
            padding: 0 0.75rem;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .erp-nav-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.58rem 0.85rem;
            border-radius: 7px;
            color: rgba(234, 219, 200, 0.85);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 500;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .erp-nav-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: var(--erp-white);
        }

        .erp-nav-link.active {
            background-color: var(--erp-terracotta);
            color: var(--erp-white);
            font-weight: 600;
        }

        .erp-sidebar-footer {
            margin-top: auto;
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(234, 219, 200, 0.14);
            font-size: 0.75rem;
            color: rgba(234, 219, 200, 0.65);
        }

        /* Main Area (Topbar + Content) */
        .erp-main-wrap {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background-color: var(--erp-offwhite);
        }

        .erp-topbar {
            height: 62px;
            background-color: var(--erp-white);
            border-bottom: 1px solid var(--erp-wheat);
            padding: 0 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .erp-topbar-title {
            font-size: 0.98rem;
            font-weight: 600;
            color: var(--erp-coffee);
            margin: 0;
        }

        .erp-user-btn {
            background-color: var(--erp-cream);
            border: 1px solid var(--erp-wheat);
            color: var(--erp-coffee);
            font-size: 0.84rem;
            font-weight: 500;
            padding: 0.38rem 0.8rem;
            border-radius: 6px;
        }

        .erp-user-btn:hover,
        .erp-user-btn:focus {
            background-color: var(--erp-wheat-soft);
            border-color: var(--erp-terracotta);
            color: var(--erp-coffee);
        }

        .erp-role-pill {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            background-color: var(--erp-wheat);
            color: var(--erp-coffee);
            padding: 0.15rem 0.45rem;
            border-radius: 4px;
            margin-left: 0.35rem;
        }

        .erp-content {
            flex: 1;
            padding: 1.5rem;
        }

        .erp-offcanvas {
            background-color: var(--erp-coffee);
            color: var(--erp-white);
            width: var(--erp-sidebar-width) !important;
            border-right: 3px solid var(--erp-terracotta);
        }
    </style>
    @stack('styles')
</head>
<body>

@auth
<div class="erp-shell">
    {{-- Desktop Sidebar --}}
    <aside class="erp-sidebar d-none d-lg-flex">
        <a class="erp-sidebar-brand" href="{{ url('/') }}">
            <svg width="30" height="30" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                <rect x="2" y="2" width="32" height="32" rx="7" fill="#C25E3A"/>
                <path d="M10 13.5L18 9L26 13.5V22.5L18 27L10 22.5V13.5Z" stroke="#FFFFFF" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M10 13.5L18 18L26 13.5M18 18V27" stroke="#EADBC8" stroke-width="1.8" stroke-linejoin="round"/>
            </svg>
            <div>
                <div class="fw-bold text-white lh-1" style="font-size: 1.02rem;">SmartStock</div>
                <div style="font-size: 0.64rem; letter-spacing: 0.11em; color: #EADBC8;" class="text-uppercase mt-1">
                    Manufacturing ERP
                </div>
            </div>
        </a>

        <div class="erp-nav-section">Operations</div>
        <ul class="erp-nav">
            <li>
                <a class="erp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 4a.5.5 0 0 1 .5.5V6a.5.5 0 0 1-1 0V4.5A.5.5 0 0 1 8 4M3.732 5.732a.5.5 0 0 1 .707 0l.915.914a.5.5 0 1 1-.708.708l-.914-.915a.5.5 0 0 1 0-.707M2 10a.5.5 0 0 1 .5-.5h1.586a.5.5 0 0 1 0 1H2.5A.5.5 0 0 1 2 10m9.5 0a.5.5 0 0 1 .5-.5h1.5a.5.5 0 0 1 0 1H12a.5.5 0 0 1-.5-.5m.754-4.246a.39.39 0 0 0-.527-.02L7.547 9.31a.91.91 0 1 0 1.302 1.258l3.434-4.297a.39.39 0 0 0-.029-.518z"/><path fill-rule="evenodd" d="M0 10a8 8 0 1 1 15.547 2.661c-.442 1.253-1.845 1.602-2.932 1.25C11.309 13.488 9.475 13 8 13c-1.474 0-3.31.488-4.615.911-1.087.352-2.49.003-2.932-1.25A8 8 0 0 1 0 10m8-7a7 7 0 0 0-6.603 9.329c.203.575.923.876 1.68.63C4.397 12.533 6.358 12 8 12s3.604.532 4.923.96c.757.245 1.477-.056 1.68-.631A7 7 0 0 0 8 3"/></svg>
                    Dashboard
                </a>
            </li>
            <li>
                <a class="erp-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5 8 5.961 14.154 3.5zM15 4.239l-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923zM7.443.184a1.5 1.5 0 0 1 1.114 0l7.129 2.852A.5.5 0 0 1 16 3.5v8.662a1 1 0 0 1-.629.928l-7.185 2.874a.5.5 0 0 1-.372 0L.63 13.09a1 1 0 0 1-.63-.928V3.5a.5.5 0 0 1 .314-.464z"/></svg>
                    Inventory
                </a>
            </li>

            @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
                <li>
                    <a class="erp-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5zm8 0A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5zm-8 8A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5zm8 0A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5z"/></svg>
                        Categories
                    </a>
                </li>
                <li>
                    <a class="erp-nav-link {{ request()->routeIs('stock_entry.*') ? 'active' : '' }}" href="{{ route('stock_entry.index') }}">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/><path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/></svg>
                        Stock Entry
                    </a>
                </li>
            @endif

            @if (auth()->user()->hasRole(\App\Models\Role::PRODUCTION))
                <li>
                    <a class="erp-nav-link {{ request()->routeIs('production.*') ? 'active' : '' }}" href="{{ route('production.today') }}">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M5 10.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5"/><path d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2"/><path d="M1 5v-.5a.5.5 0 0 1 1 0V5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0V8h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0v.5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1z"/></svg>
                        Today's Quota
                    </a>
                </li>
            @endif

            <li>
                <a class="erp-nav-link {{ request()->routeIs('stock_movement.*') ? 'active' : '' }}" href="{{ route('stock_movement.index') }}">
                    <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1 11.5a.5.5 0 0 0 .5.5h11.793l-3.147 3.146a.5.5 0 0 0 .708.708l4-4a.5.5 0 0 0 0-.708l-4-4a.5.5 0 0 0-.708.708L13.293 11H1.5a.5.5 0 0 0-.5.5m14-7a.5.5 0 0 1-.5.5H2.707l3.147 3.146a.5.5 0 1 1-.708.708l-4-4a.5.5 0 0 1 0-.708l4-4a.5.5 0 1 1 .708.708L2.707 4H14.5a.5.5 0 0 1 .5.5"/></svg>
                    Movements
                </a>
            </li>
            @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
                <li>
                    <a class="erp-nav-link {{ request()->routeIs('alerts.*') ? 'active' : '' }}" href="{{ route('alerts.index') }}">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2m.995-14.901a1 1 0 1 0-1.99 0A5 5 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901"/></svg>
                        Alerts
                    </a>
                </li>
            @endif
        </ul>

        @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
            <div class="erp-nav-section">Management</div>
            <ul class="erp-nav">
                <li>
                    <a class="erp-nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M1 11a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1zm5-4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1zm5-5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1z"/></svg>
                        Reports
                    </a>
                </li>
                @if (auth()->user()->hasRole(\App\Models\Role::MANAGER))
                    <li>
                        <a class="erp-nav-link {{ request()->routeIs('production_plans.*') ? 'active' : '' }}" href="{{ route('production_plans.index') }}">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/></svg>
                            Daily Quota
                        </a>
                    </li>
                    <li>
                        <a class="erp-nav-link {{ request()->routeIs('recipes.*') ? 'active' : '' }}" href="{{ route('recipes.index') }}">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M1 2.828c.885-.37 2.154-.769 3.388-.893 1.33-.134 2.458.063 3.112.752v9.746c-.935-.53-2.12-.603-3.213-.493-1.18.12-2.37.461-3.287.811zm7.5-.141c.654-.689 1.782-.886 3.112-.752 1.234.124 2.503.523 3.388.893v9.923c-.918-.35-2.107-.692-3.287-.81-1.094-.111-2.278-.039-3.213.492zM8 1.783C7.015.936 5.587.81 4.287.94c-1.514.153-3.042.672-3.994 1.105A.5.5 0 0 0 0 2.5v11a.5.5 0 0 0 .707.455c.882-.4 2.303-.881 3.68-1.02 1.409-.142 2.59.087 3.223.877a.5.5 0 0 0 .78 0c.633-.79 1.814-1.019 3.222-.877 1.378.139 2.8.62 3.681 1.02A.5.5 0 0 0 16 13.5v-11a.5.5 0 0 0-.293-.455c-.952-.433-2.48-.952-3.994-1.105C10.413.809 8.985.936 8 1.783"/></svg>
                            Recipes
                        </a>
                    </li>
                    <li>
                        <a class="erp-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M15 14s1 0 1-1-1-4-5-4-5 3-5 4 1 1 1 1zm-7.978-1L7 12.996c.001-.264.167-1.03.76-1.72C8.312 10.629 9.282 10 11 10c1.717 0 2.687.63 3.24 1.276.593.69.758 1.457.76 1.72l-.008.002-.014.002zM11 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4m-5.5 5a.5.5 0 0 1-.5-.5c0-1.2.6-2.2 1.5-2.8a4.5 4.5 0 0 0-1.5-.2C2.333 8.5 1 10 1 11.5s.5 1.5 1.5 1.5h3.522a1.5 1.5 0 0 1-.522-1M5.5 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4"/></svg>
                            Users
                        </a>
                    </li>
                @endif
            </ul>
        @endif

        <div class="erp-sidebar-footer">
            SmartStock &middot; Group K27
        </div>
    </aside>

    {{-- Mobile Offcanvas Sidebar --}}
    <div class="offcanvas offcanvas-start erp-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom" style="border-color: rgba(234, 219, 200, 0.14) !important;">
            <span class="fw-bold text-white" id="mobileSidebarLabel">SmartStock ERP</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body px-0">
            <ul class="erp-nav">
                <li><a class="erp-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a></li>
                <li><a class="erp-nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}">Inventory</a></li>
                @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
                    <li><a class="erp-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}">Categories</a></li>
                    <li><a class="erp-nav-link {{ request()->routeIs('stock_entry.*') ? 'active' : '' }}" href="{{ route('stock_entry.index') }}">Stock Entry</a></li>
                @endif
                @if (auth()->user()->hasRole(\App\Models\Role::PRODUCTION))
                    <li><a class="erp-nav-link {{ request()->routeIs('production.*') ? 'active' : '' }}" href="{{ route('production.today') }}">Today's Quota</a></li>
                @endif
                <li><a class="erp-nav-link {{ request()->routeIs('stock_movement.*') ? 'active' : '' }}" href="{{ route('stock_movement.index') }}">Movements</a></li>
                @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
                    <li><a class="erp-nav-link {{ request()->routeIs('alerts.*') ? 'active' : '' }}" href="{{ route('alerts.index') }}">Alerts</a></li>
                @endif
                @if (auth()->user()->hasRole(\App\Models\Role::MANAGER, \App\Models\Role::WAREHOUSE))
                    <li><a class="erp-nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">Reports</a></li>
                @endif
                @if (auth()->user()->hasRole(\App\Models\Role::MANAGER))
                    <li><a class="erp-nav-link {{ request()->routeIs('production_plans.*') ? 'active' : '' }}" href="{{ route('production_plans.index') }}">Daily Quota</a></li>
                    <li><a class="erp-nav-link {{ request()->routeIs('recipes.*') ? 'active' : '' }}" href="{{ route('recipes.index') }}">Recipes</a></li>
                    <li><a class="erp-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Users</a></li>
                @endif
            </ul>
        </div>
    </div>

    {{-- Main Wrapper --}}
    <div class="erp-main-wrap">
        <header class="erp-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Toggle navigation">
                    <svg width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/></svg>
                </button>
                <h1 class="erp-topbar-title">@yield('title', 'SmartStock')</h1>
            </div>

            <div class="dropdown">
                <a class="btn erp-user-btn dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    {{ auth()->user()->name }}
                    <span class="erp-role-pill">{{ auth()->user()->role?->role_name }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}">My profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="erp-content container-fluid px-4">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            {{-- pages that show errors next to each field set @section('inline_errors', '1') to skip this summary --}}
            @if ($errors->any() && ! View::hasSection('inline_errors'))
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="text-center small py-3 border-top" style="color: var(--erp-coffee-muted); border-color: var(--erp-wheat) !important;">
            SmartStock &middot; BITU 3923 Group K27
        </footer>
    </div>
</div>
@else
<nav class="navbar navbar-dark" style="background-color: var(--erp-coffee); border-bottom: 3px solid var(--erp-terracotta);">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ url('/') }}">SmartStock</a>
    </div>
</nav>
<main class="container my-4">
    @yield('content')
</main>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
