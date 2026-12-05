<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'Password',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // E1: "Page Expired" (419) on the admin login form -> back to login with a friendly message
        $this->renderable(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 419 && $request->routeIs('login.submit')) {
                return redirect()
                    ->route('login')
                    ->withInput($request->only('UserEmail'))
                    ->withErrors(['login' => 'Your session expired. Please sign in again.']);
            }
        });
    }
}