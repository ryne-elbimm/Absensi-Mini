<x-layouts.admin :title="'Absensi: ' . $schedule->user->name" :subtitle="$schedule->work_date->format('d M Y') . ' · ' . $schedule->shift->name">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.absensi-izin', ['date' => $schedule->work_date->toDateString()]) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke Daftar Absensi</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
            <h2 class="font-display text-base font-semibold text-ink">Entri / Koreksi Manual (Wajib Alasan)</h2>
            @php $att = $schedule->attendance; @endphp

            <form method="POST" action="{{ route('admin.attendances.manual', $schedule) }}" class="space-y-4" onsubmit="return confirm('Simpan perubahan absensi ini ke audit log?');">
                @csrf
                <div>
                    <label for="status" class="block text-sm font-medium text-ink mb-1">Status</label>
                    <select id="status" name="status" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        @foreach (['present' => 'Hadir', 'late' => 'Terlambat', 'leave' => 'Izin', 'sick' => 'Sakit', 'absent' => 'Alpha', 'incomplete' => 'Belum Check-out'] as $val => $label)
                            <option value="{{ $val }}" @selected(old('status', $att?->status ?? 'present') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="check_in_at" class="block text-sm font-medium text-ink mb-1">Waktu Check-in</label>
                        <input id="check_in_at" name="check_in_at" type="datetime-local" value="{{ old('check_in_at', $att?->check_in_at?->format('Y-m-d\TH:i')) }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                    <div>
                        <label for="check_out_at" class="block text-sm font-medium text-ink mb-1">Waktu Check-out</label>
                        <input id="check_out_at" name="check_out_at" type="datetime-local" value="{{ old('check_out_at', $att?->check_out_at?->format('Y-m-d\TH:i')) }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-sm font-medium text-ink mb-1">Catatan (Opsional)</label>
                    <input id="notes" name="notes" type="text" value="{{ old('notes', $att?->notes) }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                </div>

                <div>
                    <label for="reason" class="block text-sm font-medium text-ink mb-1">Alasan Koreksi / Entri Manual</label>
                    <textarea id="reason" name="reason" rows="2" required placeholder="Contoh: Karyawan lupa check-out saat pergantian shift" class="w-full rounded-lg border border-outline px-3 py-2 text-sm text-ink">{{ old('reason') }}</textarea>
                </div>

                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Koreksi Absensi
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Riwayat Audit Log</h2>
            @if (! $att || $att->logs->isEmpty())
                <p class="text-sm text-ink-muted">Belum ada catatan koreksi manual untuk jadwal ini.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($att->logs->sortByDesc('created_at') as $log)
                        <li class="py-3 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-ink">{{ $log->actor?->name ?? 'Admin' }} ({{ strtoupper($log->action) }})</span>
                                <span class="text-xs font-mono text-ink-muted">{{ $log->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <p class="text-xs text-ink-muted">Alasan: {{ $log->reason }}</p>
                            <p class="text-xs font-mono text-ink-muted">
                                Status baru: {{ $log->new_values['status'] ?? '-' }}
                                @if (!empty($log->previous_values))
                                    (sebelumnya: {{ $log->previous_values['status'] ?? '-' }})
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
