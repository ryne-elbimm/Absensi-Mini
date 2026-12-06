<x-layouts.admin title="Buat Jadwal Kerja" subtitle="Penjadwalan satuan atau massal berdasarkan periode">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
            <h2 class="font-display text-base font-semibold text-ink">Jadwal Satuan (1 Karyawan, 1 Tanggal)</h2>
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="single_user_id" class="block text-sm font-medium text-ink mb-1">Karyawan (Member Aktif)</label>
                    <select id="single_user_id" name="user_id" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected(old('user_id') == $member->id)>
                                {{ $member->name }} ({{ $member->identity_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="single_shift_id" class="block text-sm font-medium text-ink mb-1">Shift</label>
                    <select id="single_shift_id" name="shift_id" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        <option value="">-- Pilih Shift --</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(old('shift_id') == $shift->id)>
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }}{{ $shift->is_overnight ? ' · Lintas Hari' : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="work_date" class="block text-sm font-medium text-ink mb-1">Tanggal Kerja</label>
                    <input id="work_date" name="work_date" type="date" value="{{ old('work_date', now()->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                </div>
                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Jadwal Satuan
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
            <h2 class="font-display text-base font-semibold text-ink">Jadwal Massal (Beberapa Karyawan & Periode)</h2>
            <form method="POST" action="{{ route('admin.schedules.store-bulk') }}" class="space-y-4">
                @csrf
                <div>
                    <p class="block text-sm font-medium text-ink mb-1.5">Pilih Karyawan</p>
                    <div class="max-h-48 overflow-y-auto rounded-lg border border-outline/70 p-2 space-y-1">
                        @foreach ($members as $member)
                            <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-ink hover:bg-surface-low cursor-pointer">
                                <input type="checkbox" name="user_ids[]" value="{{ $member->id }}" @checked(in_array($member->id, old('user_ids', []))) class="h-4 w-4 rounded border-outline text-primary">
                                <span>{{ $member->name }}</span>
                                <span class="text-xs font-mono text-ink-muted">({{ $member->identity_number }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="bulk_shift_id" class="block text-sm font-medium text-ink mb-1">Shift</label>
                    <select id="bulk_shift_id" name="shift_id" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        <option value="">-- Pilih Shift --</option>
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}">
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }}–{{ substr($shift->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-ink mb-1">Dari Tanggal</label>
                        <input id="start_date" name="start_date" type="date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-ink mb-1">Sampai Tanggal</label>
                        <input id="end_date" name="end_date" type="date" value="{{ old('end_date', now()->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    </div>
                </div>
                <button type="submit" class="w-full min-h-[44px] rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-on-primary cursor-pointer">
                    Simpan Jadwal Massal
                </button>
            </form>
        </section>
    </div>

    <div>
        <a href="{{ route('admin.shift-jadwal') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Kembali ke Daftar Jadwal</span>
        </a>
    </div>
</x-layouts.admin>
