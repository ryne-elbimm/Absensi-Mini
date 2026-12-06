<x-layouts.admin title="Dashboard" subtitle="Ringkasan operasional toko hari ini">
    <section aria-label="Ringkasan Statistik" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card
            label="Karyawan Aktif"
            :value="$activeMembersCount"
            hint="Total Member aktif"
            icon="group"
            tone="primary"
        />
        <x-ui.stat-card
            label="Kehadiran Hari Ini"
            :value="$presentTodayCount . ' / ' . $scheduledTodayCount"
            hint="Hadir dari terjadwal"
            icon="fact_check"
            tone="success"
        />
        <x-ui.stat-card
            label="Tugas Belum Selesai"
            :value="$pendingTasksTodayCount"
            :hint="$completedTasksTodayCount . ' tugas selesai hari ini'"
            icon="checklist"
            tone="accent"
        />
        <x-ui.stat-card
            label="Pengajuan Izin Menunggu"
            :value="$pendingLeavesCount"
            hint="Perlu keputusan Admin"
            icon="pending_actions"
            tone="warning"
        />
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <h2 class="font-display text-base font-semibold text-ink">Aksi Cepat</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.tasks.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-on-primary hover:bg-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_task</span>
                <span>Buat Tugas</span>
            </a>
            <a href="{{ route('admin.schedules.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_month</span>
                <span>Atur Jadwal</span>
            </a>
            <a href="{{ route('admin.absensi-izin', ['tab' => 'izin']) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
                <span>Lihat Pengajuan Izin</span>
            </a>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-base font-semibold text-ink">Aktivitas Absensi Hari Ini</h2>
                <a href="{{ route('admin.absensi-izin') }}" class="text-xs font-medium text-primary hover:underline">Lihat semua</a>
            </div>
            @if ($todaySchedules->isEmpty())
                <p class="text-sm text-ink-muted">Belum ada jadwal kerja untuk hari ini.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($todaySchedules as $sched)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-medium text-ink truncate">{{ $sched->user->name }}</p>
                                <p class="text-xs text-ink-muted font-mono">
                                    {{ $sched->shift->name }} · {{ $sched->scheduled_start_at->format('H:i') }}–{{ $sched->scheduled_end_at->format('H:i') }}
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium shrink-0 {{ $sched->attendance ? 'bg-success-bg text-success' : 'bg-surface-low text-ink-muted' }}">
                                {{ $sched->attendance ? ucfirst($sched->attendance->status) : 'Belum Absen' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-base font-semibold text-ink">Pengajuan Izin Menunggu</h2>
                <a href="{{ route('admin.absensi-izin', ['tab' => 'izin']) }}" class="text-xs font-medium text-primary hover:underline">Kelola</a>
            </div>
            @if ($latestPendingLeaves->isEmpty())
                <p class="text-sm text-ink-muted">Tidak ada pengajuan izin yang menunggu keputusan.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($latestPendingLeaves as $leave)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-medium text-ink truncate">{{ $leave->user->name }}</p>
                                <p class="text-xs text-ink-muted font-mono">
                                    {{ ucfirst($leave->type) }} · {{ $leave->start_date->format('d M') }}–{{ $leave->end_date->format('d M Y') }}
                                </p>
                            </div>
                            <a href="{{ route('admin.leaves.show', $leave) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low shrink-0">
                                Tinjau
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
