<x-layouts.admin :title="'Edit Jadwal: ' . $schedule->user->name" :subtitle="$schedule->work_date->format('d M Y')">
    <div class="max-w-xl rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6 space-y-4">
        @if ($hasHistoricalData)
            <x-ui.alert type="warning" message="Jadwal ini sudah memiliki data historis (absensi, tugas, atau izin) sehingga tidak dapat diubah atau dihapus." />
        @endif

        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <p class="text-xs text-ink-muted">Karyawan</p>
                <p class="text-sm font-semibold text-ink">{{ $schedule->user->name }} ({{ $schedule->user->identity_number }})</p>
            </div>

            <div>
                <label for="shift_id" class="block text-sm font-medium text-ink mb-1">Shift</label>
                <select id="shift_id" name="shift_id" @disabled($hasHistoricalData) class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                    @foreach ($shifts as $shift)
                        <option value="{{ $shift->id }}" @selected(old('shift_id', $schedule->shift_id) == $shift->id)>
                            {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="work_date" class="block text-sm font-medium text-ink mb-1">Tanggal Kerja</label>
                <input id="work_date" name="work_date" type="date" value="{{ old('work_date', $schedule->work_date->toDateString()) }}" @disabled($hasHistoricalData) class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
            </div>

            <div class="flex items-center gap-3 pt-2">
                @if (! $hasHistoricalData)
                    <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                        Simpan Perubahan
                    </button>
                @endif
                <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-outline px-4 text-sm font-medium text-ink hover:bg-surface-low">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</x-layouts.admin>
