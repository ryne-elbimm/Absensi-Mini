<x-layouts.admin title="Pengumuman" subtitle="Buat, terbitkan, dan arsipkan pengumuman operasional toko">
    <div class="flex justify-end">
        <a href="{{ route('admin.announcements.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">campaign</span>
            <span>Buat Pengumuman</span>
        </a>
    </div>

    @if ($announcements->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
            <p class="text-sm text-ink-muted">Belum ada pengumuman yang dibuat.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($announcements as $item)
                <div class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display text-base font-semibold text-ink">{{ $item->title }}</h2>
                            <p class="text-xs text-ink-muted font-mono">
                                {{ $item->creator?->name ?? 'Admin' }} · {{ $item->created_at->format('d M Y H:i') }}
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->status === 'published' ? 'bg-success-bg text-success' : ($item->status === 'archived' ? 'bg-surface-low text-ink-muted' : 'bg-warning-bg text-warning') }}">
                            {{ $item->status === 'published' ? 'Terbit' : ($item->status === 'archived' ? 'Arsip' : 'Draf') }}
                        </span>
                    </div>
                    <p class="text-sm text-ink-muted whitespace-pre-line">{{ $item->content }}</p>
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-outline/40">
                        <a href="{{ route('admin.announcements.edit', $item) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low">Edit</a>
                        @if ($item->status !== 'published')
                            <form method="POST" action="{{ route('admin.announcements.publish', $item) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg bg-primary px-3 text-xs font-semibold text-on-primary cursor-pointer">Terbitkan</button>
                            </form>
                        @endif
                        @if ($item->status !== 'archived')
                            <form method="POST" action="{{ route('admin.announcements.archive', $item) }}" onsubmit="return confirm('Arsipkan pengumuman ini?');">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink-muted hover:bg-surface-low cursor-pointer">Arsipkan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $announcements->links() }}</div>
    @endif
</x-layouts.admin>
