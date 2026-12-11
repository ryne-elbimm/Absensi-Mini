
<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::prefix('member')->group(function () {
        Route::get('/dashboard', [MemberController::class, 'dashboard']);

        Route::get('/attendance', [MemberController::class, 'attendance']);
        Route::post('/attendance/{schedule}/check-in', [MemberController::class, 'checkIn']);
        Route::post('/attendance/{schedule}/check-out', [MemberController::class, 'checkOut']);

        Route::get('/history', [MemberController::class, 'history']);

        Route::get('/leaves', [MemberController::class, 'leaves']);
        Route::post('/leaves', [MemberController::class, 'storeLeave']);

        Route::get('/tasks', [MemberController::class, 'tasks']);
        Route::patch('/tasks/{assignment}/toggle', [MemberController::class, 'toggleTask']);

        Route::get('/announcements', [MemberController::class, 'announcements']);
    });

    Route::prefix('admin')
        ->middleware('role:admin')
        ->controller(AdminController::class)
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', 'dashboard');

            // Users
            Route::get('/users', 'users');
            Route::post('/users', 'storeUser');
            Route::put('/users/{user}', 'updateUser');
            Route::patch('/users/{user}', 'updateUser');
            Route::patch('/users/{user}/password', 'resetUserPassword');
            Route::patch('/users/{user}/toggle-active', 'toggleUserActive');
            Route::patch('/users/{user}/archive', 'archiveUser');
            Route::patch('/users/{user}/restore', 'restoreUser');

            // Attendance
            Route::get('/attendance', 'attendance');
            Route::put('/attendance/{schedule}', 'updateAttendance');

            // Leave requests
            Route::get('/leaves', 'leaves');
            Route::patch('/leaves/{leave}', 'reviewLeave');

            // Tasks
            Route::get('/tasks', 'tasks');
            Route::post('/tasks', 'storeTask');
            Route::put('/tasks/{task}', 'updateTask');
            Route::patch('/tasks/{task}', 'updateTask');
            Route::post('/tasks/{task}/redistribute', 'redistributeTask');

            // Shifts
            Route::get('/shifts', 'shifts');
            Route::post('/shifts', 'storeShift');
            Route::put('/shifts/{shift}', 'updateShift');
            Route::patch('/shifts/{shift}/toggle', 'toggleShift');

            // Announcements
            Route::get('/announcements', 'announcements');
            Route::post('/announcements', 'storeAnnouncement');
            Route::put('/announcements/{announcement}', 'updateAnnouncement');
            Route::patch('/announcements/{announcement}/publish', 'publishAnnouncement');
            Route::patch('/announcements/{announcement}/archive', 'archiveAnnouncement');

            // Reports
            Route::get('/reports', 'reports');

            // Work schedules
            Route::get('/schedules', 'schedules');
            Route::post('/schedules', 'storeSchedule');
            Route::post('/schedules/bulk', 'storeBulkSchedules');
            Route::put('/schedules/{schedule}', 'updateSchedule');
            Route::delete('/schedules/{schedule}', 'deleteSchedule');

            // Departments
            Route::get('/departments', 'departments');
            Route::post('/departments', 'storeDepartment');
            Route::put('/departments/{department}', 'updateDepartment');
            Route::patch('/departments/{department}/toggle', 'toggleDepartment');
            Route::post('/departments/{department}/members', 'assignDepartmentMember');
            Route::delete('/departments/{department}/members/{user}', 'unassignDepartmentMember');

            // Settings
            Route::get('/settings', 'settings');
            Route::put('/settings', 'updateSettings');
        });
});
