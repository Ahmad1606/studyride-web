<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * POST /api/login (email + password, students and bus drivers).
     *
     * Checks, after a correct password: mobile role -> the tab the user
     * chose (Role) -> AccountStatus. No admin approval for students any more
     * (22 Nov 2026), so IsVerify is not checked here.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'UserEmail' => ['required', 'email'],
            'Password' => ['required'],
            // The tab on the login screen; checked before a token is made.
            'Role' => ['nullable', Rule::in(['student', 'bus_driver'])],
        ]);

        $user = User::where('UserEmail', strtolower(trim($credentials['UserEmail'])))
            ->first();

        if (!$user || !Hash::check($credentials['Password'], $user->Password)) {
            return $this->fail('The email or password is incorrect.', 401);
        }

        if (!in_array($user->UserRole, ['student', 'bus_driver'])) {
            return $this->fail('This account cannot access the mobile application.', 403);
        }

        $role = $credentials['Role'] ?? null;

        if ($role && $user->UserRole !== $role) {
            return $this->fail(
                $user->UserRole === 'bus_driver'
                    ? 'This is a bus driver account. Please use the Driver tab.'
                    : 'This is a student account. Please use the Student tab.',
                403
            );
        }

        if (!$user->isAccountActive()) {
            return $this->fail('Your account has been deactivated. Please contact the StudyRide admin.', 403);
        }

        return $this->signedIn($user, 'Login successful.');
    }

    /**
     * POST /api/login/google (students).
     *
     * 1. Google confirms the ID token (signature, expiry, made for StudyRide).
     * 2. The email must be a student email (@adab.umpsa.edu.my), unless the
     *    domain check is off or the email is a test account (.env).
     * 3. Existing student -> signed in. New email -> student account created
     *    (verified, Active, random password) and signed in. No admin approval.
     */
    public function googleLogin(Request $request)
    {
        $request->validate([
            'IdToken' => ['required', 'string'],
        ]);

        $clientId = config('app.google_client_id');

        if (!$clientId) {
            return $this->fail('Google sign-in is not set up on the server (GOOGLE_CLIENT_ID).', 500);
        }

        try {
            $google = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $request->input('IdToken'),
            ]);
        } catch (\Throwable $e) {
            return $this->fail('Unable to reach Google. Please try again.', 503);
        }

        if (!$google->ok()) {
            return $this->fail('Google sign-in failed. Please try again.', 401);
        }

        $claims = $google->json();

        $validToken = ($claims['aud'] ?? null) === $clientId
            && in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
            && (int) ($claims['exp'] ?? 0) > time()
            && in_array($claims['email_verified'] ?? false, [true, 'true'], true)
            && !empty($claims['email']);

        if (!$validToken) {
            return $this->fail('Google sign-in failed. Please try again.', 401);
        }

        $email = strtolower(trim($claims['email']));

        if (!$this->isAllowedStudentEmail($email)) {
            return $this->fail(
                'Please use your UMPSA student Google account (@' . config('app.student_email_domain') . ').',
                403
            );
        }

        $user = User::where('UserEmail', $email)->first();
        $created = false;

        if ($user) {
            if ($user->UserRole !== 'student') {
                return $this->fail(
                    $user->UserRole === 'bus_driver'
                        ? 'This Google account belongs to a bus driver. Please use the Driver tab.'
                        : 'This account cannot access the mobile application.',
                    403
                );
            }

            if (!$user->isAccountActive()) {
                return $this->fail('Your account has been deactivated. Please contact the StudyRide admin.', 403);
            }

            // The student email is the proof now: no admin approval.
            if (!$user->IsVerify) {
                $user->update(['IsVerify' => true]);
            }
        } else {
            $name = trim((string) ($claims['name'] ?? ''));

            $user = User::create([
                'UserName' => $name !== '' ? $name : Str::before($email, '@'),
                'UserEmail' => $email,
                // Never used: Google accounts sign in with Google only.
                'Password' => Hash::make(Str::random(40)),
                'UserRole' => 'student',
                'UserContact' => null,
                'IsVerify' => true,
                'AccountStatus' => 'Active',
                'UserMatricNo' => $this->matricFromEmail($email),
                'UserMatricCard' => null,
            ]);

            $created = true;
        }

        return $this->signedIn(
            $user,
            $created ? 'Welcome to StudyRide! Your account is ready.' : 'Login successful.',
            ['created' => $created]
        );
    }

    /**
     * GET /api/user (currently authenticated mobile user).
     * Deactivating already revokes tokens; this is a safety net.
     */
    public function user(Request $request)
    {
        $user = $request->user();

        if (!$user->isAccountActive()) {
            $user->tokens()->delete();

            return $this->fail('Your account has been deactivated. Please contact the StudyRide admin.', 401);
        }

        return response()->json([
            'success' => true,
            'user' => $user->toMobileArray(),
        ], 200);
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
        ], 200);
    }

    // ============================================================
    // HELPERS
    // ============================================================

    /**
     * Student domain rule (.env):
     * - STUDENT_DOMAIN_CHECK=false -> any Google account (demo).
     * - STUDENT_TEST_EMAILS -> these emails are always allowed (demo accounts).
     * - otherwise the email must end with @STUDENT_EMAIL_DOMAIN.
     */
    private function isAllowedStudentEmail(string $email): bool
    {
        if (!config('app.student_domain_check', true)) {
            return true;
        }

        if (in_array($email, config('app.student_test_emails', []), true)) {
            return true;
        }

        $domain = strtolower((string) config('app.student_email_domain', 'adab.umpsa.edu.my'));

        return Str::endsWith($email, '@' . $domain);
    }

    /**
     * "cb23096@adab.umpsa.edu.my" -> "CB23096" when the part before @ looks
     * like a matric number and is not used yet; otherwise null.
     */
    private function matricFromEmail(string $email): ?string
    {
        $local = Str::before($email, '@');

        if (!preg_match('/^[a-z]{1,4}\d{4,}$/i', $local)) {
            return null;
        }

        $matric = strtoupper($local);

        return User::where('UserMatricNo', $matric)->exists() ? null : $matric;
    }

    private function signedIn(User $user, string $message, array $extra = [])
    {
        $token = $user->createToken('studyride-mobile')->plainTextToken;

        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
            'token' => $token,
            'user' => $user->fresh()->toMobileArray(),
        ], $extra), 200);
    }

    private function fail(string $message, int $status)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}