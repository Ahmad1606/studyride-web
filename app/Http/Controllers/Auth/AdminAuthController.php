<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminAuthController extends Controller
{
    /**
     * Failed attempts allowed before a short lockout (C1).
     */
    const MAX_ATTEMPTS = 5;

    /**
     * Lockout window in seconds (C1).
     */
    const LOCKOUT_SECONDS = 60;

    /**
     * Admin username: letters, numbers, dot, underscore, dash.
     */
    const USERNAME_RULE = 'regex:/^[A-Za-z0-9._-]+$/';

    /**
     * Show admin login page.
     */
    public function showLogin()
    {
        return view('auth.admin-login', [
            'canRemember' => $this->canRemember(),
        ]);
    }

    /**
     * Handle admin login (username + password).
     * The account is shared by whoever is the PPPH admin, so it is
     * identified by a username, not a personal email.
     */
    public function login(Request $request)
    {
        $request->merge([
            'Username' => trim((string) $request->input('Username')),
        ]);

        $credentials = $request->validate([
            'Username' => ['required', 'string', 'max:255'],
            'Password' => ['required', 'string'],
        ], [
            'Username.required' => 'Please enter your username.',
            'Password.required' => 'Please enter your password.',
        ]);

        $key = $this->throttleKey($request);

        // C1: already locked out
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->lockedOut($key);
        }

        // Only administrator accounts can sign in here, so a student or
        // driver with the same name never matches. (Case-insensitive.)
        $user = User::where('UserRole', 'administrator')
            ->where('UserName', $credentials['Username'])
            ->first();

        // Wrong username or wrong password: one general message
        if (! $user || ! Hash::check($credentials['Password'], $user->getAuthPassword())) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                return $this->lockedOut($key);
            }

            $left = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            $message = 'The username or password is incorrect.';

            if ($left <= 2) {
                $message .= ' ' . $left . ' ' . Str::plural('attempt', $left) . ' left before a short lockout.';
            }

            return $this->failed($message);
        }

        // Password is correct from here on
        RateLimiter::clear($key);

        if ($user->AccountStatus === 'Inactive') {
            return $this->failed('This account has been deactivated. Please contact the system administrator.');
        }

        if (! $user->IsVerify) {
            return $this->failed('This account is not verified yet. Please contact the system administrator.');
        }

        // B1: keep me signed in (only if users.remember_token exists)
        $remember = $this->canRemember() && $request->boolean('remember');

        Auth::login($user, $remember);

        // Prevent session fixation
        $request->session()->regenerate();

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Welcome back, PPPH Administrator!');
    }

    /**
     * Logout administrator.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        // Completely invalidate the current session
        $request->session()->invalidate();

        // Generate a new CSRF token
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'You have been logged out successfully.');
    }

    /**
     * Change the signed-in administrator's own password
     * (topbar profile menu > Change Password).
     */
    public function updatePassword(Request $request)
    {
        $admin = Auth::user();

        $validated = $request->validateWithBag('adminPassword', [
            'CurrentPassword' => ['required', 'string'],
            'NewPassword' => ['required', 'string', 'min:8', 'confirmed', 'different:CurrentPassword'],
        ], [
            'NewPassword.different' => 'The new password must be different from the current one.',
        ], [
            'CurrentPassword' => 'current password',
            'NewPassword' => 'new password',
        ]);

        if (! Hash::check($validated['CurrentPassword'], $admin->getAuthPassword())) {
            return back()
                ->withErrors(['CurrentPassword' => 'The current password is incorrect.'], 'adminPassword');
        }

        $admin->Password = Hash::make($validated['NewPassword']);
        $admin->save();

        // New session ID for this browser. Other signed-in browsers stay
        // signed in until their session expires (SESSION_LIFETIME).
        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }

    /**
     * Change the signed-in administrator's username
     * (topbar profile menu > Change Username). Used at handover.
     */
    public function updateUsername(Request $request)
    {
        $admin = Auth::user();

        $request->merge([
            'NewUsername' => trim((string) $request->input('NewUsername')),
        ]);

        $validated = $request->validateWithBag('adminUsername', [
            'NewUsername' => [
                'required',
                'string',
                'min:3',
                'max:30',
                self::USERNAME_RULE,
                // Unique among administrators only
                Rule::unique('users', 'UserName')
                    ->where('UserRole', 'administrator')
                    ->ignore($admin->UserID, 'UserID'),
            ],
            'UsernamePassword' => ['required', 'string'],
        ], [
            'NewUsername.regex' => 'Use letters, numbers, dot (.), underscore (_) or dash (-) only, no spaces.',
            'NewUsername.unique' => 'This username is already used by another administrator.',
        ], [
            'NewUsername' => 'new username',
            'UsernamePassword' => 'current password',
        ]);

        if (! Hash::check($validated['UsernamePassword'], $admin->getAuthPassword())) {
            return back()
                ->withErrors(['UsernamePassword' => 'The current password is incorrect.'], 'adminUsername')
                ->withInput($request->only('NewUsername'));
        }

        $admin->UserName = $validated['NewUsername'];
        $admin->save();

        return back()->with('success', 'Your username is now "' . $admin->UserName . '". Use it the next time you sign in.');
    }

    /**
     * Back to the login page with a message in the "login" error key.
     */
    private function failed(string $message)
    {
        return back()
            ->withErrors(['login' => $message])
            ->onlyInput('Username', 'remember');
    }

    /**
     * Back to the login page with the lockout countdown.
     */
    private function lockedOut(string $key)
    {
        $seconds = RateLimiter::availableIn($key);

        return back()
            ->withErrors([
                'login' => 'Too many sign-in attempts. Please try again in ' . $seconds . ' seconds.',
            ])
            ->with('lockout_seconds', $seconds)
            ->onlyInput('Username', 'remember');
    }

    /**
     * One limiter per username + IP address.
     */
    private function throttleKey(Request $request): string
    {
        return 'admin-login|' . Str::transliterate(Str::lower((string) $request->input('Username'))) . '|' . $request->ip();
    }

    /**
     * "Keep me signed in" needs users.remember_token.
     */
    private function canRemember(): bool
    {
        return Schema::hasColumn('users', 'remember_token');
    }
}