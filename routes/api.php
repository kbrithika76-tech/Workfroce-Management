<?php

use App\Http\Controllers\API\AgentController;
use App\Http\Controllers\API\AttendanceController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\EmployeeController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\ActivityLogController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:sanctum');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('dashboard', [\App\Http\Controllers\API\DashboardController::class, 'getStats']);

    Route::post('attendance/checkin', [AttendanceController::class, 'checkIn']);
    Route::post('attendance/checkout', [AttendanceController::class, 'checkOut']);
    Route::get('attendance', [AttendanceController::class, 'index']);
    Route::get('attendance/{session}', [AttendanceController::class, 'show']);

    Route::get('employees/{employee}/tasks', [EmployeeController::class, 'tasks']);
    
    // Some routes might be admin-only, but the frontend requires them
    Route::apiResource('employees', EmployeeController::class)->except(['create', 'edit']);
    Route::get('tasks/my', [TaskController::class, 'myTasks']);
    Route::apiResource('tasks', TaskController::class)->except(['create', 'edit']);
    Route::put('tasks/{task}/status', [TaskController::class, 'updateStatus']);
});

Route::prefix('agent')->group(function () {
    Route::post('register', [AgentController::class, 'register']);
    Route::post('heartbeat', [AgentController::class, 'heartbeat']);
    Route::post('logs', [AgentController::class, 'logs']);
    Route::get('tasks', [AgentController::class, 'tasks']);
    Route::post('session', [AgentController::class, 'session']);
});
Route::post('activity-log', [ActivityLogController::class, 'store']);
