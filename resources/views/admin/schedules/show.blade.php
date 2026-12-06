<x-layouts.admin :title="'Detail Jadwal: ' . $schedule->user->name" :subtitle="$schedule->work_date->format('d M Y') . ' · ' . $schedule->shift->name">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Daftar Jadwal</span>
        </a>
        @if (! $hasHistoricalData)
            <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
                <span>Edit Jadwal</span>
            </a>
        @endif
    </div>

    <div class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3 max-w-2xl">
        <dl class="space-y-2.5 text-sm">
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Karyawan</dt><dd class="font-medium text-ink">{{ $schedule->user->name }} ({{ $schedule->user->identity_number }})</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Bagian Kerja</dt><dd class="text-ink">{{ $schedule->user->activeDepartments->pluck('name')->implode(', ') ?: '-' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Shift</dt><dd class="text-ink">{{ $schedule->shift->name }} {{ $schedule->shift->is_overnight ? '(Lintas Tengah Malam)' : '' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Tanggal Kerja</dt><dd class="font-mono text-ink">{{ $schedule->work_date->format('d M Y') }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Mulai Terjadwal</dt><dd class="font-mono text-ink">{{ $schedule->scheduled_start_at->format('d M Y H:i') }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Selesai Terjadwal</dt><dd class="font-mono text-ink">{{ $schedule->scheduled_end_at->format('d M Y H:i') }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Status Absensi</dt><dd class="text-ink">{{ $schedule->attendance?->status ?? 'Belum ada catatan' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Tugas Terkait</dt><dd class="font-mono text-ink">{{ $schedule->taskAssignments->count() }} tugas</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-ink-muted">Dibuat oleh</dt><dd class="text-ink">{{ $schedule->creator?->name ?? '-' }}</dd></div>
        </dl>
    </div>
</x-layouts.admin>
