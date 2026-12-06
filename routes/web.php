<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AttendanceLeaveController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ModulePlaceholderController as AdminPlaceholderController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Member\AnnouncementController as MemberAnnouncementController;
use App\Http\Controllers\Member\AttendanceController as MemberAttendanceController;
use App\Http\Controllers\Member\BerandaController as MemberBerandaController;
use App\Http\Controllers\Member\HistoryController as MemberHistoryController;
use App\Http\Controllers\Member\LeaveRequestController as MemberLeaveRequestController;
use App\Http\Controllers\Member\TaskController as MemberTaskController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('member.beranda');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        // 1. Karyawan & Akun
        Route::get('/karyawan-akun', [UserAccountController::class, 'index'])->name('karyawan-akun');
        Route::get('/karyawan-akun/tambah', [UserAccountController::class, 'create'])->name('users.create');
        Route::post('/karyawan-akun', [UserAccountController::class, 'store'])->name('users.store');
        Route::get('/karyawan-akun/{user}', [UserAccountController::class, 'show'])->name('users.show');
        Route::get('/karyawan-akun/{user}/edit', [UserAccountController::class, 'edit'])->name('users.edit');
        Route::put('/karyawan-akun/{user}', [UserAccountController::class, 'update'])->name('users.update');
        Route::post('/karyawan-akun/{user}/reset-password', [UserAccountController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/karyawan-akun/{user}/toggle-active', [UserAccountController::class, 'toggleActive'])->name('users.toggle-active');
        Route::patch('/karyawan-akun/{user}/archive', [UserAccountController::class, 'archive'])->name('users.archive');
        Route::patch('/karyawan-akun/{user}/restore', [UserAccountController::class, 'restore'])->name('users.restore');

        // 2. Bagian Kerja
        Route::get('/bagian-kerja', [DepartmentController::class, 'index'])->name('bagian-kerja');
        Route::post('/bagian-kerja', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/bagian-kerja/{department}', [DepartmentController::class, 'show'])->name('departments.show');
        Route::put('/bagian-kerja/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::patch('/bagian-kerja/{department}/toggle-active', [DepartmentController::class, 'toggleActive'])->name('departments.toggle-active');
        Route::post('/bagian-kerja/{department}/members', [DepartmentController::class, 'assignMember'])->name('departments.assign-member');
        Route::delete('/bagian-kerja/{department}/members/{user}', [DepartmentController::class, 'unassignMember'])->name('departments.unassign-member');

        // 3 & 4. Shift & Jadwal
        Route::get('/shift-jadwal', [WorkScheduleController::class, 'index'])->name('shift-jadwal');
        Route::get('/shift-jadwal/tambah', [WorkScheduleController::class, 'create'])->name('schedules.create');
        Route::post('/shift-jadwal', [WorkScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/shift-jadwal/massal', [WorkScheduleController::class, 'storeBulk'])->name('schedules.store-bulk');
        Route::get('/shift-jadwal/{schedule}', [WorkScheduleController::class, 'show'])->name('schedules.show');
        Route::get('/shift-jadwal/{schedule}/edit', [WorkScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('/shift-jadwal/{schedule}', [WorkScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/shift-jadwal/{schedule}', [WorkScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
        Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
        Route::patch('/shifts/{shift}/toggle-active', [ShiftController::class, 'toggleActive'])->name('shifts.toggle-active');

        // 5. Absensi & Izin
        Route::get('/absensi-izin', [AttendanceLeaveController::class, 'index'])->name('absensi-izin');
        Route::get('/absensi-izin/absensi/{schedule}', [AttendanceLeaveController::class, 'showAttendance'])->name('attendances.show');
        Route::post('/absensi-izin/absensi/{schedule}/manual', [AttendanceLeaveController::class, 'manualUpsert'])->name('attendances.manual');
        Route::get('/absensi-izin/izin/{leave}', [AttendanceLeaveController::class, 'showLeave'])->name('leaves.show');
        Route::post('/absensi-izin/izin/{leave}/approve', [AttendanceLeaveController::class, 'approveLeave'])->name('leaves.approve');
        Route::post('/absensi-izin/izin/{leave}/reject', [AttendanceLeaveController::class, 'rejectLeave'])->name('leaves.reject');

        // 6. Manajemen Tugas
        Route::get('/tugas', [AdminTaskController::class, 'index'])->name('tugas');
        Route::get('/tugas/tambah', [AdminTaskController::class, 'create'])->name('tasks.create');
        Route::post('/tugas', [AdminTaskController::class, 'store'])->name('tasks.store');
        Route::get('/tugas/{task}', [AdminTaskController::class, 'show'])->name('tasks.show');
        Route::get('/tugas/{task}/edit', [AdminTaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tugas/{task}', [AdminTaskController::class, 'update'])->name('tasks.update');
        Route::post('/tugas/{task}/redistribute', [AdminTaskController::class, 'redistribute'])->name('tasks.redistribute');

        // 7. Laporan (Batch 4/5)
        Route::get('/laporan', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Laporan')
            ->defaults('subtitle', 'Rekap absensi dan ekspor Excel berdasarkan periode, shift, dan bagian.')
            ->defaults('phase', 'Batch 4')
            ->name('laporan');

        // 8. Pengumuman
        Route::get('/pengumuman', [AdminAnnouncementController::class, 'index'])->name('pengumuman');
        Route::get('/pengumuman/tambah', [AdminAnnouncementController::class, 'create'])->name('announcements.create');
        Route::post('/pengumuman', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
        Route::get('/pengumuman/{announcement}/edit', [AdminAnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('/pengumuman/{announcement}', [AdminAnnouncementController::class, 'update'])->name('announcements.update');
        Route::patch('/pengumuman/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])->name('announcements.publish');
        Route::patch('/pengumuman/{announcement}/archive', [AdminAnnouncementController::class, 'archive'])->name('announcements.archive');

        // 9. Pengaturan (Batch 4/5)
        Route::get('/pengaturan', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Pengaturan')
            ->defaults('subtitle', 'Konfigurasi nama toko, toleransi keterlambatan, dan jendela waktu absensi.')
            ->defaults('phase', 'Batch 4')
            ->name('pengaturan');
    });

Route::prefix('member')
    ->name('member.')
    ->middleware(['auth', 'role:member'])
    ->group(function () {
        Route::get('/beranda', MemberBerandaController::class)->name('beranda');

        Route::get('/absensi', [MemberAttendanceController::class, 'index'])->name('absensi');
        Route::post('/absensi/{schedule}/check-in', [MemberAttendanceController::class, 'checkIn'])->name('absensi.check-in');
        Route::post('/absensi/{schedule}/check-out', [MemberAttendanceController::class, 'checkOut'])->name('absensi.check-out');

        Route::get('/tugas', [MemberTaskController::class, 'index'])->name('tugas');
        Route::patch('/tugas/{assignment}/toggle', [MemberTaskController::class, 'toggle'])->name('tugas.toggle');

        Route::get('/riwayat', MemberHistoryController::class)->name('riwayat');

        Route::get('/profil', function () {
            return view('member.profil', [
                'user' => Auth::user(),
                'departments' => Auth::user()->activeDepartments()->get(),
            ]);
        })->name('profil');

        Route::get('/izin', [MemberLeaveRequestController::class, 'index'])->name('izin');
        Route::get('/izin/ajukan', [MemberLeaveRequestController::class, 'create'])->name('izin.create');
        Route::post('/izin', [MemberLeaveRequestController::class, 'store'])->name('izin.store');
        Route::get('/izin/{leave}', [MemberLeaveRequestController::class, 'show'])->name('izin.show');

        Route::get('/pengumuman', [MemberAnnouncementController::class, 'index'])->name('pengumuman');
        Route::get('/pengumuman/{announcement}', [MemberAnnouncementController::class, 'show'])->name('pengumuman.show');
    });
