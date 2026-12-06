<x-layouts.member title="Profil" subtitle="Informasi akun dan akses cepat">
    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
        <div class="flex items-center gap-3.5">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-secondary-container text-on-secondary-container font-display text-lg font-bold">
                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="font-display text-lg font-bold text-ink truncate">{{ $user->name }}</h2>
                <p class="text-xs font-mono text-ink-muted">{{ $user->identity_number }} · Member</p>
            </div>
        </div>

        <div class="border-t border-outline/50 pt-3 space-y-2 text-sm">
            <div class="flex justify-between gap-2">
                <span class="text-ink-muted">No. Telepon</span>
                <span class="font-mono text-ink">{{ $user->phone ?? '-' }}</span>
            </div>
            <div class="flex justify-between gap-2 items-start">
                <span class="text-ink-muted">Bagian Kerja</span>
                <span class="text-right text-ink">
                    {{ $departments->isNotEmpty() ? $departments->pluck('name')->implode(', ') : 'Belum ditetapkan' }}
                </span>
            </div>
        </div>
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card divide-y divide-outline/50">
        <a href="{{ route('member.izin') }}" class="flex min-h-[52px] items-center justify-between px-4 py-3 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">event_busy</span>
                <span>Pengajuan Izin / Sakit</span>
            </span>
            <span class="material-symbols-outlined text-ink-muted" aria-hidden="true">chevron_right</span>
        </a>
        <a href="{{ route('member.pengumuman') }}" class="flex min-h-[52px] items-center justify-between px-4 py-3 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="flex items-center gap-3">
                <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">campaign</span>
                <span>Pengumuman Toko</span>
            </span>
            <span class="material-symbols-outlined text-ink-muted" aria-hidden="true">chevron_right</span>
        </a>
    </section>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full min-h-[48px] rounded-xl border border-error/40 bg-surface-card px-4 py-3 text-sm font-semibold text-error hover:bg-error-bg/40 flex items-center justify-center gap-2 transition-colors cursor-pointer">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
            <span>Keluar dari Akun</span>
        </button>
    </form>
</x-layouts.member>
