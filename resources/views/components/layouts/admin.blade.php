<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#00652C">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/images/icon.svg">
    <title>{{ $title ?? 'Admin' }} — Absensi Mini</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('absensi-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (_) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-surface text-ink antialiased">
@php
    $navItems = [
        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard'],
        ['route' => 'admin.karyawan-akun', 'label' => 'Karyawan & Akun', 'icon' => 'group'],
        ['route' => 'admin.bagian-kerja', 'label' => 'Bagian Kerja', 'icon' => 'storefront'],
        ['route' => 'admin.shift-jadwal', 'label' => 'Shift & Jadwal', 'icon' => 'calendar_month'],
        ['route' => 'admin.absensi-izin', 'label' => 'Absensi & Izin', 'icon' => 'fact_check'],
        ['route' => 'admin.tugas', 'label' => 'Manajemen Tugas', 'icon' => 'checklist'],
        ['route' => 'admin.laporan', 'label' => 'Laporan', 'icon' => 'summarize'],
        ['route' => 'admin.pengumuman', 'label' => 'Pengumuman', 'icon' => 'campaign'],
        ['route' => 'admin.pengaturan', 'label' => 'Pengaturan', 'icon' => 'settings'],
    ];
@endphp

<div class="flex min-h-dvh">
    <div id="admin-backdrop" class="fixed inset-0 z-40 hidden bg-ink/40 backdrop-blur-[1px] transition-opacity duration-200 lg:hidden" aria-hidden="true"></div>

    <aside id="admin-sidebar" aria-label="Sidebar Admin" class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[82vw] -translate-x-full flex-col border-r border-outline/70 bg-surface-card shadow-xl transition-transform duration-200 ease-out lg:static lg:w-64 lg:max-w-none lg:translate-x-0 lg:shadow-none min-h-dvh">
        <div class="flex items-center justify-between border-b border-outline/60 px-4 py-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">store</span>
                </span>
                <div class="min-w-0">
                    <p class="font-display text-base font-bold leading-tight text-ink truncate">Absensi Mini</p>
                    <p class="text-xs text-ink-muted">Panel Admin</p>
                </div>
            </a>
            <button type="button" id="admin-drawer-close" class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-low lg:hidden" aria-label="Tutup menu">
                <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
            </button>
        </div>

        <nav aria-label="Menu Admin" class="flex-1 overflow-y-auto p-3 flex flex-col gap-1">
            @foreach ($navItems as $item)
                @php
                    $active = match ($item['route']) {
                        'admin.karyawan-akun' => request()->routeIs('admin.karyawan-akun', 'admin.users.*'),
                        'admin.bagian-kerja' => request()->routeIs('admin.bagian-kerja', 'admin.departments.*'),
                        'admin.shift-jadwal' => request()->routeIs('admin.shift-jadwal', 'admin.schedules.*', 'admin.shifts.*'),
                        'admin.absensi-izin' => request()->routeIs('admin.absensi-izin', 'admin.attendances.*', 'admin.leaves.*'),
                        'admin.tugas' => request()->routeIs('admin.tugas', 'admin.tasks.*'),
                        'admin.pengumuman' => request()->routeIs('admin.pengumuman', 'admin.announcements.*'),
                        default => request()->routeIs($item['route']),
                    };
                @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   class="min-h-[44px] px-3 py-2 rounded-lg flex items-center gap-3 text-sm font-medium transition-colors {{ $active ? 'bg-secondary-container text-on-secondary-container' : 'text-ink-muted hover:bg-surface-low hover:text-ink' }}">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">{{ $item['icon'] }}</span>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="border-t border-outline/60 p-3">
            <div class="mb-2 rounded-lg bg-surface-low px-3 py-2">
                <p class="text-sm font-semibold text-ink truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs font-mono text-ink-muted">{{ auth()->user()->identity_number }} · Admin</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full min-h-[44px] px-3 py-2 rounded-lg border border-outline/80 bg-surface-card text-sm font-medium text-error hover:bg-error-bg/40 flex items-center justify-center gap-2 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-outline/60 bg-surface-card/95 px-4 py-3 backdrop-blur lg:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="admin-drawer-open" aria-expanded="false" aria-controls="admin-sidebar" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-outline/80 bg-surface-card text-ink hover:bg-surface-low active:scale-95 transition-all lg:hidden cursor-pointer" aria-label="Buka atau tutup menu">
                    <span class="hamburger-box" aria-hidden="true">
                        <span class="hamburger-line hamburger-line-1"></span>
                        <span class="hamburger-line hamburger-line-2"></span>
                        <span class="hamburger-line hamburger-line-3"></span>
                    </span>
                </button>
                <div class="min-w-0">
                    <h1 class="font-display text-lg sm:text-xl font-bold text-ink truncate">{{ $title ?? 'Dashboard' }}</h1>
                    @isset($subtitle)
                        <p class="text-xs sm:text-sm text-ink-muted truncate">{{ $subtitle }}</p>
                    @endisset
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div class="hidden sm:flex items-center gap-2 text-xs text-ink-muted font-mono">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">today</span>
                    <span>{{ now()->translatedFormat('d M Y') }}</span>
                </div>
                <x-ui.theme-toggle />
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-5 animate-enter">
            @if (session('success'))
                <x-ui.alert type="success" :message="session('success')" />
            @endif
            @if ($errors->any())
                <x-ui.alert type="error" :message="$errors->first()" />
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

<script>
    (function () {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('admin-backdrop');
        const openBtn = document.getElementById('admin-drawer-open');
        const closeBtn = document.getElementById('admin-drawer-close');

        function setDrawer(open) {
            if (!sidebar || !backdrop) return;
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
            document.body.classList.toggle('overflow-hidden', open);
            openBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        openBtn?.addEventListener('click', () => {
            const isOpen = openBtn.getAttribute('aria-expanded') === 'true';
            setDrawer(!isOpen);
        });
        closeBtn?.addEventListener('click', () => setDrawer(false));
        backdrop?.addEventListener('click', () => setDrawer(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setDrawer(false);
        });

        sidebar?.querySelectorAll('nav a').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 1024) {
                    setDrawer(false);
                }
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                document.body.classList.remove('overflow-hidden');
            }
        });
    })();
</script>
</body>
</html>
