<x-layouts.member title="Absensi" subtitle="Check-in dan Check-out sesuai jadwal kerja">
    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display text-base font-semibold text-ink">Jadwal Aktif</h2>
            <span class="text-xs font-mono text-ink-muted">{{ now()->translatedFormat('d M Y') }} · {{ now()->format('H:i') }} WIB</span>
        </div>

        @if (! $activeSchedule)
            <div class="rounded-lg bg-surface-low p-4 text-center space-y-1">
                <p class="text-sm font-medium text-ink">Tidak ada jadwal kerja aktif hari ini</p>
                <p class="text-xs text-ink-muted">Hubungi Admin jika Anda seharusnya terjadwal hari ini.</p>
            </div>
        @else
            @php $att = $activeSchedule->attendance; @endphp
            <div class="rounded-lg bg-surface-low p-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-display text-base font-semibold text-ink">{{ $activeSchedule->shift->name }}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $att ? 'bg-secondary-container text-on-secondary-container' : 'bg-info-bg text-info' }}">
                        @if (! $att)
                            Belum Absen
                        @elseif ($att->check_in_at && ! $att->check_out_at)
                            Sudah Check-in
                        @elseif ($att->check_out_at)
                            Selesai ({{ ucfirst($att->status) }})
                        @else
                            {{ ucfirst($att->status) }}
                        @endif
                    </span>
                </div>
                <p class="text-xs font-mono text-ink-muted">
                    Jadwal: {{ $activeSchedule->scheduled_start_at->format('d M H:i') }} – {{ $activeSchedule->scheduled_end_at->format('d M H:i') }}
                </p>
                @if ($att)
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-outline/40 text-xs font-mono">
                        <div>
                            <span class="text-ink-muted block font-sans">Check-in</span>
                            <span class="text-ink font-semibold">{{ $att->check_in_at?->format('H:i:s') ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-ink-muted block font-sans">Check-out</span>
                            <span class="text-ink font-semibold">{{ $att->check_out_at?->format('H:i:s') ?? 'Belum check-out' }}</span>
                        </div>
                    </div>
                @endif
            </div>

            @if ($checkInWindow && $checkInWindow['message'])
                @php
                    $alertType = match ($checkInWindow['state']) {
                        'late_allowed' => 'warning',
                        'expired' => 'error',
                        default => 'info',
                    };
                @endphp
                <x-ui.alert :type="$alertType" :message="$checkInWindow['message']" />
            @endif

            @if ($checkInWindow && $checkInWindow['can_check_in'])
                <form method="POST" action="{{ route('member.absensi.check-in', $activeSchedule) }}" onsubmit="this.querySelector('button').disabled=true;">
                    @csrf
                    <button type="submit" class="w-full min-h-[48px] rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary hover:bg-primary-container transition-colors cursor-pointer disabled:opacity-60">
                        Check-in Sekarang
                    </button>
                </form>
            @elseif ($att && $att->check_in_at !== null && $att->check_out_at === null)
                <form method="POST" action="{{ route('member.absensi.check-out', $activeSchedule) }}" onsubmit="this.querySelector('button').disabled=true;">
                    @csrf
                    <button type="submit" class="w-full min-h-[48px] rounded-lg bg-accent px-4 py-3 text-sm font-semibold text-on-primary transition-colors cursor-pointer disabled:opacity-60">
                        Check-out Sekarang
                    </button>
                </form>
            @endif
        @endif
    </section>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display text-base font-semibold text-ink">Absensi Terakhir</h2>
            <a href="{{ route('member.riwayat') }}" class="text-xs font-medium text-primary hover:underline">Lihat semua</a>
        </div>
        @if ($recentSchedules->isEmpty())
            <p class="text-sm text-ink-muted">Belum ada riwayat jadwal.</p>
        @else
            <ul class="divide-y divide-outline/40 text-sm">
                @foreach ($recentSchedules as $sched)
                    <li class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium text-ink">{{ $sched->work_date->format('d M Y') }} · {{ $sched->shift->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">
                                In: {{ $sched->attendance?->check_in_at?->format('H:i') ?? '-' }} · Out: {{ $sched->attendance?->check_out_at?->format('H:i') ?? '-' }}
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium bg-surface-low text-ink-muted">
                            {{ $sched->attendance ? ucfirst($sched->attendance->status) : 'Belum Absen' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.member>
