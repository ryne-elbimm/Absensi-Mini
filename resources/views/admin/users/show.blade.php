<x-layouts.admin :title="$user->name" :subtitle="$user->identity_number . ' · ' . ucfirst($user->role)">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.karyawan-akun') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Daftar Karyawan</span>
        </a>
        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
            <span>Edit Akun</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Informasi Akun</h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">NIP / ID</dt><dd class="font-mono text-ink">{{ $user->identity_number }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Nama</dt><dd class="text-ink">{{ $user->name }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Role</dt><dd class="text-ink">{{ ucfirst($user->role) }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Telepon</dt><dd class="font-mono text-ink">{{ $user->phone ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Email</dt><dd class="text-ink">{{ $user->email ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-ink-muted">Status</dt><dd class="text-ink">{{ $user->archived_at ? 'Diarsipkan' : ($user->is_active ? 'Aktif' : 'Nonaktif') }}</dd></div>
            </dl>
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Riwayat Bagian Kerja</h2>
            @if ($user->departments->isEmpty())
                <p class="text-sm text-ink-muted">Belum pernah ditempatkan di bagian kerja.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($user->departments as $dept)
                        <li class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-medium text-ink">{{ $dept->name }}</p>
                                <p class="text-xs font-mono text-ink-muted">
                                    Mulai: {{ \Carbon\Carbon::parse($dept->pivot->assigned_at)->format('d M Y') }}
                                    @if ($dept->pivot->unassigned_at)
                                        · Selesai: {{ \Carbon\Carbon::parse($dept->pivot->unassigned_at)->format('d M Y') }}
                                    @endif
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $dept->pivot->is_active ? 'bg-success-bg text-success' : 'bg-surface-low text-ink-muted' }}">
                                {{ $dept->pivot->is_active ? 'Aktif' : 'Riwayat' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <h2 class="font-display text-base font-semibold text-ink">Riwayat Jadwal Kerja (15 Terakhir)</h2>
        @if ($user->workSchedules->isEmpty())
            <p class="text-sm text-ink-muted">Belum ada jadwal kerja.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-outline/60 text-xs text-ink-muted">
                        <tr>
                            <th class="py-2 pr-4">Tanggal</th>
                            <th class="py-2 pr-4">Shift</th>
                            <th class="py-2">Rentang Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline/40">
                        @foreach ($user->workSchedules as $schedule)
                            <tr>
                                <td class="py-2 pr-4 font-mono text-xs">{{ $schedule->work_date->format('d M Y') }}</td>
                                <td class="py-2 pr-4">{{ $schedule->shift->name }}</td>
                                <td class="py-2 font-mono text-xs text-ink-muted">
                                    {{ $schedule->scheduled_start_at->format('d/m H:i') }} – {{ $schedule->scheduled_end_at->format('d/m H:i') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
