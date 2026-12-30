<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AttendancePermissionController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\HolidayController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('dashboard', DashboardController::class);

        Route::get('attendance/today', [AttendanceController::class, 'today']);
        Route::get('attendance', [AttendanceController::class, 'index']);
        Route::post('attendance/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:20,1');
        Route::post('attendance/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:20,1');
        Route::post('attendance/missed-checkout', [AttendanceController::class, 'missedCheckout'])->middleware('throttle:20,1');

        Route::get('leaves/balances', [LeaveController::class, 'balances']);
        Route::get('leaves/types', [LeaveController::class, 'types']);
        Route::get('leaves', [LeaveController::class, 'index']);
        Route::post('leaves', [LeaveController::class, 'store']);
        Route::post('leaves/{leave}/cancel', [LeaveController::class, 'cancel']);

        Route::get('permissions/types', [AttendancePermissionController::class, 'types']);
        Route::get('permissions', [AttendancePermissionController::class, 'index']);
        Route::post('permissions', [AttendancePermissionController::class, 'store']);
        Route::post('permissions/{permission}/cancel', [AttendancePermissionController::class, 'cancel']);

        Route::get('holidays', [HolidayController::class, 'index']);
        Route::get('announcements', [AnnouncementController::class, 'index']);

        Route::post('device-tokens', [DeviceTokenController::class, 'store']);
        Route::delete('device-tokens', [DeviceTokenController::class, 'destroy']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
    });
});
