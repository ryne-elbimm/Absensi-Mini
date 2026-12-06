<x-layouts.admin :title="'Edit: ' . $user->name" subtitle="Perbarui identitas, role, bagian kerja, atau reset password">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="identity_number" class="block text-sm font-medium text-ink mb-1">Nomor Identitas (NIP)</label>
                        <input id="identity_number" name="identity_number" type="text" value="{{ old('identity_number', $user->identity_number) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                    <div>
                        <label for="role" class="block text-sm font-medium text-ink mb-1">Role</label>
                        <select id="role" name="role" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                            <option value="member" @selected(old('role', $user->role) === 'member')>Member</option>
                            <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-ink mb-1">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="phone" class="block text-sm font-medium text-ink mb-1">No. Telepon</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-ink mb-1">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                    </div>
                </div>

                <div>
                    <p class="block text-sm font-medium text-ink mb-2">Bagian Kerja Aktif</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach ($departments as $department)
                            <label class="flex items-center gap-2 rounded-lg border border-outline/70 px-3 py-2 text-sm text-ink cursor-pointer min-h-[44px]">
                                <input type="checkbox" name="departments[]" value="{{ $department->id }}" @checked(in_array($department->id, old('departments', $selectedDepartmentIds))) class="h-4 w-4 rounded border-outline text-primary">
                                <span>{{ $department->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('admin.users.show', $user) }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-outline px-4 text-sm font-medium text-ink hover:bg-surface-low">
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
                <h2 class="font-display text-base font-semibold text-ink">Reset Password</h2>
                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="space-y-3" onsubmit="return confirm('Reset password untuk akun ini?');">
                    @csrf
                    <div>
                        <label for="reset_password" class="block text-xs font-medium text-ink mb-1">Password Baru</label>
                        <input id="reset_password" name="password" type="password" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                    </div>
                    <div>
                        <label for="reset_password_confirmation" class="block text-xs font-medium text-ink mb-1">Konfirmasi Password Baru</label>
                        <input id="reset_password_confirmation" name="password_confirmation" type="password" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                    </div>
                    <button type="submit" class="w-full min-h-[44px] rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-on-primary cursor-pointer">
                        Reset Password
                    </button>
                </form>
            </div>

            <div class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-2.5">
                <h2 class="font-display text-base font-semibold text-ink">Status Akun</h2>
                @if ($user->archived_at)
                    <form method="POST" action="{{ route('admin.users.restore', $user) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary cursor-pointer">Pulihkan Akun</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}" onsubmit="return confirm('Ubah status aktif akun ini?');">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-full min-h-[44px] rounded-lg border border-outline px-4 py-2 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
                            {{ $user->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.users.archive', $user) }}" onsubmit="return confirm('Arsipkan akun ini? Data historis tetap aman.');">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-full min-h-[44px] rounded-lg border border-error/40 px-4 py-2 text-sm font-medium text-error hover:bg-error-bg/40 cursor-pointer">
                            Arsipkan Akun
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
