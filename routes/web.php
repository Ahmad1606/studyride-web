<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BusController;
use App\Http\Controllers\BusScheduleController;
use App\Http\Controllers\BusScheduleImportController;
use App\Http\Controllers\BusRouteController;
use App\Http\Controllers\BusDriverController;
use App\Http\Controllers\ReportFeedbackController;
use App\Http\Controllers\TripReportController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\TripController;


/*
|--------------------------------------------------------------------------
| StudyRide Web Application
|--------------------------------------------------------------------------
| Web application is exclusively for administrators.
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Base URL
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');

});


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/login', [
    AdminAuthController::class,
    'showLogin'
])->name('login');

Route::post('/login', [
    AdminAuthController::class,
    'login'
])->name('login.submit');


/*
|--------------------------------------------------------------------------
| Protected Administrator Routes
|--------------------------------------------------------------------------
*/

Route::middleware('admin')->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [
        DashboardController::class,
        'index'
    ])->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Manage Users
    |--------------------------------------------------------------------------
    */

  
    Route::get('/users', [UserController::class, 'index'])
        ->name('users.index');

    Route::get('/users/{id}', [UserController::class, 'show'])
        ->name('users.show');

    

    Route::post('/users/{id}/activate', [UserController::class, 'activate'])
        ->name('users.activate');

    Route::post('/users/{id}/deactivate', [UserController::class, 'deactivate'])
        ->name('users.deactivate');

    // Forgot password: admin sets a new one (students and bus drivers)
    Route::post('/users/{id}/password', [UserController::class, 'resetPassword'])
        ->name('users.password.reset');

    Route::delete('/users/{id}', [UserController::class, 'destroy'])
        ->name('users.destroy');

    Route::post('/users/drivers', [UserController::class, 'storeDriver'])
        ->name('users.drivers.store');


    /*
    |--------------------------------------------------------------------------
    | Manage Bus
    |--------------------------------------------------------------------------
    */
    Route::resource('buses', BusController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    Route::post('/buses/{id}/activate', [BusController::class, 'activate'])
        ->name('buses.activate');

    Route::post('/buses/{id}/deactivate', [BusController::class, 'deactivate'])
        ->name('buses.deactivate');


    /*
    |--------------------------------------------------------------------------
    | Manage Bus Schedule
    |--------------------------------------------------------------------------
    */

    // Import from Excel (must stay above the resource route)
    Route::get('/schedules/import/template', [BusScheduleImportController::class, 'template'])
        ->name('schedules.import.template');

    Route::post('/schedules/import', [BusScheduleImportController::class, 'preview'])
        ->name('schedules.import.preview');

    Route::get('/schedules/import', [BusScheduleImportController::class, 'show'])
        ->name('schedules.import.show');

    Route::post('/schedules/import/confirm', [BusScheduleImportController::class, 'confirm'])
        ->name('schedules.import.confirm');

    Route::delete('/schedules/import', [BusScheduleImportController::class, 'cancel'])
        ->name('schedules.import.cancel');

    Route::resource('schedules', BusScheduleController::class)
        ->only(['index', 'store', 'update', 'destroy']);


   
    /*
    |--------------------------------------------------------------------------
    | Manage Bus Route
    |--------------------------------------------------------------------------
    */

    Route::get('/bus-routes', [BusRouteController::class, 'index'])
        ->name('bus-routes.index');

    Route::get('/bus-routes/search-location', [BusRouteController::class, 'searchLocation'])
        ->name('bus-routes.search-location');

    // Stops
    Route::post('/bus-routes/routes', [BusRouteController::class, 'storeRoute'])
        ->name('bus-routes.routes.store');

    Route::put('/bus-routes/routes/{id}', [BusRouteController::class, 'updateRoute'])
        ->name('bus-routes.routes.update');

    Route::delete('/bus-routes/routes/{id}', [BusRouteController::class, 'destroyRoute'])
        ->name('bus-routes.routes.destroy');

    // Schedule routes (ordered stops)
    Route::put('/bus-routes/schedules/{id}/stops', [BusRouteController::class, 'saveStops'])
        ->name('bus-routes.stops.save');

    Route::post('/bus-routes/apply', [BusRouteController::class, 'applyRoute'])
        ->name('bus-routes.apply');


    /*
    |--------------------------------------------------------------------------
    | Manage Bus Driver
    |--------------------------------------------------------------------------
    */

    Route::resource('drivers', BusDriverController::class)
        ->only(['index', 'destroy']);

    Route::post('/drivers/{id}/activate', [BusDriverController::class, 'activate'])
        ->name('drivers.activate');

    Route::post('/drivers/{id}/deactivate', [BusDriverController::class, 'deactivate'])
        ->name('drivers.deactivate');

    // Schedule assignments (the plan)
    Route::post('/drivers/{id}/schedule', [BusDriverController::class, 'assignSchedule'])
        ->name('drivers.schedule.assign');

    Route::delete('/drivers/{id}/schedule', [BusDriverController::class, 'removeSchedule'])
        ->name('drivers.schedule.remove');


    /*
    |--------------------------------------------------------------------------
    | Reports & Feedback
    |--------------------------------------------------------------------------
    */

        Route::get('/reports-feedback/trips', [TripReportController::class, 'index'])
        ->name('reports-feedback.trips');

    Route::get('/reports-feedback/trips/print', [TripReportController::class, 'print'])
        ->name('reports-feedback.trips.print');

    Route::get('/reports-feedback/trips/export', [TripReportController::class, 'export'])
        ->name('reports-feedback.trips.export');

    Route::get('/reports-feedback/trips/{operation}/students/print', [TripReportController::class, 'printStudents'])
        ->whereNumber('operation')
        ->name('reports-feedback.trips.students.print');

    Route::resource(
        'reports-feedback',
        ReportFeedbackController::class
    )->only([
        'index',
        'destroy',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Announcements
    |--------------------------------------------------------------------------
    */

    Route::post('/announcements/{id}/publish', [AnnouncementController::class, 'publish'])
        ->name('announcements.publish');

    Route::post('/announcements/{id}/unpublish', [AnnouncementController::class, 'unpublish'])
        ->name('announcements.unpublish');

    Route::resource('announcements', AnnouncementController::class)
        ->only(['index', 'store', 'update', 'destroy']);


    /*
    |--------------------------------------------------------------------------
    | Running trips (admin "End trip" for a trip the driver forgot to complete)
    |--------------------------------------------------------------------------
    */

    Route::post('/trips/{operation}/end', [TripController::class, 'end'])
        ->whereNumber('operation')
        ->name('trips.end');


    /*
    |--------------------------------------------------------------------------
    | Logout
    |--------------------------------------------------------------------------
    */


        Route::put('/admin/password', [AdminAuthController::class, 'updatePassword'])
        ->name('admin.password.update');
        
    // Admin's own username (topbar profile menu, used at handover)
    Route::put('/admin/username', [AdminAuthController::class, 'updateUsername'])
        ->name('admin.username.update');

    Route::post('/logout', [
        AdminAuthController::class,
        'logout'
    ])->name('logout');

});