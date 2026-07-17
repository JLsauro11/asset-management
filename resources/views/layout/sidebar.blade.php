<div id="sidebar" class="active">
    <div class="sidebar-wrapper active">
        <div class="sidebar-header">

            <div class="logo">

                <a href="{{ url('/dashboard') }}">

                    <img src="{{ asset('assets/images/rs8-logo.png') }}"
                         class="rs8-sidebar-logo"
                         alt="RS8 Logo">

                </a>

            </div>

            <div class="toggler">
                <a href="#" class="sidebar-hide d-xl-none d-block">
                    <i class="bi bi-x bi-middle"></i>
                </a>
            </div>

        </div>

        <div class="sidebar-menu">
            <ul class="menu">

                <!-- Main Menu -->
                <li class="sidebar-title text-uppercase fw-bold">Main Menu</li>

                <li class="sidebar-item {{ request()->is('/') || request()->is('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard.index') }}" class="sidebar-link">
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <!-- Asset Management -->
                <li class="sidebar-title text-uppercase fw-bold">Manage Assets</li>

                <li class="sidebar-item {{ request()->is('assets') || request()->is('assets/*') ? 'active' : '' }}">
                    <a href="{{ route('assets.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-desktop"></i>
                        <span>Asset List</span>
                    </a>
                </li>

                <li class="sidebar-item {{ request()->is('categories') || request()->is('categories/*') ? 'active' : '' }}">
                    <a href="{{ route('categories.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-layer-group"></i>
                        <span>Asset Categories</span>
                    </a>
                </li>

                <li class="sidebar-item {{ request()->is('branches') || request()->is('branches/*') ? 'active' : '' }}">
                    <a href="{{ route('branches.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-building"></i>
                        <span>Branches</span>
                    </a>
                </li>

                <li class="sidebar-item {{ request()->is('departments') || request()->is('departments/*') ? 'active' : '' }}">
                    <a href="{{ route('departments.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-building-user"></i>
                        <span>Departments</span>
                    </a>
                </li>

                <li class="sidebar-item {{ request()->is('positions') || request()->is('positions/*') ? 'active' : '' }}">
                    <a href="{{ route('positions.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-briefcase"></i>
                        <span>Positions</span>
                    </a>
                </li>

                <li class="sidebar-item {{ request()->is('employees') || request()->is('employees/*') ? 'active' : '' }}">
                    <a href="{{ route('employees.index') }}" class="sidebar-link">
                        <i class="fa-solid fa-users"></i>
                        <span>Employees</span>
                    </a>
                </li>

            </ul>
        </div>

        <button class="sidebar-toggler btn x">
            <i data-feather="x"></i>
        </button>
    </div>
</div>