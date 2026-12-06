<x-layouts.member title="Pengumuman Toko" subtitle="Informasi resmi dari Admin toko" backRoute="member.beranda">
    @if ($announcements->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-6 text-center">
            <p class="text-sm text-ink-muted">Belum ada pengumuman yang diterbitkan.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($announcements as $item)
                <a href="{{ route('member.pengumuman.show', $item) }}" class="block rounded-xl border border-outline/60 bg-surface-card p-4 hover:border-primary transition-colors space-y-1.5">
                    <h2 class="font-display text-base font-semibold text-ink">{{ $item->title }}</h2>
                    <p class="text-xs font-mono text-ink-muted">{{ $item->published_at?->format('d M Y H:i') }} · {{ $item->creator?->name }}</p>
                    <p class="text-sm text-ink-muted line-clamp-2">{{ $item->content }}</p>
                </a>
            @endforeach
        </div>
        <div>{{ $announcements->links() }}</div>
    @endif
</x-layouts.member>
