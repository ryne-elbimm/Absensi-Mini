<x-layouts.admin title="Pengaturan" subtitle="Konfigurasi dasar toko dan kebijakan waktu absensi">
    <div class="max-w-2xl rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6">
        <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="space-y-4">
            @csrf @method('PUT')

            <div>
                <label for="store_name" class="block text-sm font-medium text-ink mb-1">Nama Toko</label>
                <input id="store_name" name="store_name" type="text" value="{{ old('store_name', $storeName) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
                @error('store_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="checkin_window_before_minutes" class="block text-sm font-medium text-ink mb-1">Buka Check-in (Menit Sebelum)</label>
                    <input id="checkin_window_before_minutes" name="checkin_window_before_minutes" type="number" min="0" max="240" value="{{ old('checkin_window_before_minutes', $checkinBefore) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    @error('checkin_window_before_minutes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="late_tolerance_minutes" class="block text-sm font-medium text-ink mb-1">Toleransi Terlambat (Menit)</label>
                    <input id="late_tolerance_minutes" name="late_tolerance_minutes" type="number" min="0" max="120" value="{{ old('late_tolerance_minutes', $lateTolerance) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    @error('late_tolerance_minutes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="checkout_window_after_minutes" class="block text-sm font-medium text-ink mb-1">Batas Check-out (Menit Sesudah)</label>
                    <input id="checkout_window_after_minutes" name="checkout_window_after_minutes" type="number" min="15" max="480" value="{{ old('checkout_window_after_minutes', $checkoutAfter) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                    @error('checkout_window_after_minutes') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-xs text-ink-muted">
                Perubahan pengaturan langsung berlaku pada validasi check-in dan check-out Member, tanpa mengubah catatan absensi historis yang sudah tersimpan.
            </p>

            <div class="pt-2">
                <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container transition-colors cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</x-layouts.admin>
