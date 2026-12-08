# Absensi Mini

**Employee Attendance Management System**

Absensi Mini adalah aplikasi manajemen kehadiran karyawan berbasis web yang dibangun menggunakan Laravel 12 dan MySQL. Aplikasi ini membantu pengelolaan karyawan, jadwal kerja, absensi, perizinan, dan pembagian tugas dalam satu sistem.

## Features

### Admin
- Dashboard ringkasan aktivitas.
- Manajemen karyawan dan akun.
- Manajemen bagian kerja.
- Pengaturan shift dan jadwal kerja.
- Pengelolaan absensi dan pengajuan izin.
- Manajemen dan distribusi tugas.
- Laporan kehadiran dengan ekspor Excel.
- Pengumuman dan pengaturan aplikasi.

### Member
- Melakukan check-in dan check-out.
- Melihat jadwal kerja.
- Melihat dan menyelesaikan tugas.
- Mengajukan izin atau sakit.
- Melihat riwayat absensi.
- Mengakses pengumuman dan profil.

## Tech Stack

| Teknologi | Kegunaan |
|---|---|
| Laravel 12 | Backend framework |
| PHP 8.3 | Backend language |
| MySQL | Database |
| Blade | Template engine |
| Tailwind CSS v4 | Styling |
| JavaScript | Interaktivitas |
| Vite | Asset bundler |

## UI & Experience

- Responsive dan mobile-first design.
- Dark Mode dan Light Mode.
- Animasi dan transisi antarmuka.
- Skeleton loading.
- Dua hak akses: Admin dan Member.

## Installation

Pastikan sudah menginstal PHP 8.3, Composer, Node.js, dan MySQL.

1. Clone repository:

   ```bash
   git clone <repository-url>
   cd absensi-mini
   ```

2. Install dependencies:

   ```bash
   composer install
   npm install
   ```

3. Buat file environment:

   ```bash
   cp .env.example .env
   ```

4. Atur koneksi database di file `.env`, kemudian buat database bernama `absensi_mini`.

5. Generate application key:

   ```bash
   php artisan key:generate
   ```

6. Jalankan migrasi database:

   ```bash
   php artisan migrate
   ```

7. Jalankan aplikasi:

   ```bash
   npm run dev
   ```

   Buka terminal baru, lalu jalankan:

   ```bash
   php artisan serve
   ```

   Akses aplikasi melalui `http://127.0.0.1:8000`.

## Project Status

**Development Completed**

Aplikasi telah selesai dikembangkan dan diuji di lingkungan lokal. Deployment belum dilakukan.

## Author

**M. Bima Andika Permana Putra**

Student — Software Engineering (RPL)

---

*Built as a learning project to explore web development, database relationships, authentication, and responsive UI design.*
