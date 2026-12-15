<?php

namespace App\Providers;

use App\Services\AdminAlerts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One "Needs attention" list per request (Dashboard + topbar bell).
        $this->app->singleton(AdminAlerts::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Topbar bell on every admin page.
        View::composer('layouts.admin', function ($view) {
            if (Auth::check()) {
                $alerts = app(AdminAlerts::class);
                $view->with('adminAlerts', $alerts->items());
                $view->with('adminAlertTotal', $alerts->total());
            }
        });
    }
}