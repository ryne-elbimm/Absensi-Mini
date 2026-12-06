<x-layouts.admin title="Tambah Karyawan & Akun" subtitle="Buat akun Member atau Admin baru">
    <div class="max-w-2xl rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6">
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="identity_number" class="block text-sm font-medium text-ink mb-1">Nomor Identitas (NIP)</label>
                    <input id="identity_number" name="identity_number" type="text" value="{{ old('identity_number') }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    @error('identity_number') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="role" class="block text-sm font-medium text-ink mb-1">Role</label>
                    <select id="role" name="role" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        <option value="member" @selected(old('role', 'member') === 'member')>Member</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                    @error('role') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-ink mb-1">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                @error('name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-sm font-medium text-ink mb-1">No. Telepon (Opsional)</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-ink mb-1">Email (Opsional)</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                    @error('email') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-sm font-medium text-ink mb-1">Password Awal</label>
                    <input id="password" name="password" type="password" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                    @error('password') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-ink mb-1">Konfirmasi Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-ink mb-2">Bagian Kerja</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach ($departments as $department)
                        <label class="flex items-center gap-2 rounded-lg border border-outline/70 px-3 py-2 text-sm text-ink cursor-pointer min-h-[44px]">
                            <input type="checkbox" name="departments[]" value="{{ $department->id }}" @checked(in_array($department->id, old('departments', []))) class="h-4 w-4 rounded border-outline text-primary">
                            <span>{{ $department->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Akun
                </button>
                <a href="{{ route('admin.karyawan-akun') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-outline px-4 text-sm font-medium text-ink hover:bg-surface-low">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-layouts.admin>
