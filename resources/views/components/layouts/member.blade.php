<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#00652C">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/images/icon.svg">
    <title>{{ $title ?? 'Beranda' }} — Absensi Mini</title>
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
        ['route' => 'member.beranda', 'label' => 'Beranda', 'icon' => 'home'],
        ['route' => 'member.absensi', 'label' => 'Absensi', 'icon' => 'schedule'],
        ['route' => 'member.tugas', 'label' => 'Tugas', 'icon' => 'check_box'],
        ['route' => 'member.riwayat', 'label' => 'Riwayat', 'icon' => 'history'],
        ['route' => 'member.profil', 'label' => 'Profil', 'icon' => 'person'],
    ];
@endphp

<div class="flex min-h-dvh">
    <aside class="hidden md:flex md:w-60 md:flex-col border-r border-outline/70 bg-surface-card min-h-dvh shrink-0">
        <div class="flex items-center gap-2.5 border-b border-outline/60 px-4 py-4">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">store</span>
            </span>
            <div class="min-w-0">
                <p class="font-display text-base font-bold text-ink truncate">Absensi Mini</p>
                <p class="text-xs text-ink-muted">Area Member</p>
            </div>
        </div>

        <nav aria-label="Navigasi Member" class="flex-1 p-3 flex flex-col gap-1">
            @foreach ($navItems as $item)
                @php $active = request()->routeIs($item['route']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($active) aria-current="page" @endif
                   class="min-h-[44px] px-3 py-2.5 rounded-lg flex items-center gap-3 text-sm font-medium transition-colors {{ $active ? 'bg-secondary-container text-on-secondary-container' : 'text-ink-muted hover:bg-surface-low hover:text-ink' }}">
                    <span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">{{ $item['icon'] }}</span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="border-t border-outline/60 p-3">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full min-h-[44px] px-3 py-2 rounded-lg border border-outline/80 text-sm font-medium text-error hover:bg-error-bg/40 flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col pb-24 md:pb-6">
        <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-outline/60 bg-surface-card/95 px-4 py-3 backdrop-blur md:px-6">
            <div class="flex items-center gap-2.5 min-w-0">
                @if (!empty($backRoute))
                    <a href="{{ route($backRoute) }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-outline/80 bg-surface-card text-ink hover:bg-surface-low" aria-label="Kembali">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
                    </a>
                @endif
                <div class="min-w-0">
                    <h1 class="font-display text-lg font-bold text-ink truncate">{{ $title ?? 'Beranda' }}</h1>
                    @isset($subtitle)
                        <p class="text-xs text-ink-muted truncate">{{ $subtitle }}</p>
                    @endisset
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('member.pengumuman') }}" aria-label="Lihat Pengumuman" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-outline/80 bg-surface-card text-ink-muted hover:bg-surface-low hover:text-ink active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">campaign</span>
                </a>
                <x-ui.theme-toggle />
            </div>
        </header>

        <main class="flex-1 w-full max-w-3xl mx-auto p-4 sm:p-6 space-y-4 animate-enter">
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

<nav aria-label="Menu Utama Member" class="md:hidden fixed bottom-3 inset-x-3 z-40 pb-[env(safe-area-inset-bottom)]">
    <div id="member-bottom-nav" class="relative mx-auto max-w-md rounded-2xl border border-outline/80 bg-surface-card/95 px-1.5 py-1.5 shadow-lg backdrop-blur grid grid-cols-5 gap-1">
        <div id="member-nav-pill" aria-hidden="true" class="pointer-events-none absolute top-1.5 bottom-1.5 left-1.5 rounded-full bg-secondary-container transition-transform duration-200 ease-out" style="width: calc((100% - 12px - 16px) / 5); transform: translateX(0);"></div>
        @foreach ($navItems as $idx => $item)
            @php $active = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               data-nav-index="{{ $idx }}"
               @if ($active) aria-current="page" @endif
               class="member-nav-item relative z-10 min-h-[48px] py-1 px-1 rounded-full flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-transform duration-150 active:scale-95 {{ $active ? 'text-on-secondary-container font-semibold' : 'text-ink-muted hover:text-ink' }}">
                <span class="member-nav-icon material-symbols-outlined text-[20px] transition-transform duration-200" aria-hidden="true">{{ $item['icon'] }}</span>
                <span class="truncate max-w-full">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>

<script>
    (function () {
        const nav = document.getElementById('member-bottom-nav');
        const pill = document.getElementById('member-nav-pill');
        if (!nav || !pill) return;

        function movePill(index, instant) {
            if (instant) pill.style.transition = 'none';
            pill.style.transform = `translateX(calc(${index} * (100% + 4px)))`;
            if (instant) {
                pill.getBoundingClientRect();
                pill.style.transition = '';
            }
        }

        const activeEl = nav.querySelector('[aria-current="page"]');
        const activeIdx = activeEl ? Number(activeEl.getAttribute('data-nav-index')) : 0;
        movePill(activeIdx, true);

        nav.querySelectorAll('.member-nav-item').forEach((link) => {
            link.addEventListener('click', () => {
                const idx = Number(link.getAttribute('data-nav-index'));
                movePill(idx, false);
            });
        });
    })();
</script>
</body>
</html>
