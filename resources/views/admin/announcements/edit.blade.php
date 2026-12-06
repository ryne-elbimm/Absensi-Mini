<x-layouts.admin :title="'Edit Pengumuman'" :subtitle="$announcement->title">
    <div class="max-w-2xl rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6">
        <form method="POST" action="{{ route('admin.announcements.update', $announcement) }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="title" class="block text-sm font-medium text-ink mb-1">Judul Pengumuman</label>
                <input id="title" name="title" type="text" value="{{ old('title', $announcement->title) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
            </div>
            <div>
                <label for="content" class="block text-sm font-medium text-ink mb-1">Isi Pengumuman</label>
                <textarea id="content" name="content" rows="5" required class="w-full rounded-lg border border-outline px-3 py-2 text-sm text-ink">{{ old('content', $announcement->content) }}</textarea>
            </div>
            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.pengumuman') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-outline px-4 text-sm font-medium text-ink hover:bg-surface-low">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-layouts.admin>
