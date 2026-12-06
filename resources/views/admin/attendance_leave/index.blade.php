<x-layouts.admin title="Absensi & Izin" subtitle="Pantau absensi harian, koreksi manual ber-audit, dan persetujuan izin">
    <div class="flex items-center gap-2 border-b border-outline/60 pb-3">
        <a href="{{ route('admin.absensi-izin', ['tab' => 'absensi']) }}"
           class="inline-flex min-h-[40px] items-center rounded-lg px-4 text-sm font-semibold {{ $tab === 'absensi' ? 'bg-secondary-container text-on-secondary-container' : 'border border-outline bg-surface-card text-ink hover:bg-surface-low' }}">
            Absensi
        </a>
        <a href="{{ route('admin.absensi-izin', ['tab' => 'izin']) }}"
           class="inline-flex min-h-[40px] items-center gap-2 rounded-lg px-4 text-sm font-semibold {{ $tab === 'izin' ? 'bg-secondary-container text-on-secondary-container' : 'border border-outline bg-surface-card text-ink hover:bg-surface-low' }}">
            <span>Pengajuan Izin</span>
            @if ($pendingLeavesCount > 0)
                <span class="rounded-full bg-warning-bg px-2 py-0.5 text-xs font-mono text-warning">{{ $pendingLeavesCount }}</span>
            @endif
        </a>
    </div>

    @if ($tab === 'absensi')
        <form method="GET" action="{{ route('admin.absensi-izin') }}" class="rounded-xl border border-outline/60 bg-surface-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
            <input type="hidden" name="tab" value="absensi">
            <input type="date" name="date" value="{{ $date }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
            <input type="search" name="q" value="{{ $search }}" placeholder="Nama / NIP..." class="min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
            <select name="department_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Bagian</option>
                @foreach ($departments as $dept)
                    <option value="{{ $dept->id }}" @selected((string) $departmentId === (string) $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
            <select name="shift_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Shift</option>
                @foreach ($shifts as $shift)
                    <option value="{{ $shift->id }}" @selected((string) $shiftId === (string) $shift->id)>{{ $shift->name }}</option>
                @endforeach
            </select>
            <select name="attendance_status" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Status</option>
                <option value="present" @selected($attendanceStatus === 'present')>Hadir</option>
                <option value="late" @selected($attendanceStatus === 'late')>Terlambat</option>
                <option value="leave" @selected($attendanceStatus === 'leave')>Izin</option>
                <option value="sick" @selected($attendanceStatus === 'sick')>Sakit</option>
                <option value="absent" @selected($attendanceStatus === 'absent')>Alpha</option>
                <option value="none" @selected($attendanceStatus === 'none')>Belum Absen</option>
            </select>
            <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-low px-4 text-sm font-medium text-ink hover:bg-surface cursor-pointer">
                Filter
            </button>
        </form>

        @if ($schedules->isEmpty())
            <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
                <p class="text-sm text-ink-muted">Tidak ada jadwal kerja untuk filter yang dipilih.</p>
            </div>
        @else
            <div class="rounded-xl border border-outline/60 bg-surface-card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-outline/60 bg-surface-low text-xs font-semibold text-ink-muted">
                        <tr>
                            <th class="px-4 py-3">Karyawan</th>
                            <th class="px-4 py-3">Shift</th>
                            <th class="px-4 py-3">Check-in</th>
                            <th class="px-4 py-3">Check-out</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline/40">
                        @foreach ($schedules as $sched)
                            @php $att = $sched->attendance; @endphp
                            <tr class="hover:bg-surface-low/50">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ink">{{ $sched->user->name }}</p>
                                    <p class="text-xs font-mono text-ink-muted">{{ $sched->user->identity_number }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <p class="font-medium text-ink">{{ $sched->shift->name }}</p>
                                    <p class="font-mono text-ink-muted">{{ $sched->scheduled_start_at->format('H:i') }}–{{ $sched->scheduled_end_at->format('H:i') }}</p>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $att?->check_in_at?->format('H:i') ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $att?->check_out_at?->format('H:i') ?? ($att?->check_in_at ? 'Belum check-out' : '-') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $att ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-low text-ink-muted' }}">
                                        {{ $att ? ucfirst($att->status) : 'Belum Absen' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.attendances.show', $sched) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low">
                                        Detail / Koreksi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div>{{ $schedules->links() }}</div>
        @endif
    @else
        <form method="GET" action="{{ route('admin.absensi-izin') }}" class="rounded-xl border border-outline/60 bg-surface-card p-4 grid grid-cols-1 sm:grid-cols-4 gap-2.5">
            <input type="hidden" name="tab" value="izin">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / NIP..." class="min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
            <select name="leave_status" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Status</option>
                <option value="pending" @selected($leaveStatus === 'pending')>Menunggu</option>
                <option value="approved" @selected($leaveStatus === 'approved')>Disetujui</option>
                <option value="rejected" @selected($leaveStatus === 'rejected')>Ditolak</option>
            </select>
            <select name="leave_type" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Jenis</option>
                <option value="izin" @selected($leaveType === 'izin')>Izin</option>
                <option value="sakit" @selected($leaveType === 'sakit')>Sakit</option>
            </select>
            <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-low px-4 text-sm font-medium text-ink hover:bg-surface cursor-pointer">
                Filter
            </button>
        </form>

        @if ($leaveRequests->isEmpty())
            <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
                <p class="text-sm text-ink-muted">Belum ada pengajuan izin atau sakit.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($leaveRequests as $leave)
                    <div class="rounded-xl border border-outline/60 bg-surface-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2">
                                <p class="font-display text-base font-semibold text-ink">{{ $leave->user->name }}</p>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium bg-info-bg text-info">{{ ucfirst($leave->type) }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $leave->status === 'approved' ? 'bg-success-bg text-success' : ($leave->status === 'rejected' ? 'bg-error-bg text-error' : 'bg-warning-bg text-warning') }}">
                                    {{ $leave->status === 'pending' ? 'Menunggu' : ($leave->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                                </span>
                            </div>
                            <p class="text-xs font-mono text-ink-muted">
                                {{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}
                            </p>
                            <p class="text-sm text-ink-muted line-clamp-1">{{ $leave->reason }}</p>
                        </div>
                        <a href="{{ route('admin.leaves.show', $leave) }}" class="inline-flex min-h-[40px] items-center justify-center rounded-lg border border-outline px-4 text-xs font-medium text-ink hover:bg-surface-low shrink-0">
                            Detail & Keputusan
                        </a>
                    </div>
                @endforeach
            </div>
            <div>{{ $leaveRequests->links() }}</div>
        @endif
    @endif
</x-layouts.admin>
