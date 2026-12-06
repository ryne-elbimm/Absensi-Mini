<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Masuk — Absensi Mini</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-surface text-ink antialiased flex items-center justify-center p-4">
<main class="w-full max-w-md space-y-5">
    <div class="text-center space-y-2">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-primary text-on-primary">
            <span class="material-symbols-outlined text-[26px]" aria-hidden="true">store</span>
        </div>
        <h1 class="font-display text-2xl font-bold text-ink">Absensi Mini</h1>
        <p class="text-sm text-ink-muted">Masuk menggunakan nomor identitas dan password Anda.</p>
    </div>

    @if (session('success'))
        <x-ui.alert type="success" :message="session('success')" />
    @endif

    @if ($errors->any())
        <x-ui.alert type="error" :message="$errors->first()" />
    @endif

    <div class="rounded-xl border border-outline/70 bg-surface-card p-5 sm:p-6 shadow-sm">
        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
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
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card pl-3.5 pr-12 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-primary focus:outline-none"
                    >
                    <button
                        type="button"
                        id="toggle-password"
                        aria-label="Tampilkan password"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-ink-muted hover:text-ink cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                    </button>
                </div>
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
                class="w-full min-h-[48px] rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-container transition-colors cursor-pointer"
            >
                Masuk
            </button>
        </form>
    </div>

    <p class="text-center text-xs text-ink-muted">
        Lupa password atau akun belum aktif? Silakan temui Admin toko secara langsung untuk bantuan.
    </p>
</main>

<script>
    (function () {
        const input = document.getElementById('password');
        const btn = document.getElementById('toggle-password');
        btn?.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.querySelector('span').textContent = isHidden ? 'visibility_off' : 'visibility';
        });
    })();
</script>
</body>
</html>
