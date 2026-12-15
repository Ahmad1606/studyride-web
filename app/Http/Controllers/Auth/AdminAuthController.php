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
     * Show admin login page.
     */
    public function showLogin()
    {
        return view('auth.admin-login', [
            'canRemember' => $this->canRemember(),
        ]);
    }

    /**
     * Handle admin login.
     */
    public function login(Request $request)
    {
        // Clean the email before validating: trim spaces, lowercase
        $request->merge([
            'UserEmail' => Str::lower(trim((string) $request->input('UserEmail'))),
        ]);

        $credentials = $request->validate([
            'UserEmail' => ['required', 'email', 'max:255'],
            'Password' => ['required', 'string'],
        ], [
            'UserEmail.required' => 'Please enter your email address.',
            'UserEmail.email' => 'Please enter a valid email address.',
            'Password.required' => 'Please enter your password.',
        ]);

        $key = $this->throttleKey($request);

        // C1: already locked out
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->lockedOut($key);
        }

        $user = User::where('UserEmail', $credentials['UserEmail'])->first();

        // Wrong email or wrong password: one general message
        if (! $user || ! Hash::check($credentials['Password'], $user->getAuthPassword())) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                return $this->lockedOut($key);
            }

            $left = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            $message = 'The email or password is incorrect.';

            if ($left <= 2) {
                $message .= ' ' . $left . ' ' . Str::plural('attempt', $left) . ' left before a short lockout.';
            }

            return $this->failed($message);
        }

        // Password is correct from here on
        RateLimiter::clear($key);

        // D1: clear messages only after a correct password
        if ($user->UserRole !== 'administrator') {
            return $this->failed('This portal is for administrators. Please use the StudyRide mobile app.');
        }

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
            ->with('success', 'Welcome back, ' . $user->UserName . '!');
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

        // Keep this browser signed in, sign out other browsers.
        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }

    /**
     * Back to the login page with a message in the "login" error key.
     */
    private function failed(string $message)
    {
        return back()
            ->withErrors(['login' => $message])
            ->onlyInput('UserEmail', 'remember');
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
            ->onlyInput('UserEmail', 'remember');
    }

    /**
     * One limiter per email + IP address.
     */
    private function throttleKey(Request $request): string
    {
        return 'admin-login|' . Str::transliterate(Str::lower((string) $request->input('UserEmail'))) . '|' . $request->ip();
    }

    /**
     * "Keep me signed in" needs users.remember_token.
     */
    private function canRemember(): bool
    {
        return Schema::hasColumn('users', 'remember_token');
    }
}