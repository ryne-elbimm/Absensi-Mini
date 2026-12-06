<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#00652C">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/images/icon.svg">
    <title>Masuk — Absensi Mini</title>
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
<body class="min-h-dvh bg-surface text-ink antialiased selection:bg-primary-container selection:text-on-primary">
<div class="relative min-h-dvh flex flex-col justify-between px-4 py-8 sm:px-6 lg:px-8 overflow-x-clip">
    {{-- Toserba Background Image with Fade-Out Scrim (Stitch Visual Reference) --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0">
        <img
            src="{{ asset('images/login-toserba-bg.jpg') }}"
            alt=""
            class="w-full h-[55vh] sm:h-[60vh] lg:h-[68vh] object-cover object-center opacity-35"
        >
        <div class="absolute inset-0 bg-gradient-to-b from-surface/35 via-surface/85 to-surface"></div>
    </div>

    {{-- Top Brand Header --}}
    <header class="relative z-10 w-full max-w-md mx-auto pt-2 pb-4 flex items-center justify-between gap-3 animate-enter">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary shadow-sm">
                <span class="material-symbols-outlined text-[24px]" aria-hidden="true">storefront</span>
            </div>
            <div>
                <span class="font-display text-lg font-bold text-ink block leading-tight">Absensi Mini</span>
                <span class="text-xs text-ink-muted block">Operasional Toserba</span>
            </div>
        </div>
        <x-ui.theme-toggle />
    </header>

    {{-- Main Login Card --}}
    <main class="relative z-10 w-full max-w-md mx-auto my-auto space-y-5 animate-enter" style="animation-delay: 60ms;">
        <section class="rounded-xl border border-outline/80 bg-surface-card p-6 sm:p-8 shadow-lg space-y-5">
            <div>
                <h1 class="font-display text-2xl font-bold text-ink">Masuk ke Akun</h1>
                <p class="mt-1.5 text-sm text-ink-muted">
                    Gunakan nomor identitas karyawan dan password yang terdaftar oleh Admin.
                </p>
            </div>

            @if (session('success'))
                <x-ui.alert type="success" :message="session('success')" />
            @endif

            @if ($errors->any())
                <x-ui.alert type="error" :message="$errors->first()" />
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
                @csrf

                <div>
                    <label for="identity_number" class="block text-sm font-medium text-ink mb-1.5">Nomor Identitas</label>
                    <input
                        id="identity_number"
                        name="identity_number"
                        type="text"
                        value="{{ old('identity_number') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Contoh: ADM001 atau MBR001"
                        class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3.5 py-2 text-sm font-mono text-ink placeholder:font-sans placeholder:text-ink-muted/70 focus:border-primary focus:outline-none"
                    >
                    @error('identity_number')
                        <p class="mt-1 text-xs text-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1.5">Password</label>
                    <x-ui.password-input id="password" name="password" :required="true" autocomplete="current-password" />
                    @error('password')
                        <p class="mt-1 text-xs text-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-ink-muted cursor-pointer min-h-[36px]">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-outline text-primary focus:ring-primary">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button
                    type="submit"
                    class="w-full min-h-[48px] rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-container active:scale-[0.99] transition-all cursor-pointer disabled:opacity-60"
                >
                    Masuk
                </button>
            </form>
        </section>

        <p class="text-center text-xs text-ink-muted">
            Lupa password atau akun belum aktif? Silakan temui Admin toko secara langsung untuk bantuan.
        </p>
    </main>

    <footer class="relative z-10 w-full max-w-md mx-auto pt-4 text-center text-[11px] text-ink-muted">
        Absensi Mini · Sistem Operasional Internal
    </footer>
</div>
</body>
</html>
