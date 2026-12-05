<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check whether the user is logged in
        if (!Auth::check()) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'UserEmail' => 'Please login to access the admin panel.',
                ]);
        }

        // Check whether the logged-in user is an administrator
        if (Auth::user()->UserRole !== 'administrator') {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'UserEmail' => 'You do not have administrator access.',
                ]);
        }

        // Continue to the requested page
        $response = $next($request);

        // Prevent browser from caching protected admin pages
        $response->headers->set(
            'Cache-Control',
            'no-store, no-cache, must-revalidate, max-age=0'
        );

        $response->headers->set(
            'Pragma',
            'no-cache'
        );

        $response->headers->set(
            'Expires',
            '0'
        );

        return $response;
    }
}