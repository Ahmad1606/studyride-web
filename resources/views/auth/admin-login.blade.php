<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title>Sign In · StudyRide Admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --sr-primary: #08BBD0;
            --sr-secondary: #2C7C96;
            --sr-dark: #17253A;
            --sr-dark-2: #1E3A56;
            --sr-text: #4B5A70;
            --sr-muted: #8994A5;
            --sr-bg: #F5F7F9;
            --sr-border: #D9E0E7;
            --sr-danger: #DC3545;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif;
            font-size: 15px;
            color: var(--sr-text);
            background: var(--sr-bg);
        }

        .lg-page {
            min-height: 100vh;
            display: flex;
        }

        /* ---------- Brand panel (left) ---------- */
        .lg-brand {
            flex: 0 0 46%;
            position: relative;
            overflow: hidden;
            color: #ffffff;
            background: linear-gradient(160deg, var(--sr-dark) 0%, var(--sr-dark-2) 60%, #1F5470 100%);
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 40px;
        }

        .lg-brand::before,
        .lg-brand::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
        }

        .lg-brand::before {
            width: 460px;
            height: 460px;
            top: -160px;
            right: -170px;
            background: radial-gradient(circle, rgba(8, 187, 208, 0.28) 0%, rgba(8, 187, 208, 0) 70%);
        }

        .lg-brand::after {
            width: 380px;
            height: 380px;
            bottom: -170px;
            left: -120px;
            background: radial-gradient(circle, rgba(44, 124, 150, 0.35) 0%, rgba(44, 124, 150, 0) 70%);
        }

        .lg-brand > * {
            position: relative;
            z-index: 1;
        }

        .lg-logo {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .lg-logo-mark {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--sr-primary), var(--sr-secondary));
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(8, 187, 208, 0.35);
            flex-shrink: 0;
        }

        .lg-logo-name {
            font-size: 22px;
            font-weight: 700;
            line-height: 1.15;
        }

        .lg-logo-sub {
            font-size: 13.5px;
            color: rgba(255, 255, 255, 0.65);
        }

        .lg-brand-body h2 {
            font-size: 34px;
            font-weight: 700;
            line-height: 1.25;
            max-width: 460px;
            margin-bottom: 14px;
        }

        .lg-brand-body h2 span {
            color: var(--sr-primary);
        }

        .lg-brand-body > p {
            font-size: 16px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.72);
            max-width: 430px;
            margin-bottom: 34px;
        }

        .lg-features {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .lg-feature {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .lg-feature-icon {
            flex: 0 0 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(8, 187, 208, 0.14);
            border: 1px solid rgba(8, 187, 208, 0.30);
            color: var(--sr-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .lg-feature strong {
            display: block;
            font-size: 15.5px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .lg-feature span {
            font-size: 14px;
            line-height: 1.5;
            color: rgba(255, 255, 255, 0.62);
        }

        .lg-brand-foot {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.50);
        }

        /* ---------- Form panel (right) ---------- */
        .lg-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }

        .lg-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 20px;
            padding: 40px 40px 30px;
            box-shadow: 0 12px 40px rgba(23, 37, 58, 0.08);
        }

        .lg-mobile-brand {
            display: none;
            align-items: center;
            gap: 12px;
            margin-bottom: 26px;
        }

        .lg-mobile-brand .lg-logo-name {
            color: var(--sr-dark);
            font-size: 20px;
        }

        .lg-mobile-brand .lg-logo-sub {
            color: var(--sr-muted);
        }

        .lg-mobile-brand .lg-logo-mark {
            width: 44px;
            height: 44px;
            font-size: 17px;
            border-radius: 12px;
        }

        .lg-head h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--sr-dark);
            margin-bottom: 6px;
        }

        .lg-head p {
            font-size: 15px;
            color: var(--sr-muted);
            margin-bottom: 28px;
        }

        /* Alerts */
        .lg-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 22px;
        }

        .lg-alert i {
            font-size: 18px;
            line-height: 1.2;
            flex-shrink: 0;
        }

        .lg-alert-error {
            background: #FDECEE;
            color: #B42318;
            border: 1px solid #F8C9CF;
        }

        .lg-alert-success {
            background: #E9F8EF;
            color: #1E7A45;
            border: 1px solid #C3EBD2;
        }

        .lg-alert-warning {
            background: #FFF6E5;
            color: #9A5B00;
            border: 1px solid #FBE0A6;
        }

        /* Fields */
        .lg-field {
            margin-bottom: 20px;
        }

        .lg-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--sr-dark);
            margin-bottom: 8px;
        }

        .lg-input-wrap {
            position: relative;
        }

        .lg-input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: var(--sr-muted);
            pointer-events: none;
            transition: color 0.15s;
        }

        .lg-input {
            width: 100%;
            height: 48px;
            border: 1.5px solid var(--sr-border);
            border-radius: 12px;
            background: #ffffff;
            padding: 0 48px 0 46px;
            font-family: inherit;
            font-size: 15px;
            color: var(--sr-dark);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .lg-input::placeholder {
            color: #A5B0BE;
        }

        .lg-input:focus {
            border-color: var(--sr-primary);
            box-shadow: 0 0 0 4px rgba(8, 187, 208, 0.15);
        }

        .lg-input-wrap:focus-within .lg-input-icon {
            color: var(--sr-primary);
        }

        .lg-input.is-invalid {
            border-color: var(--sr-danger);
        }

        .lg-input.is-invalid:focus {
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.12);
        }

        .lg-toggle {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 38px;
            height: 38px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: var(--sr-muted);
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .lg-toggle:hover {
            background: var(--sr-bg);
            color: var(--sr-secondary);
        }

        .lg-toggle:focus-visible {
            outline: 2px solid var(--sr-primary);
            outline-offset: 1px;
        }

        .lg-error {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 7px;
            font-size: 13px;
            color: var(--sr-danger);
        }

        .lg-caps {
            display: none;
            align-items: center;
            gap: 6px;
            margin-top: 7px;
            font-size: 13px;
            color: #9A5B00;
        }

        .lg-caps.show {
            display: flex;
        }

        /* Remember row */
        .lg-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 2px 0 24px;
        }

        .lg-check {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            font-size: 14px;
            color: var(--sr-text);
            cursor: pointer;
            user-select: none;
        }

        .lg-check input {
            width: 18px;
            height: 18px;
            accent-color: var(--sr-primary);
            cursor: pointer;
        }

        .lg-secure {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--sr-muted);
        }

        .lg-secure i {
            color: var(--sr-secondary);
        }

        /* Button */
        .lg-btn {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(90deg, var(--sr-primary), var(--sr-secondary));
            color: #ffffff;
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(8, 187, 208, 0.28);
            transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
        }

        .lg-btn:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(8, 187, 208, 0.36);
        }

        .lg-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            box-shadow: none;
        }

        .lg-btn i {
            font-size: 18px;
        }

        .lg-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.45);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: lg-spin 0.7s linear infinite;
        }

        .lg-btn.is-loading .lg-spinner {
            display: inline-block;
        }

        .lg-btn.is-loading .lg-btn-icon {
            display: none;
        }

        @keyframes lg-spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Help + footer */
        .lg-help {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #EDF1F5;
            font-size: 13.5px;
            line-height: 1.5;
            color: var(--sr-muted);
        }

        .lg-help i {
            font-size: 17px;
            color: var(--sr-secondary);
            flex-shrink: 0;
        }

        .lg-foot {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
            color: var(--sr-muted);
        }

        /* Responsive */
        @media (max-width: 991.98px) {
            .lg-brand {
                display: none;
            }

            .lg-mobile-brand {
                display: flex;
            }
        }

        @media (max-width: 480px) {
            .lg-main {
                padding: 20px 14px;
            }

            .lg-card {
                padding: 30px 22px 24px;
                border-radius: 16px;
            }

            .lg-head h1 {
                font-size: 24px;
            }

            .lg-row {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>
@php
    $lockout = (int) session('lockout_seconds', 0);
    $loginError = $errors->first('login');
@endphp

<div class="lg-page">

    <!-- Brand panel -->
    <aside class="lg-brand">
        <div class="lg-logo">
            <div class="lg-logo-mark">SR</div>
            <div>
                <div class="lg-logo-name">StudyRide</div>
                <div class="lg-logo-sub">Admin Portal · PPPH UMPSA</div>
            </div>
        </div>

        <div class="lg-brand-body">
            <h2>Run the UMPSA shuttle <span>from one place.</span></h2>
            <p>Smart Transportation Management System for UMPSA Pekan and Paya Besar shuttle services.</p>

            <ul class="lg-features">
                <li class="lg-feature">
                    <div class="lg-feature-icon"><i class="bi bi-geo-alt"></i></div>
                    <div>
                        <strong>Live bus tracking</strong>
                        <span>See every running trip, its driver, passengers and GPS status.</span>
                    </div>
                </li>
                <li class="lg-feature">
                    <div class="lg-feature-icon"><i class="bi bi-calendar-week"></i></div>
                    <div>
                        <strong>Schedules &amp; routes</strong>
                        <span>Plan timetables, bus stops and driver assignments.</span>
                    </div>
                </li>
                <li class="lg-feature">
                    <div class="lg-feature-icon"><i class="bi bi-bar-chart-line"></i></div>
                    <div>
                        <strong>Trip reports &amp; feedback</strong>
                        <span>Boardings, ratings and issue reports, ready to print or export.</span>
                    </div>
                </li>
            </ul>
        </div>

        <div class="lg-brand-foot">
            &copy; {{ now()->year }} StudyRide · Universiti Malaysia Pahang Al-Sultan Abdullah
        </div>
    </aside>

    <!-- Form panel -->
    <main class="lg-main">
        <div class="lg-card">

            <!-- Brand for small screens -->
            <div class="lg-mobile-brand">
                <div class="lg-logo-mark">SR</div>
                <div>
                    <div class="lg-logo-name">StudyRide</div>
                    <div class="lg-logo-sub">Admin Portal · JPPH UMPSA</div>
                </div>
            </div>

            <div class="lg-head">
                <h1>Welcome back</h1>
                <p>Sign in to the StudyRide admin portal.</p>
            </div>

            @if (session('success'))
                <div class="lg-alert lg-alert-success" role="status">
                    <i class="bi bi-check-circle"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($lockout > 0)
                <div class="lg-alert lg-alert-warning" id="lockoutAlert" role="alert">
                    <i class="bi bi-hourglass-split"></i>
                    <div>
                        Too many sign-in attempts. Please try again in
                        <strong id="lockoutSeconds">{{ $lockout }}</strong> seconds.
                    </div>
                </div>
            @elseif ($loginError)
                <div class="lg-alert lg-alert-error" role="alert">
                    <i class="bi bi-exclamation-circle"></i>
                    <div>{{ $loginError }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" id="loginForm" novalidate>
                @csrf

                                <!-- Username -->
                <div class="lg-field">
                    <label class="lg-label" for="Username">Username</label>

                    <div class="lg-input-wrap">
                        <i class="bi bi-person lg-input-icon"></i>

                        <input
                            type="text"
                            id="Username"
                            name="Username"
                            class="lg-input @error('Username') is-invalid @enderror"
                            value="{{ old('Username') }}"
                            placeholder="Enter your username"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            maxlength="255"
                            required
                            @error('Username') aria-invalid="true" aria-describedby="usernameError" @enderror
                            {{ old('Username') ? '' : 'autofocus' }}
                        >
                    </div>

                    @error('Username')
                        <div class="lg-error" id="usernameError">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror
                </div>

                <!-- Password -->
                <div class="lg-field">
                    <label class="lg-label" for="Password">Password</label>

                    <div class="lg-input-wrap">
                        <i class="bi bi-lock lg-input-icon"></i>

                        <input
                            type="password"
                            id="Password"
                            name="Password"
                            class="lg-input @error('Password') is-invalid @enderror"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                            @error('Password') aria-invalid="true" aria-describedby="passwordError" @enderror
                            {{ old('Username') ? 'autofocus' : '' }}
                        >

                        <button
                            type="button"
                            class="lg-toggle"
                            id="passwordToggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <i class="bi bi-eye" id="passwordToggleIcon"></i>
                        </button>
                    </div>

                    @error('Password')
                        <div class="lg-error" id="passwordError">
                            <i class="bi bi-exclamation-circle"></i> {{ $message }}
                        </div>
                    @enderror

                    <div class="lg-caps" id="capsWarning">
                        <i class="bi bi-capslock-fill"></i> Caps Lock is on
                    </div>
                </div>

                <!-- Remember + note -->
                <div class="lg-row">
                    @if ($canRemember)
                        <label class="lg-check">
                            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            Keep me signed in
                        </label>
                    @else
                        <span></span>
                    @endif

                    <span class="lg-secure">
                        <i class="bi bi-shield-lock"></i> Administrators only
                    </span>
                </div>

                <!-- Sign In -->
                <button type="submit" class="lg-btn" id="loginButton" {{ $lockout > 0 ? 'disabled' : '' }}>
                    <span class="lg-spinner"></span>
                    <i class="bi bi-box-arrow-in-right lg-btn-icon"></i>
                    <span id="loginButtonText">Sign In</span>
                </button>
            </form>

            <!-- F1: forgot password note -->
            {{-- <div class="lg-help">
                <i class="bi bi-info-circle"></i>
                <div>Forgot your password? Contact the system administrator to reset it.</div>
            </div> --}}

            <div class="lg-foot">
                &copy; {{ now()->year }} StudyRide · JPPH UMPSA
            </div>
        </div>
    </main>

</div>

<script>
    (function () {
        const form = document.getElementById('loginForm');
        const button = document.getElementById('loginButton');
        const buttonText = document.getElementById('loginButtonText');
        const password = document.getElementById('Password');
        const toggle = document.getElementById('passwordToggle');
        const toggleIcon = document.getElementById('passwordToggleIcon');
        const capsWarning = document.getElementById('capsWarning');

        // Show / hide password
        toggle.addEventListener('click', function () {
            const show = password.type === 'password';

            password.type = show ? 'text' : 'password';
            toggleIcon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
            password.focus();
        });

        // Caps Lock warning
        function checkCaps(event) {
            if (typeof event.getModifierState === 'function') {
                capsWarning.classList.toggle('show', event.getModifierState('CapsLock'));
            }
        }

        password.addEventListener('keydown', checkCaps);
        password.addEventListener('keyup', checkCaps);
        password.addEventListener('blur', function () {
            capsWarning.classList.remove('show');
        });

        // Loading state, no double submit
        form.addEventListener('submit', function (event) {
            if (button.disabled) {
                event.preventDefault();
                return;
            }

            button.disabled = true;
            button.classList.add('is-loading');
            buttonText.textContent = 'Signing in...';
        });

        // Reset the button if the page comes back from the browser cache (Back button)
        window.addEventListener('pageshow', function (event) {
            if (event.persisted && seconds <= 0) {
                button.disabled = false;
                button.classList.remove('is-loading');
                buttonText.textContent = 'Sign In';
            }
        });

        // C1: lockout countdown
        let seconds = {{ $lockout }};

        if (seconds > 0) {
            const secondsEl = document.getElementById('lockoutSeconds');
            const alertEl = document.getElementById('lockoutAlert');

            const timer = setInterval(function () {
                seconds--;

                if (seconds > 0) {
                    secondsEl.textContent = seconds;
                    return;
                }

                clearInterval(timer);
                alertEl.className = 'lg-alert lg-alert-success';
                alertEl.innerHTML = '<i class="bi bi-check-circle"></i><div>You can sign in again now.</div>';
                button.disabled = false;
            }, 1000);
        }
    })();
</script>

</body>
</html>