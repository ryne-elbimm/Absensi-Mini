<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\ModulePlaceholderController as AdminPlaceholderController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\UserAccountController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Member\BerandaController as MemberBerandaController;
use App\Http\Controllers\Member\ModulePlaceholderController as MemberPlaceholderController;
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

        Route::get('/absensi-izin', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Absensi & Izin')
            ->defaults('subtitle', 'Pantau absensi harian, koreksi manual ber-audit, dan persetujuan izin.')
            ->defaults('phase', 'Batch 3')
            ->name('absensi-izin');

        Route::get('/tugas', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Manajemen Tugas')
            ->defaults('subtitle', 'Buat tugas per shift dan bagian kerja dengan distribusi otomatis.')
            ->defaults('phase', 'Batch 4')
            ->name('tugas');

        Route::get('/laporan', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Laporan')
            ->defaults('subtitle', 'Rekap absensi dan ekspor Excel berdasarkan periode, shift, dan bagian.')
            ->defaults('phase', 'Batch 5')
            ->name('laporan');

        Route::get('/pengumuman', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Pengumuman')
            ->defaults('subtitle', 'Buat, terbitkan, dan arsipkan pengumuman operasional toko.')
            ->defaults('phase', 'Batch 5')
            ->name('pengumuman');

        Route::get('/pengaturan', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Pengaturan')
            ->defaults('subtitle', 'Konfigurasi nama toko, toleransi keterlambatan, dan jendela waktu absensi.')
            ->defaults('phase', 'Batch 5')
            ->name('pengaturan');
    });

Route::prefix('member')
    ->name('member.')
    ->middleware(['auth', 'role:member'])
    ->group(function () {
        Route::get('/beranda', MemberBerandaController::class)->name('beranda');

        Route::get('/absensi', [MemberPlaceholderController::class, 'show'])
            ->defaults('title', 'Absensi')
            ->defaults('subtitle', 'Check-in dan Check-out sesuai jadwal shift hari ini.')
            ->defaults('phase', 'Batch 3')
            ->name('absensi');

        Route::get('/tugas', [MemberPlaceholderController::class, 'show'])
            ->defaults('title', 'Tugas')
            ->defaults('subtitle', 'Daftar tugas shift hari ini untuk seluruh bagian kerja Anda.')
            ->defaults('phase', 'Batch 4')
            ->name('tugas');

        Route::get('/riwayat', [MemberPlaceholderController::class, 'show'])
            ->defaults('title', 'Riwayat')
            ->defaults('subtitle', 'Riwayat kehadiran dan status jadwal kerja Anda.')
            ->defaults('phase', 'Batch 3')
            ->name('riwayat');

        Route::get('/profil', function () {
            return view('member.profil', [
                'user' => Auth::user(),
                'departments' => Auth::user()->activeDepartments()->get(),
            ]);
        })->name('profil');

        Route::get('/izin', [MemberPlaceholderController::class, 'show'])
            ->defaults('title', 'Pengajuan Izin / Sakit')
            ->defaults('subtitle', 'Ajukan izin atau sakit dan pantau status persetujuan Admin.')
            ->defaults('phase', 'Batch 3')
            ->name('izin');

        Route::get('/pengumuman', [MemberPlaceholderController::class, 'show'])
            ->defaults('title', 'Pengumuman Toko')
            ->defaults('subtitle', 'Informasi dan pengumuman resmi dari Admin toko.')
            ->defaults('phase', 'Batch 5')
            ->name('pengumuman');
    });
