<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModulePlaceholderController as AdminPlaceholderController;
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

        Route::get('/karyawan-akun', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Karyawan & Akun')
            ->defaults('subtitle', 'Kelola data karyawan, akun Member/Admin, role, dan status aktif.')
            ->defaults('phase', 'Batch 2')
            ->name('karyawan-akun');

        Route::get('/bagian-kerja', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Bagian Kerja')
            ->defaults('subtitle', 'Kelola daftar bagian kerja toko (Kasir, Pramuniaga, Gudang, dll.).')
            ->defaults('phase', 'Batch 2')
            ->name('bagian-kerja');

        Route::get('/shift-jadwal', [AdminPlaceholderController::class, 'show'])
            ->defaults('title', 'Shift & Jadwal')
            ->defaults('subtitle', 'Atur kategori shift, jam kerja, dan jadwal kerja harian Member.')
            ->defaults('phase', 'Batch 2')
            ->name('shift-jadwal');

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
