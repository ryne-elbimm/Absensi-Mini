<x-layouts.member :title="$title" :subtitle="$subtitle" backRoute="member.beranda">
    <div class="rounded-xl border border-outline/60 bg-surface-card p-6 space-y-3">
        <div class="inline-flex items-center gap-2 rounded-full bg-info-bg px-3 py-1 text-xs font-medium text-info">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">construction</span>
            <span>Dijadwalkan pada {{ $phase }}</span>
        </div>
        <h2 class="font-display text-lg font-semibold text-ink">{{ $title }}</h2>
        <p class="text-sm text-ink-muted">{{ $subtitle }}</p>
        <div class="pt-2">
            <a href="{{ route('member.beranda') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</x-layouts.member>
