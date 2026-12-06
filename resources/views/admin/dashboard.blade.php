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
            hint="Progres tugas hari ini"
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
            <a href="{{ route('admin.tugas') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-on-primary hover:bg-primary-container transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_task</span>
                <span>Buat Tugas</span>
            </a>
            <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_month</span>
                <span>Atur Jadwal</span>
            </a>
            <a href="{{ route('admin.absensi-izin') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low transition-colors">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
                <span>Lihat Pengajuan Izin</span>
            </a>
        </div>
    </section>
</x-layouts.admin>
