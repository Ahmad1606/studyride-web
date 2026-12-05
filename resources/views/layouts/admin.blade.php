<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Dashboard') - StudyRide
    </title>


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


        .notification-dot {

            position: absolute;

            top: 9px;

            right: 9px;

            width: 9px;
            height: 9px;

            background-color: #DC3545;

            border: 2px solid #FFFFFF;

            border-radius: 50%;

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


                {{-- Notification --}}

                <button type="button" class="notification-button" title="Notifications">

                    <i class="bi bi-bell"></i>

                    @if(isset($pendingStudentVerification) && $pendingStudentVerification > 0)
                        <span class="notification-dot"></span>
                    @endif

                </button>


                {{-- Administrator Profile --}}

                <div class="admin-profile">

                    <div class="admin-info">

                        <div class="admin-name">
                            {{ Auth::user()->UserName }}
                        </div>

                        <div class="admin-role">
                            Administrator
                        </div>

                    </div>

                    <div class="admin-avatar">
                        {{ strtoupper(substr(Auth::user()->UserName, 0, 1)) }}
                    </div>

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


    {{-- Page-specific scripts --}}

    @stack('scripts')


</body>

</html>