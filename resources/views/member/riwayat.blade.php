<x-layouts.member title="Riwayat" subtitle="Riwayat absensi dan pengajuan izin Anda">
    <form method="GET" action="{{ route('member.riwayat') }}" class="flex items-center gap-2">
        <input type="month" name="month" value="{{ $month }}" class="flex-1 min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm font-mono text-ink">
        <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
            Filter
        </button>
    </form>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <h2 class="font-display text-base font-semibold text-ink">Riwayat Absensi</h2>
        @if ($schedules->isEmpty())
            <p class="text-sm text-ink-muted">Belum ada catatan jadwal pada bulan ini.</p>
        @else
            <ul class="divide-y divide-outline/40 text-sm">
                @foreach ($schedules as $sched)
                    <li class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium text-ink">{{ $sched->work_date->format('d M Y') }} · {{ $sched->shift->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">
                                Check-in: {{ $sched->attendance?->check_in_at?->format('H:i') ?? '-' }} ·
                                Check-out: {{ $sched->attendance?->check_out_at?->format('H:i') ?? ($sched->attendance?->check_in_at ? 'Belum check-out' : '-') }}
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium bg-surface-low text-ink-muted">
                            {{ $sched->attendance ? ucfirst($sched->attendance->status) : 'Belum Absen' }}
                        </span>
                    </li>
                @endforeach
            </ul>
            <div class="pt-2">{{ $schedules->links() }}</div>
        @endif
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display text-base font-semibold text-ink">Riwayat Pengajuan Izin</h2>
            <a href="{{ route('member.izin') }}" class="text-xs font-medium text-primary hover:underline">Kelola Izin</a>
        </div>
        @if ($leaveRequests->isEmpty())
            <p class="text-sm text-ink-muted">Belum ada pengajuan izin.</p>
        @else
            <ul class="divide-y divide-outline/40 text-sm">
                @foreach ($leaveRequests as $leave)
                    <li class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium text-ink">{{ ucfirst($leave->type) }}</p>
                            <p class="text-xs font-mono text-ink-muted">{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</p>
                        </div>
                        <a href="{{ route('member.izin.show', $leave) }}" class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $leave->status === 'approved' ? 'bg-success-bg text-success' : ($leave->status === 'rejected' ? 'bg-error-bg text-error' : 'bg-warning-bg text-warning') }}">
                            {{ $leave->status === 'pending' ? 'Menunggu' : ($leave->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.member>
