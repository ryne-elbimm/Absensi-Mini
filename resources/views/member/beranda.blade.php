<x-layouts.member title="Beranda" subtitle="Ringkasan jadwal dan aktivitas hari ini">
    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs text-ink-muted">Halo,</p>
                <h2 class="font-display text-xl font-bold text-ink truncate">{{ $user->name }}</h2>
                <p class="text-xs font-mono text-ink-muted mt-0.5">{{ $user->identity_number }}</p>
            </div>
            <span class="inline-flex items-center rounded-full bg-secondary-container px-3 py-1 text-xs font-medium text-on-secondary-container shrink-0">
                Member
            </span>
        </div>

        @if ($departments->isNotEmpty())
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach ($departments as $dept)
                    <span class="inline-flex items-center rounded-full bg-surface-low border border-outline/60 px-2.5 py-0.5 text-xs text-ink-muted">
                        {{ $dept->name }}
                    </span>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-display text-base font-semibold text-ink">Shift Hari Ini</h3>
            <span class="text-xs font-mono text-ink-muted">{{ now()->translatedFormat('d M Y') }}</span>
        </div>

        @if ($todaySchedule)
            <div class="rounded-lg bg-surface-low p-3.5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-ink">{{ $todaySchedule->shift->name }}</p>
                    <p class="text-xs font-mono text-ink-muted">
                        {{ $todaySchedule->scheduled_start_at->format('H:i') }} – {{ $todaySchedule->scheduled_end_at->format('H:i') }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-info-bg px-2.5 py-1 text-xs font-medium text-info">
                    {{ $todaySchedule->attendance?->status ? ucfirst($todaySchedule->attendance->status) : 'Belum Absen' }}
                </span>
            </div>
        @else
            <p class="text-sm text-ink-muted">Belum ada jadwal shift untuk hari ini.</p>
        @endif

        <a href="{{ route('member.absensi') }}" class="inline-flex w-full min-h-[48px] items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-container transition-colors">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">schedule</span>
            <span>Buka Halaman Absensi</span>
        </a>
    </section>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <a href="{{ route('member.tugas') }}" class="rounded-xl border border-outline/60 bg-surface-card p-4 hover:border-primary transition-colors flex items-center justify-between gap-3 min-h-[64px]">
            <div>
                <p class="font-display text-sm font-semibold text-ink">Tugas Shift</p>
                <p class="text-xs text-ink-muted">
                    {{ $totalTasksCount > 0 ? "{$pendingTasksCount} dari {$totalTasksCount} belum selesai" : 'Lihat daftar tugas hari ini' }}
                </p>
            </div>
            <span class="material-symbols-outlined text-primary" aria-hidden="true">chevron_right</span>
        </a>

        <a href="{{ route('member.izin') }}" class="rounded-xl border border-outline/60 bg-surface-card p-4 hover:border-primary transition-colors flex items-center justify-between gap-3 min-h-[64px]">
            <div>
                <p class="font-display text-sm font-semibold text-ink">Pengajuan Izin / Sakit</p>
                <p class="text-xs text-ink-muted">Ajukan izin atau cek status</p>
            </div>
            <span class="material-symbols-outlined text-primary" aria-hidden="true">chevron_right</span>
        </a>
    </div>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-2">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-display text-base font-semibold text-ink">Pengumuman Terbaru</h3>
            <a href="{{ route('member.pengumuman') }}" class="text-xs font-medium text-primary hover:underline">Lihat semua</a>
        </div>
        @if ($latestAnnouncement)
            <p class="text-sm font-medium text-ink">{{ $latestAnnouncement->title }}</p>
            <p class="text-xs text-ink-muted line-clamp-2">{{ $latestAnnouncement->content }}</p>
        @else
            <p class="text-sm text-ink-muted">Belum ada pengumuman yang diterbitkan.</p>
        @endif
    </section>
</x-layouts.member>
