<x-layouts.admin title="Master Shift" subtitle="Kelola kategori shift dan jam kerja (perubahan tidak mengubah jadwal historis)">
    <div class="flex items-center gap-2 border-b border-outline/60 pb-3">
        <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            Jadwal Kerja
        </a>
        <a href="{{ route('admin.shifts.index') }}" class="inline-flex min-h-[40px] items-center rounded-lg bg-secondary-container px-4 text-sm font-semibold text-on-secondary-container">
            Master Shift
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="rounded-xl border border-outline/60 bg-surface-card p-5 h-fit space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Tambah Shift</h2>
            <form method="POST" action="{{ route('admin.shifts.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-ink mb-1">Nama Shift</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Contoh: Pagi" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-ink mb-1">Jam Mulai</label>
                        <input id="start_time" name="start_time" type="time" value="{{ old('start_time', '07:00') }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                    <div>
                        <label for="end_time" class="block text-sm font-medium text-ink mb-1">Jam Selesai</label>
                        <input id="end_time" name="end_time" type="time" value="{{ old('end_time', '14:00') }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                </div>
                <p class="text-xs text-ink-muted">Jika jam selesai ≤ jam mulai, sistem otomatis menandai shift sebagai lintas tengah malam.</p>
                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Shift
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-3">
            @foreach ($shifts as $shift)
                <div class="rounded-xl border border-outline/60 bg-surface-card p-4 sm:p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-display text-base font-semibold text-ink">{{ $shift->name }}</h3>
                                @if ($shift->is_overnight)
                                    <span class="rounded-full bg-info-bg px-2.5 py-0.5 text-xs font-medium text-info">Lintas Tengah Malam</span>
                                @endif
                            </div>
                            <p class="text-sm font-mono text-ink-muted mt-0.5">
                                {{ substr($shift->start_time, 0, 5) }} – {{ substr($shift->end_time, 0, 5) }}
                            </p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $shift->is_active ? 'bg-success-bg text-success' : 'bg-error-bg text-error' }}">
                            {{ $shift->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <details class="border-t border-outline/40 pt-2">
                        <summary class="cursor-pointer text-xs font-medium text-primary">Edit Jam / Status Shift</summary>
                        <div class="mt-3 flex flex-col sm:flex-row gap-3">
                            <form method="POST" action="{{ route('admin.shifts.update', $shift) }}" class="flex-1 flex flex-wrap gap-2">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $shift->name }}" required class="min-h-[40px] flex-1 rounded-lg border border-outline px-3 text-xs text-ink">
                                <input type="time" name="start_time" value="{{ substr($shift->start_time, 0, 5) }}" required class="min-h-[40px] rounded-lg border border-outline px-2.5 text-xs font-mono text-ink">
                                <input type="time" name="end_time" value="{{ substr($shift->end_time, 0, 5) }}" required class="min-h-[40px] rounded-lg border border-outline px-2.5 text-xs font-mono text-ink">
                                <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-3 text-xs font-semibold text-on-primary cursor-pointer">Update</button>
                            </form>
                            <form method="POST" action="{{ route('admin.shifts.toggle-active', $shift) }}" onsubmit="return confirm('Ubah status aktif shift ini?');">
                                @csrf @method('PATCH')
                                <button type="submit" class="min-h-[40px] rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low cursor-pointer">
                                    {{ $shift->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.admin>
