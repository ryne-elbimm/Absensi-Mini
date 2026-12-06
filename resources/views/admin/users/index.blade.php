<x-layouts.admin title="Karyawan & Akun" subtitle="Kelola data karyawan, akun login, role, dan status aktif">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.karyawan-akun') }}" data-skeleton-form data-skeleton-target="#users-skeleton" data-skeleton-hide="#users-results" class="flex flex-wrap items-center gap-2 flex-1">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau NIP..."
                class="min-h-[44px] w-full sm:w-56 rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink focus:border-primary focus:outline-none"
            >
            <select name="role" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink focus:border-primary focus:outline-none">
                <option value="">Semua Role</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
                <option value="member" @selected($role === 'member')>Member</option>
            </select>
            <select name="status" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink focus:border-primary focus:outline-none">
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                <option value="archived" @selected($status === 'archived')>Arsip</option>
                <option value="all" @selected($status === 'all')>Semua</option>
            </select>
            <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
                Filter
            </button>
        </form>

        <a href="{{ route('admin.users.create') }}" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
            <span>Tambah Akun</span>
        </a>
    </div>

    <x-ui.skeleton id="users-skeleton" :rows="4" />

    <div id="users-results" class="space-y-3">
    @if ($users->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center space-y-2">
            <p class="font-display text-base font-semibold text-ink">Tidak ada data karyawan</p>
            <p class="text-sm text-ink-muted">Coba ubah filter pencarian atau tambahkan akun karyawan baru.</p>
        </div>
    @else
        {{-- Mobile Card List --}}
        <div class="space-y-3 md:hidden">
            @foreach ($users as $user)
                <div class="rounded-xl border border-outline/60 bg-surface-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-display text-base font-semibold text-ink truncate">{{ $user->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">{{ $user->identity_number }}</p>
                        </div>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->isAdmin() ? 'bg-warning-bg text-warning' : 'bg-secondary-container text-on-secondary-container' }}">
                            {{ ucfirst($user->role) }}
                        </span>
                    </div>
                    <div class="text-xs text-ink-muted">
                        Bagian: {{ $user->activeDepartments->isNotEmpty() ? $user->activeDepartments->pluck('name')->implode(', ') : '-' }}
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-outline/40">
                        <span class="text-xs font-medium {{ $user->archived_at ? 'text-ink-muted' : ($user->is_active ? 'text-success' : 'text-error') }}">
                            {{ $user->archived_at ? 'Diarsipkan' : ($user->is_active ? 'Aktif' : 'Nonaktif') }}
                        </span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.users.show', $user) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink">Detail</a>
                            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-[40px] items-center rounded-lg bg-surface-low px-3 text-xs font-medium text-ink">Edit</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block rounded-xl border border-outline/60 bg-surface-card overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-outline/60 bg-surface-low text-xs font-semibold text-ink-muted">
                    <tr>
                        <th class="px-4 py-3">NIP / ID</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Bagian Kerja</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline/40">
                    @foreach ($users as $user)
                        <tr class="hover:bg-surface-low/50">
                            <td class="px-4 py-3 font-mono text-xs text-ink">{{ $user->identity_number }}</td>
                            <td class="px-4 py-3 font-medium text-ink">{{ $user->name }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->isAdmin() ? 'bg-warning-bg text-warning' : 'bg-secondary-container text-on-secondary-container' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-ink-muted">
                                {{ $user->activeDepartments->isNotEmpty() ? $user->activeDepartments->pluck('name')->implode(', ') : '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($user->archived_at)
                                    <span class="inline-flex rounded-full bg-surface-low px-2.5 py-0.5 text-xs font-medium text-ink-muted">Arsip</span>
                                @elseif ($user->is_active)
                                    <span class="inline-flex rounded-full bg-success-bg px-2.5 py-0.5 text-xs font-medium text-success">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-error-bg px-2.5 py-0.5 text-xs font-medium text-error">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.users.show', $user) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline/80 px-2.5 text-xs font-medium text-ink hover:bg-surface-low">Detail</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex min-h-[36px] items-center rounded-lg border border-outline/80 px-2.5 text-xs font-medium text-ink hover:bg-surface-low">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $users->links() }}</div>
    @endif
    </div>
</x-layouts.admin>
