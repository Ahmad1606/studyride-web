<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;

use App\Http\Controllers\Api\BusScheduleController;
use App\Http\Controllers\Api\BusRouteController;
use App\Http\Controllers\Api\DriverScheduleController;
use App\Http\Controllers\Api\DriverOperationController;
use App\Http\Controllers\Api\LiveTrackingController;
use App\Http\Controllers\Api\BusCheckInController;
use App\Http\Controllers\Api\ReportFeedbackController;
use App\Http\Controllers\Api\AnnouncementController;

/*
|--------------------------------------------------------------------------
| StudyRide Mobile API Routes
|--------------------------------------------------------------------------
|
| These routes are used by the StudyRide Flutter mobile application.
|
*/


/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
*/

Route::post('/login', [
    AuthController::class,
    'login'
]);

// Students: Google sign-in (creates the account on first sign-in).
Route::post('/login/google', [
    AuthController::class,
    'googleLogin'
]);


/*
|--------------------------------------------------------------------------
| Protected Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [
        AuthController::class,
        'user'
    ]);

    Route::post('/logout', [
        AuthController::class,
        'logout'
    ]);

    Route::put('/profile', [
        ProfileController::class,
        'update'
    ]);

    Route::put('/profile/password', [
        ProfileController::class,
        'changePassword'
    ]);
    
    // First-time setup after the first sign-in
    Route::put('/profile/setup', [
        ProfileController::class,
        'setup'
    ]);

    Route::get('/bus-schedules', [
        BusScheduleController::class,
        'index',
    ]);

    Route::get('/bus-routes', [
        BusRouteController::class,
        'index',
    ]);

    Route::get('/bus-routes/{id}', [
        BusRouteController::class,
        'show',
    ]);

    Route::get('/live-buses', [
        LiveTrackingController::class,
        'index',
    ]);

    // Announcements (students and bus drivers)
    Route::get('/announcements', [
        AnnouncementController::class,
        'index',
    ]);

    Route::post('/check-ins', [
        BusCheckInController::class,
        'store',
    ]);

    Route::post('/check-ins/{checkInId}/check-out', [
        BusCheckInController::class,
        'checkOut',
    ]);

    // Student report & feedback
    Route::get('/report-feedback', [ReportFeedbackController::class, 'index']);
    Route::get('/report-feedback/trips', [ReportFeedbackController::class, 'trips']);
    Route::post('/report-feedback', [ReportFeedbackController::class, 'store']);

    // Bus driver
    Route::get('/driver/schedules', [DriverScheduleController::class, 'index']);
    
    Route::get('/driver/schedules/{scheduleId}', [DriverScheduleController::class, 'show']);
    Route::get('/driver/today', [DriverScheduleController::class, 'today']);
    Route::get('/driver/buses/available', [DriverOperationController::class, 'availableBuses']);

    Route::get('/driver/operations/current', [DriverOperationController::class, 'current']);
    Route::post('/driver/operations/start', [DriverOperationController::class, 'start']);
    Route::post('/driver/operations/{operationId}/next-stop', [DriverOperationController::class, 'nextStop']);
    Route::post('/driver/operations/{operationId}/complete', [DriverOperationController::class, 'complete']);
    Route::post('/driver/operations/{operationId}/location', [DriverOperationController::class, 'location']);
    Route::get('/driver/trips', [DriverOperationController::class, 'trips']);

});