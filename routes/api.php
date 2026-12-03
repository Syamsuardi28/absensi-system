<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LeaveRequestController;
use App\Http\Controllers\Api\NotificationTemplateController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\QrController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\SchoolYearController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TeacherController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:3,1');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/qr/my', [QrController::class, 'my']);

        Route::post('/attendance/scan', [AttendanceController::class, 'scan'])->middleware('throttle:30,1');
        Route::get('/attendance/history', [AttendanceController::class, 'history']);
        Route::post('/attendance/session', [AttendanceController::class, 'session']);

        Route::post('/leave-requests', [LeaveRequestController::class, 'store']);
        Route::get('/leave-requests/my', [LeaveRequestController::class, 'myRequests']);
        Route::get('/leave-requests/{leaveRequest}/attachment', [LeaveRequestController::class, 'attachment'])
            ->name('leave-requests.attachment');

        Route::middleware('role:super_admin|admin|teacher')->group(function () {
            Route::get('/classes', [ClassController::class, 'index']);
            Route::get('/classes/{class}', [ClassController::class, 'show']);
            Route::get('/students', [StudentController::class, 'index']);
            Route::get('/students/{student}', [StudentController::class, 'show']);
            Route::get('/schedules', [ScheduleController::class, 'index']);
            Route::get('/schedules/{schedule}', [ScheduleController::class, 'show']);
            Route::get('/attendance/report', [AttendanceController::class, 'report']);
            Route::get('/attendance/export', [AttendanceController::class, 'export']);

            Route::get('/leave-requests/pending', [LeaveRequestController::class, 'pending']);
            Route::patch('/leave-requests/{id}/approve', [LeaveRequestController::class, 'approve']);
            Route::patch('/leave-requests/{id}/reject', [LeaveRequestController::class, 'reject']);
        });

        Route::middleware('role:super_admin|admin')->group(function () {
            Route::apiResource('school-years', SchoolYearController::class);
            Route::apiResource('classes', ClassController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('subjects', SubjectController::class);
            Route::apiResource('schedules', ScheduleController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('students', StudentController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('teachers', TeacherController::class);

            Route::get('/qr/{userId}', [QrController::class, 'show']);
            Route::post('/qr/regenerate/{userId}', [QrController::class, 'regenerate']);
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            Route::apiResource('notification-templates', NotificationTemplateController::class)->except(['show']);
        });
    });
});
