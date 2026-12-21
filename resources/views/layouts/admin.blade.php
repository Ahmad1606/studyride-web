<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Dashboard') - StudyRide
    </title>
    
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">


    {{-- ==========================================================
         BOOTSTRAP 5
    =========================================================== --}}

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    {{-- ==========================================================
         BOOTSTRAP ICONS
    =========================================================== --}}

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    {{-- ==========================================================
         GLOBAL ADMIN STYLES
    =========================================================== --}}

    <style>

        :root {

            --primary-color: #08BBD0;
            --secondary-color: #2C7C96;

            --dark-color: #17253A;

            --text-color: #4B5A70;
            --muted-color: #8994A5;

            --background-color: #F5F7F9;

            --sidebar-width: 260px;
            --topbar-height: 74px;

        }


        * {
            box-sizing: border-box;
        }


        body {

            margin: 0;

            background-color: var(--background-color);

            color: var(--text-color);

            font-family:
                "Segoe UI",
                -apple-system,
                BlinkMacSystemFont,
                Roboto,
                Arial,
                sans-serif;

            font-size: 15px;

            line-height: 1.5;

            -webkit-font-smoothing: antialiased;

        }


        /* ==========================================================
           SIDEBAR
        =========================================================== */

        .sidebar {

            position: fixed;

            top: 0;
            left: 0;

            width: var(--sidebar-width);

            height: 100vh;

            background-color: #FFFFFF;

            border-right: 1px solid #E7EBEF;

            z-index: 1000;

            display: flex;

            flex-direction: column;

        }


        /* ==========================================================
           SIDEBAR BRAND
        =========================================================== */

        .sidebar-brand {

            height: var(--topbar-height);

            display: flex;

            align-items: center;

            padding: 0 22px;

            border-bottom: 1px solid #EEF1F4;

            flex-shrink: 0;

        }


        .brand-logo {

            width: 42px;
            height: 42px;

            border-radius: 11px;

            background: linear-gradient(
                135deg,
                var(--primary-color),
                var(--secondary-color)
            );

            color: #FFFFFF;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 15px;

            font-weight: 700;

            flex-shrink: 0;

        }


        .brand-info {

            margin-left: 12px;

            line-height: 1.15;

        }


        .brand-name {

            color: var(--dark-color);

            font-size: 20px;

            font-weight: 700;

        }


        .brand-subtitle {

            color: var(--muted-color);

            font-size: 12px;

            margin-top: 3px;

        }


        /* ==========================================================
           SIDEBAR MENU
        =========================================================== */

        .sidebar-menu {

            flex: 1;

            padding: 22px 14px;

            overflow-y: auto;

        }


        .menu-section-title {

            color: #98A2B0;

            font-size: 12px;

            font-weight: 700;

            text-transform: uppercase;

            letter-spacing: 0.6px;

            padding: 0 12px;

            margin-bottom: 10px;

        }


        .menu-item {

            margin-bottom: 5px;

        }


        .sidebar-link {

            width: 100%;

            display: flex;

            align-items: center;

            gap: 13px;

            padding: 12px 14px;

            border-radius: 9px;

            color: #4B5A70;

            text-decoration: none;

            font-size: 15px;

            font-weight: 600;

            transition: all 0.2s ease;

        }


        .sidebar-link i {

            width: 22px;

            font-size: 19px;

            text-align: center;

            flex-shrink: 0;

        }


        .sidebar-link:hover {

            background-color: #EEF9FB;

            color: var(--primary-color);

        }


        .sidebar-link.active {

            background: linear-gradient(
                90deg,
                var(--primary-color),
                #10AEC0
            );

            color: #FFFFFF;

            box-shadow: 0 4px 10px rgba(8, 187, 208, 0.22);

        }


        /* ==========================================================
           SIDEBAR FOOTER
        =========================================================== */

        .sidebar-footer {

            padding: 16px 14px;

            border-top: 1px solid #EEF1F4;

        }


        .logout-button {

            width: 100%;

            display: flex;

            align-items: center;

            gap: 13px;

            padding: 12px 14px;

            border: none;

            border-radius: 9px;

            background-color: transparent;

            color: #DC3545;

            font-size: 15px;

            font-weight: 600;

            text-align: left;

            transition: all 0.2s ease;

        }


        .logout-button:hover {

            background-color: #FFF1F2;

        }


        .logout-button i {

            width: 22px;

            font-size: 19px;

            text-align: center;

        }


        /* ==========================================================
           MAIN CONTENT
        =========================================================== */

        .main-content {

            margin-left: var(--sidebar-width);

            min-height: 100vh;

        }


        /* ==========================================================
           TOPBAR
        =========================================================== */

        .topbar {

            position: sticky;

            top: 0;

            z-index: 900;

            height: var(--topbar-height);

            background-color: #FFFFFF;

            border-bottom: 1px solid #E7EBEF;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 32px;

        }


        .page-title {

            color: var(--dark-color);

            font-size: 22px;

            font-weight: 700;

        }


        .topbar-right {

            display: flex;

            align-items: center;

            gap: 20px;

        }


        /* ==========================================================
           NOTIFICATION
        =========================================================== */

        .notification-button {

            position: relative;

            width: 42px;
            height: 42px;

            border: none;

            border-radius: 10px;

            background-color: transparent;

            color: #5E6B7D;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 21px;

            transition: background-color 0.2s ease;

        }


        .notification-button:hover {

            background-color: #F2F5F7;

        }


        

        /* Bell badge + "Needs attention" menu */

        .notification-count {
            position: absolute;
            top: 4px;
            right: 2px;
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 9px;
            background-color: #DC3545;
            color: #FFFFFF;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 18px;
            text-align: center;
            border: 2px solid #FFFFFF;
            box-sizing: content-box;
        }

        .alert-menu {
            width: 340px;
            padding: 8px 0;
            border-radius: 12px;
            border: 1px solid #E7EBEF;
            box-shadow: 0 10px 30px rgba(23, 37, 58, 0.12);
        }

        .alert-menu-title {
            padding: 6px 16px 8px;
            color: var(--dark-color);
            font-size: 13px;
            font-weight: 700;
        }

        .alert-menu-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 16px;
            font-size: 13px;
            white-space: normal;
        }

        .alert-menu-item > i {
            color: #E18A00;
            font-size: 16px;
        }

        .alert-menu-count {
            min-width: 24px;
            padding: 1px 7px;
            border-radius: 10px;
            background: #FFF4DF;
            color: #B86E00;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
        }

        .alert-menu-empty {
            padding: 10px 16px 12px;
            color: #198754;
            font-size: 13px;
        }

        .alert-menu-footer {
            font-size: 13px;
            font-weight: 600;
            color: #08A3B5;
        }

        .admin-profile {
            cursor: pointer;
        }

        .admin-caret {
            color: var(--muted-color);
            font-size: 12px;
        }


        /* ==========================================================
           ADMIN PROFILE
        =========================================================== */

        .admin-profile {

            display: flex;

            align-items: center;

            gap: 12px;

            padding-left: 20px;

            border-left: 1px solid #E7EBEF;

        }


        .admin-info {

            text-align: right;

            line-height: 1.25;

        }


        .admin-name {

            color: var(--dark-color);

            font-size: 15px;

            font-weight: 700;

        }


        .admin-role {

            color: var(--muted-color);

            font-size: 13px;

            margin-top: 2px;

        }


        .admin-avatar {

            width: 42px;
            height: 42px;

            border-radius: 50%;

            background: linear-gradient(
                135deg,
                var(--primary-color),
                var(--secondary-color)
            );

            color: #FFFFFF;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 16px;

            font-weight: 700;

            flex-shrink: 0;

        }


        /* ==========================================================
           PAGE CONTENT
        =========================================================== */

        .page-content {

            padding: 32px;

        }


        /* ==========================================================
           RESPONSIVE
        =========================================================== */

        @media (max-width: 1199px) {

            :root {
                --sidebar-width: 230px;
            }

            .sidebar-link,
            .logout-button {
                font-size: 14px;
            }

            .page-content {
                padding: 24px;
            }

        }


        @media (max-width: 767px) {

            .sidebar {

                position: relative;

                width: 100%;

                height: auto;

                border-right: none;

            }


            .main-content {

                margin-left: 0;

            }


            .sidebar-menu {

                max-height: 420px;

            }


            .topbar {

                position: relative;

                padding: 0 16px;

            }


            .page-title {

                font-size: 19px;

            }


            .page-content {

                padding: 16px;

            }


            .admin-info {

                display: none;

            }

        }

    </style>


    {{-- Page-specific styles --}}

    @stack('styles')

</head>


<body>


    {{-- ==========================================================
         SIDEBAR
    =========================================================== --}}

    <aside class="sidebar">


        {{-- Brand --}}

        <div class="sidebar-brand">

            <div class="brand-logo">
                SR
            </div>

            <div class="brand-info">

                <div class="brand-name">
                    StudyRide
                </div>

                <div class="brand-subtitle">
                    Admin Portal
                </div>

            </div>

        </div>


        {{-- Navigation --}}

        <nav class="sidebar-menu">


            <div class="menu-section-title">
                Main Menu
            </div>


            {{-- Dashboard --}}

            <div class="menu-item">

                <a
                    href="{{ route('dashboard') }}"
                    class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                >
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>

            </div>


            {{-- Manage Users --}}

            <div class="menu-item">

                <a
                    href="{{ route('users.index') }}"
                    class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-people"></i>
                    <span>Manage Users</span>
                </a>

            </div>


            {{-- Manage Bus --}}

            <div class="menu-item">

                <a
                    href="{{ route('buses.index') }}"
                    class="sidebar-link {{ request()->routeIs('buses.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-bus-front"></i>
                    <span>Manage Bus</span>
                </a>

            </div>


            {{-- Manage Bus Schedule --}}

            <div class="menu-item">

                <a
                    href="{{ route('schedules.index') }}"
                    class="sidebar-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-calendar3"></i>
                    <span>Manage Bus Schedule</span>
                </a>

            </div>


            {{-- Manage Bus Route --}}

            <div class="menu-item">

                <a
                    href="{{ route('bus-routes.index') }}"
                    class="sidebar-link {{ request()->routeIs('bus-routes.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-signpost-2"></i>
                    <span>Manage Bus Route</span>
                </a>

            </div>


            {{-- Manage Bus Driver --}}

            <div class="menu-item">

                <a
                    href="{{ route('drivers.index') }}"
                    class="sidebar-link {{ request()->routeIs('drivers.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-person-badge"></i>
                    <span>Manage Bus Driver</span>
                </a>

            </div>


            {{-- Reports & Feedback --}}

            <div class="menu-item">

                <a
                    href="{{ route('reports-feedback.index') }}"
                    class="sidebar-link {{ request()->routeIs('reports-feedback.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-chat-left-text"></i>
                    <span>Reports & Feedback</span>
                </a>

            </div>

            {{-- Announcements --}}

            <div class="menu-item">

                <a
                    href="{{ route('announcements.index') }}"
                    class="sidebar-link {{ request()->routeIs('announcements.*') ? 'active' : '' }}"
                >
                    <i class="bi bi-megaphone"></i>
                    <span>Announcements</span>
                </a>

            </div>


        </nav>


        {{-- Logout --}}

        <div class="sidebar-footer">

            <form method="POST" action="{{ route('logout') }}">

                @csrf

                <button type="submit" class="logout-button">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Logout</span>
                </button>

            </form>

        </div>


    </aside>



    {{-- ==========================================================
         MAIN CONTENT
    =========================================================== --}}

    <main class="main-content">


        {{-- ======================================================
             TOPBAR
        ======================================================= --}}

        <header class="topbar">


            {{-- Page Title --}}

            <div class="page-title">
                @yield('page-title', 'Dashboard')
            </div>


            {{-- Topbar Right --}}

            <div class="topbar-right">


                {{-- Needs attention (same list as the Dashboard: App\Services\AdminAlerts) --}}

                @php
                    $adminAlerts     = $adminAlerts ?? [];
                    $adminAlertTotal = $adminAlertTotal ?? 0;
                @endphp

                <div class="dropdown">

                    <button type="button"
                            class="notification-button"
                            title="Needs attention"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                        <i class="bi bi-bell"></i>

                        @if($adminAlertTotal > 0)
                            <span class="notification-count">{{ $adminAlertTotal > 99 ? '99+' : $adminAlertTotal }}</span>
                        @endif

                    </button>

                    <div class="dropdown-menu dropdown-menu-end alert-menu">

                        <div class="alert-menu-title">Needs attention</div>

                        @forelse($adminAlerts as $alert)
                            <a href="{{ $alert['url'] }}" class="dropdown-item alert-menu-item">
                                <i class="bi {{ $alert['icon'] }}"></i>
                                <span class="flex-grow-1">{{ $alert['label'] }}</span>
                                <span class="alert-menu-count">{{ $alert['count'] }}</span>
                            </a>
                        @empty
                            <div class="alert-menu-empty">
                                <i class="bi bi-check-circle"></i>
                                All good. Nothing needs attention.
                            </div>
                        @endforelse

                        <div class="dropdown-divider"></div>

                        <a href="{{ route('dashboard') }}" class="dropdown-item alert-menu-footer">
                            Open Dashboard
                        </a>

                    </div>

                </div>


                {{-- Administrator Profile --}}

                <div class="dropdown">

                <div class="admin-profile"
                     role="button"
                     data-bs-toggle="dropdown"
                     aria-expanded="false"
                     title="Account">

                    <div class="admin-info">

                        <div class="admin-name">
                            PPPH Administrator
                        </div>

                        <div class="admin-role">
                            Administrator
                        </div>

                    </div>

                    <div class="admin-avatar">
                        P
                    </div>

                    <i class="bi bi-chevron-down admin-caret"></i>

                </div>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <button type="button"
                                class="dropdown-item"
                                data-bs-toggle="modal"
                                data-bs-target="#adminPasswordModal">
                            <i class="bi bi-key me-2"></i>
                            Change Password
                        </button>
                    </li>
                    <li>
                        <button type="button"
                                class="dropdown-item"
                                data-bs-toggle="modal"
                                data-bs-target="#adminUsernameModal">
                            <i class="bi bi-person-badge me-2"></i>
                            Change Username
                        </button>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>
                                Logout
                            </button>
                        </form>
                    </li>
                </ul>

                </div>


            </div>


        </header>



        {{-- ======================================================
             PAGE CONTENT
        ======================================================= --}}

        <div class="page-content">

            @yield('content')

        </div>


    </main>


    {{-- ==========================================================
         BOOTSTRAP JAVASCRIPT
    =========================================================== --}}

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


    {{-- ==========================================================
         CHANGE MY PASSWORD (administrator)
    =========================================================== --}}

    <div class="modal fade" id="adminPasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.password.update') }}" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Current password</label>
                        <input type="password"
                               name="CurrentPassword"
                               class="form-control @error('CurrentPassword', 'adminPassword') is-invalid @enderror"
                               required
                               autocomplete="current-password">
                        @error('CurrentPassword', 'adminPassword')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New password</label>
                        <input type="password"
                               name="NewPassword"
                               class="form-control @error('NewPassword', 'adminPassword') is-invalid @enderror"
                               minlength="8"
                               required
                               autocomplete="new-password">
                        @error('NewPassword', 'adminPassword')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">At least 8 characters.</div>
                    </div>

                    <div>
                        <label class="form-label">Confirm new password</label>
                        <input type="password"
                               name="NewPassword_confirmation"
                               class="form-control"
                               minlength="8"
                               required
                               autocomplete="new-password">
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    @if($errors->adminPassword->any())
        <script>
            // Validation failed: show the form again with the message.
            new bootstrap.Modal(document.getElementById('adminPasswordModal')).show();
        </script>
    @endif

    

    {{-- ==========================================================
         CHANGE MY USERNAME (administrator, used at handover)
    =========================================================== --}}

    <div class="modal fade" id="adminUsernameModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.username.update') }}" class="modal-content">
                @csrf
                @method('PUT')

                <div class="modal-header">
                    <h5 class="modal-title">Change Username</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Current username</label>
                        <input type="text"
                               class="form-control"
                               value="{{ Auth::user()->UserName }}"
                               disabled>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New username</label>
                        <input type="text"
                               name="NewUsername"
                               value="{{ old('NewUsername') }}"
                               class="form-control @error('NewUsername', 'adminUsername') is-invalid @enderror"
                               minlength="3"
                               maxlength="30"
                               pattern="[A-Za-z0-9._\-]+"
                               required
                               autocomplete="username">
                        @error('NewUsername', 'adminUsername')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">3 to 30 characters: letters, numbers, dot, underscore or dash. No spaces.</div>
                    </div>

                    <div>
                        <label class="form-label">Current password</label>
                        <input type="password"
                               name="UsernamePassword"
                               class="form-control @error('UsernamePassword', 'adminUsername') is-invalid @enderror"
                               required
                               autocomplete="current-password">
                        @error('UsernamePassword', 'adminUsername')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Username</button>
                </div>
            </form>
        </div>
    </div>

    @if($errors->adminUsername->any())
        <script>
            // Validation failed: show the form again with the message.
            new bootstrap.Modal(document.getElementById('adminUsernameModal')).show();
        </script>
    @endif


    {{-- Page-specific scripts --}}

    @stack('scripts')


</body>

</html>