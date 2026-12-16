<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StudentApiController;
use Illuminate\Support\Facades\Route;

// API v1 para la app móvil (TDR 5.3). Autenticación por token Bearer (Sanctum), expiración 30 días.
Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/password', [AuthController::class, 'changePassword'])->middleware('throttle:login');
        Route::get('enrollments', [StudentApiController::class, 'enrollments']);
        Route::get('units', [StudentApiController::class, 'units']);
        Route::get('grades', [StudentApiController::class, 'grades']);
        Route::get('payments', [StudentApiController::class, 'payments']);
        Route::get('calendar', [StudentApiController::class, 'calendar']);
    });
});
