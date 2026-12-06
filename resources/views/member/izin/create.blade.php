<x-layouts.member title="Ajukan Izin / Sakit" subtitle="Isi rentang tanggal dan alasan pengajuan" backRoute="member.izin">
    <div class="rounded-xl border border-outline/60 bg-surface-card p-5">
        <form method="POST" action="{{ route('member.izin.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="type" class="block text-sm font-medium text-ink mb-1">Jenis Pengajuan</label>
                <select id="type" name="type" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                    <option value="izin" @selected(old('type') === 'izin')>Izin</option>
                    <option value="sakit" @selected(old('type') === 'sakit')>Sakit</option>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="start_date" class="block text-sm font-medium text-ink mb-1">Tanggal Mulai</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', now()->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                </div>
                <div>
                    <label for="end_date" class="block text-sm font-medium text-ink mb-1">Tanggal Selesai</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', now()->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                </div>
            </div>
            <div>
                <label for="reason" class="block text-sm font-medium text-ink mb-1">Alasan</label>
                <textarea id="reason" name="reason" rows="4" required placeholder="Jelaskan alasan izin atau sakit..." class="w-full rounded-lg border border-outline px-3 py-2 text-sm text-ink">{{ old('reason') }}</textarea>
            </div>
            <button type="submit" class="w-full min-h-[48px] rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                Kirim Pengajuan
            </button>
        </form>
    </div>
</x-layouts.member>
