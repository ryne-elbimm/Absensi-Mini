<x-layouts.admin title="Shift & Jadwal" subtitle="Atur jadwal kerja karyawan per tanggal dan periode">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline/60 pb-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[40px] items-center rounded-lg bg-secondary-container px-4 text-sm font-semibold text-on-secondary-container">
                Jadwal Kerja
            </a>
            <a href="{{ route('admin.shifts.index') }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
                Master Shift
            </a>
        </div>
        <a href="{{ route('admin.schedules.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            <span>Buat Jadwal</span>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.shift-jadwal') }}" class="rounded-xl border border-outline/60 bg-surface-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
        <select name="user_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Karyawan</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((string) $userId === (string) $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        <select name="department_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Bagian</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) $departmentId === (string) $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
        <select name="shift_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
            <option value="">Semua Shift</option>
            @foreach ($shifts as $shift)
                <option value="{{ $shift->id }}" @selected((string) $shiftId === (string) $shift->id)>{{ $shift->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-low px-4 text-sm font-medium text-ink hover:bg-surface cursor-pointer">
            Terapkan
        </button>
    </form>

    @if ($schedules->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center space-y-2">
            <p class="font-display text-base font-semibold text-ink">Belum ada jadwal pada rentang ini</p>
            <p class="text-sm text-ink-muted">Gunakan tombol "Buat Jadwal" untuk menjadwalkan satu atau beberapa karyawan.</p>
        </div>
    @else
        {{-- Mobile Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($schedules as $schedule)
                @php $locked = $schedule->attendance_exists || $schedule->task_assignments_exists || $schedule->leave_requests_exists; @endphp
                <div class="rounded-xl border border-outline/60 bg-surface-card p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-display text-base font-semibold text-ink">{{ $schedule->user->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">{{ $schedule->work_date->format('d M Y') }} · {{ $schedule->shift->name }}</p>
                        </div>
                        @if ($schedule->shift->is_overnight)
                            <span class="rounded-full bg-info-bg px-2 py-0.5 text-[11px] font-medium text-info">Malam</span>
                        @endif
                    </div>
                    <p class="text-xs font-mono text-ink-muted">
                        {{ $schedule->scheduled_start_at->format('d/m H:i') }} – {{ $schedule->scheduled_end_at->format('d/m H:i') }}
                    </p>
                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-outline/40">
                        <a href="{{ route('admin.schedules.show', $schedule) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink">Detail</a>
                        @if (! $locked)
                            <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex min-h-[36px] items-center rounded-lg bg-surface-low px-3 text-xs font-medium text-ink">Edit</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block rounded-xl border border-outline/60 bg-surface-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-outline/60 bg-surface-low text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Karyawan</th>
                        <th class="px-4 py-3">Bagian</th>
                        <th class="px-4 py-3">Shift</th>
                        <th class="px-4 py-3">Waktu Terjadwal</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline/40">
                    @foreach ($schedules as $schedule)
                        @php $locked = $schedule->attendance_exists || $schedule->task_assignments_exists || $schedule->leave_requests_exists; @endphp
                        <tr class="hover:bg-surface-low/50">
                            <td class="px-4 py-3 font-mono text-xs">{{ $schedule->work_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium text-ink">{{ $schedule->user->name }}</td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ $schedule->user->activeDepartments->pluck('name')->implode(', ') ?: '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span>{{ $schedule->shift->name }}</span>
                                @if ($schedule->shift->is_overnight)
                                    <span class="ml-1 rounded-full bg-info-bg px-2 py-0.5 text-[11px] font-medium text-info">Lintas Hari</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-ink-muted">
                                {{ $schedule->scheduled_start_at->format('d/m H:i') }} – {{ $schedule->scheduled_end_at->format('d/m H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.schedules.show', $schedule) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline/80 px-2.5 text-xs font-medium text-ink hover:bg-surface-low">Detail</a>
                                    @if (! $locked)
                                        <a href="{{ route('admin.schedules.edit', $schedule) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline/80 px-2.5 text-xs font-medium text-ink hover:bg-surface-low">Edit</a>
                                        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal kerja ini?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[36px] items-center rounded-lg border border-error/40 px-2.5 text-xs font-medium text-error hover:bg-error-bg/40 cursor-pointer">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-ink-muted px-2">Terkunci</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $schedules->links() }}</div>
    @endif
</x-layouts.admin>
