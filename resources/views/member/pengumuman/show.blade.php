<x-layouts.member :title="$announcement->title" subtitle="Pengumuman Toko" backRoute="member.pengumuman">
    <article class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="space-y-1">
            <h2 class="font-display text-lg font-bold text-ink">{{ $announcement->title }}</h2>
            <p class="text-xs font-mono text-ink-muted">
                Diterbitkan {{ $announcement->published_at?->format('d M Y H:i') }} oleh {{ $announcement->creator?->name }}
            </p>
        </div>
        <div class="border-t border-outline/40 pt-3 text-sm text-ink whitespace-pre-line leading-relaxed">
            {{ $announcement->content }}
        </div>
    </article>
</x-layouts.member>
