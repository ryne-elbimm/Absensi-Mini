<x-layouts.admin title="Bagian Kerja" subtitle="Kelola bagian kerja toko dan penempatan karyawan">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="rounded-xl border border-outline/60 bg-surface-card p-5 h-fit space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Tambah Bagian Kerja</h2>
            <form method="POST" action="{{ route('admin.departments.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-ink mb-1">Nama Bagian</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Contoh: Kasir" class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-ink mb-1">Deskripsi (Opsional)</label>
                    <textarea id="description" name="description" rows="2" class="w-full rounded-lg border border-outline px-3 py-2 text-sm text-ink">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Bagian Kerja
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 space-y-3">
            @if ($departments->isEmpty())
                <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
                    <p class="text-sm text-ink-muted">Belum ada bagian kerja terdaftar.</p>
                </div>
            @else
                @foreach ($departments as $department)
                    <div class="rounded-xl border border-outline/60 bg-surface-card p-4 sm:p-5 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-display text-base font-semibold text-ink">{{ $department->name }}</h3>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $department->is_active ? 'bg-success-bg text-success' : 'bg-error-bg text-error' }}">
                                        {{ $department->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <p class="text-xs text-ink-muted mt-0.5">{{ $department->description ?: 'Tanpa deskripsi' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-surface-low px-3 py-1.5 text-xs font-mono font-medium text-ink">
                                    {{ $department->active_users_count }} Member
                                </span>
                                <a href="{{ route('admin.departments.show', $department) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low">
                                    Kelola Member
                                </a>
                            </div>
                        </div>

                        <details class="border-t border-outline/40 pt-2">
                            <summary class="cursor-pointer text-xs font-medium text-primary">Edit / Ubah Status</summary>
                            <div class="mt-3 flex flex-col sm:flex-row gap-3">
                                <form method="POST" action="{{ route('admin.departments.update', $department) }}" class="flex-1 flex flex-col sm:flex-row gap-2">
                                    @csrf @method('PUT')
                                    <input type="text" name="name" value="{{ $department->name }}" required class="min-h-[40px] rounded-lg border border-outline px-3 text-xs text-ink">
                                    <input type="text" name="description" value="{{ $department->description }}" placeholder="Deskripsi" class="flex-1 min-h-[40px] rounded-lg border border-outline px-3 text-xs text-ink">
                                    <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-3 text-xs font-semibold text-on-primary cursor-pointer">Update</button>
                                </form>
                                <form method="POST" action="{{ route('admin.departments.toggle-active', $department) }}" onsubmit="return confirm('Ubah status aktif bagian kerja ini?');">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="min-h-[40px] rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low cursor-pointer">
                                        {{ $department->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </details>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</x-layouts.admin>
