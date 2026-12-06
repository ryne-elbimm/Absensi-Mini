<x-layouts.admin title="Laporan Absensi" subtitle="Rekap kehadiran, ringkasan izin, dan ekspor Excel">
    <form method="GET" action="{{ route('admin.laporan') }}" data-skeleton-form data-skeleton-target="#report-skeleton" data-skeleton-hide="#report-results" class="rounded-xl border border-outline/60 bg-surface-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
        <select name="user_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Karyawan</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((string) $filters['user_id'] === (string) $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        <select name="department_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Bagian</option>
            @foreach ($departments as $dept)
                <option value="{{ $dept->id }}" @selected((string) $filters['department_id'] === (string) $dept->id)>{{ $dept->name }}</option>
            @endforeach
        </select>
        <select name="shift_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Shift</option>
            @foreach ($shifts as $shift)
                <option value="{{ $shift->id }}" @selected((string) $filters['shift_id'] === (string) $shift->id)>{{ $shift->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 min-h-[44px] rounded-lg border border-outline bg-surface-low px-3 text-sm font-medium text-ink hover:bg-surface cursor-pointer">
                Filter
            </button>
            <a href="{{ route('admin.laporan.export', array_filter($filters)) }}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-lg bg-primary px-3.5 text-sm font-semibold text-on-primary hover:bg-primary-container shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
                <span>Excel</span>
            </a>
        </div>
    </form>

    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <x-ui.stat-card label="Persentase Hadir" :value="$summary['attendance_rate'] . '%'" :hint="$summary['evaluated_count'] . ' jadwal selesai'" icon="percent" tone="primary" />
        <x-ui.stat-card label="Hadir" :value="$summary['present']" icon="check_circle" tone="success" />
        <x-ui.stat-card label="Terlambat" :value="$summary['late']" icon="schedule" tone="warning" />
        <x-ui.stat-card label="Izin" :value="$summary['leave']" icon="event_note" tone="primary" />
        <x-ui.stat-card label="Sakit" :value="$summary['sick']" icon="healing" tone="accent" />
        <x-ui.stat-card label="Tidak Hadir" :value="$summary['absent']" :hint="$summary['upcoming'] . ' belum berlangsung'" icon="cancel" tone="warning" />
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
        <span class="font-display font-semibold text-ink">Ringkasan Pengajuan Izin Periode Ini</span>
        <div class="flex flex-wrap gap-3 font-mono text-xs">
            <span class="rounded-full bg-warning-bg px-3 py-1 text-warning">Menunggu: {{ $leaveSummary['pending'] }}</span>
            <span class="rounded-full bg-success-bg px-3 py-1 text-success">Disetujui: {{ $leaveSummary['approved'] }}</span>
            <span class="rounded-full bg-error-bg px-3 py-1 text-error">Ditolak: {{ $leaveSummary['rejected'] }}</span>
        </div>
    </section>

    <x-ui.skeleton id="report-skeleton" :rows="4" />

    <div id="report-results" class="space-y-4">
    @if ($schedules->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
            <p class="text-sm text-ink-muted">Tidak ada data jadwal pada periode dan filter yang dipilih.</p>
        </div>
    @else
        <div class="space-y-3 md:hidden">
            @foreach ($schedules as $sched)
                @php
                    $att = $sched->attendance;
                    $status = $att?->status ?? ($sched->scheduled_end_at->lessThan(now()) ? 'absent' : 'terjadwal');
                @endphp
                <div class="rounded-xl border border-outline/60 bg-surface-card p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-display text-sm font-semibold text-ink">{{ $sched->user->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">{{ $sched->work_date->format('d M Y') }} · {{ $sched->shift->name }}</p>
                        </div>
                        <span class="rounded-full bg-surface-low px-2.5 py-0.5 text-xs font-medium text-ink">{{ ucfirst($status) }}</span>
                    </div>
                    <p class="text-xs font-mono text-ink-muted">
                        In: {{ $att?->check_in_at?->format('H:i') ?? '-' }} · Out: {{ $att?->check_out_at?->format('H:i') ?? '-' }}
                    </p>
                </div>
            @endforeach
        </div>

        <div class="hidden md:block rounded-xl border border-outline/60 bg-surface-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-outline/60 bg-surface-low text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Karyawan</th>
                        <th class="px-4 py-3">Bagian</th>
                        <th class="px-4 py-3">Shift</th>
                        <th class="px-4 py-3">Check-in</th>
                        <th class="px-4 py-3">Check-out</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline/40">
                    @foreach ($schedules as $sched)
                        @php
                            $att = $sched->attendance;
                            $status = $att?->status ?? ($sched->scheduled_end_at->lessThan(now()) ? 'absent' : 'terjadwal');
                        @endphp
                        <tr class="hover:bg-surface-low/50">
                            <td class="px-4 py-3 font-mono text-xs">{{ $sched->work_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-ink">{{ $sched->user->name }}</p>
                                <p class="text-xs font-mono text-ink-muted">{{ $sched->user->identity_number }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">{{ $sched->user->activeDepartments->pluck('name')->implode(', ') ?: '-' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $sched->shift->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $att?->check_in_at?->format('H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $att?->check_out_at?->format('H:i') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-surface-low px-2.5 py-0.5 text-xs font-medium text-ink">{{ ucfirst($status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.attendances.show', $sched) }}" class="text-xs font-medium text-primary hover:underline">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $schedules->links() }}</div>
    @endif
    </div>
</x-layouts.admin>
