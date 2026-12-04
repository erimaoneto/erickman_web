<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\DriverTripApiController;
use App\Http\Controllers\Api\AdminManagementApiController;

/*
|--------------------------------------------------------------------------
| API Routes (Unified Web & Android Mobile APK - PT. Erickman Sarana Abadi)
|--------------------------------------------------------------------------
*/

// Public Anti-Hacking Auth Endpoint (Rate Limited inside Controller + Throttle Middleware)
Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');

// Protected Sanctum API Routes
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::get('/me', [AuthApiController::class, 'me']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // Fleets & Tarif Settings
    Route::get('/fleets', [DriverTripApiController::class, 'fleets']);
    Route::get('/settings/driver-rate', [DriverTripApiController::class, 'getRate']);
    Route::put('/settings/driver-rate', [DriverTripApiController::class, 'updateRate']);

    // Driver Trips & Live GPS Route Tracking
    Route::get('/driver-trips', [DriverTripApiController::class, 'index']);
    Route::post('/driver-trips', [DriverTripApiController::class, 'store']);
    Route::get('/driver-trips/{id}', [DriverTripApiController::class, 'show']);
    Route::put('/driver-trips/{id}/finance', [DriverTripApiController::class, 'updateFinance']);
    Route::post('/driver-trips/start', [DriverTripApiController::class, 'start']);
    Route::post('/driver-trips/{id}/track', [DriverTripApiController::class, 'track']);
    Route::post('/driver-trips/{id}/complete', [DriverTripApiController::class, 'complete']);
    Route::patch('/driver-trips/{id}/verify', [DriverTripApiController::class, 'verify']);

    // Admin User Management (Kelola Pengguna & Supir)
    Route::get('/users', [AdminManagementApiController::class, 'users']);
    Route::post('/users', [AdminManagementApiController::class, 'storeUser']);
    Route::put('/users/{id}', [AdminManagementApiController::class, 'updateUser']);
    Route::delete('/users/{id}', [AdminManagementApiController::class, 'deleteUser']);

    // Admin Email Masuk (Hostinger Webmail & Website Inquiries)
    Route::get('/emails/inbox', [AdminManagementApiController::class, 'inbox']);
    Route::get('/emails/hostinger/{msgno}', [AdminManagementApiController::class, 'showHostingerEmail']);
    Route::get('/emails/inquiries/{id}', [AdminManagementApiController::class, 'showInquiry']);
});
