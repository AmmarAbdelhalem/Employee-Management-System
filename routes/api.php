<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeDashboardController;
use App\Http\Controllers\Api\WorkRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('attendance')->group(function (): void {
        Route::post('/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('/check-out', [AttendanceController::class, 'checkOut']);
    });

    Route::get('/employee/dashboard-stats', [EmployeeDashboardController::class, 'stats']);

    Route::post('/requests', [WorkRequestController::class, 'store']);
    Route::get('/my-requests', [WorkRequestController::class, 'myRequests']);
});
