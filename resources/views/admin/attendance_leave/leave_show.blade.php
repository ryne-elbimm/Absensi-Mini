<x-layouts.admin :title="'Pengajuan Izin: ' . $leave->user->name" :subtitle="ucfirst($leave->type) . ' · ' . $leave->start_date->format('d M Y') . ' – ' . $leave->end_date->format('d M Y')">
    <div>
        <a href="{{ route('admin.absensi-izin', ['tab' => 'izin']) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke Pengajuan Izin</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Detail Pengajuan</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Karyawan</dt><dd class="font-medium text-ink">{{ $leave->user->name }} ({{ $leave->user->identity_number }})</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Jenis</dt><dd class="text-ink">{{ ucfirst($leave->type) }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Rentang Tanggal</dt><dd class="font-mono text-ink">{{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Status</dt><dd class="font-semibold text-ink">{{ $leave->status === 'pending' ? 'Menunggu' : ($leave->status === 'approved' ? 'Disetujui' : 'Ditolak') }}</dd></div>
                <div>
                    <dt class="text-ink-muted mb-1">Alasan</dt>
                    <dd class="rounded-lg bg-surface-low p-3 text-ink">{{ $leave->reason }}</dd>
                </div>
                @if ($leave->reviewed_at)
                    <div class="flex justify-between gap-2"><dt class="text-ink-muted">Ditinjau oleh</dt><dd class="text-ink">{{ $leave->reviewer?->name }} ({{ $leave->reviewed_at->format('d M Y H:i') }})</dd></div>
                @endif
                @if ($leave->review_note)
                    <div class="flex justify-between gap-2"><dt class="text-ink-muted">Catatan Admin</dt><dd class="text-ink">{{ $leave->review_note }}</dd></div>
                @endif
            </dl>
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
            <h2 class="font-display text-base font-semibold text-ink">Jadwal Terdampak ({{ $affectedSchedules->count() }})</h2>
            @if ($affectedSchedules->isEmpty())
                <p class="text-sm text-ink-muted">Tidak ada jadwal kerja yang terdaftar pada rentang tanggal ini.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($affectedSchedules as $sched)
                        <li class="py-2 flex items-center justify-between gap-2">
                            <span>{{ $sched->work_date->format('d M Y') }} · {{ $sched->shift->name }}</span>
                            <span class="text-xs font-mono text-ink-muted">{{ $sched->attendance?->status ?? 'Belum ada absensi' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($leave->status === 'pending')
                <div class="border-t border-outline/50 pt-4 space-y-3">
                    <form method="POST" action="{{ route('admin.leaves.approve', $leave) }}" class="space-y-2" onsubmit="return confirm('Setujui pengajuan izin ini?');">
                        @csrf
                        <input type="text" name="review_note" placeholder="Catatan persetujuan (opsional)" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                            Setujui Izin
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.leaves.reject', $leave) }}" class="space-y-2" onsubmit="return confirm('Tolak pengajuan izin ini?');">
                        @csrf
                        <input type="text" name="review_note" placeholder="Alasan penolakan (opsional)" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                        <button type="submit" class="w-full min-h-[44px] rounded-lg border border-error/50 px-4 py-2 text-sm font-semibold text-error hover:bg-error-bg/40 cursor-pointer">
                            Tolak Izin
                        </button>
                    </form>
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
