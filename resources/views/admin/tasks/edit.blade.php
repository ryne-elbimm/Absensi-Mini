<x-layouts.admin :title="'Edit Tugas: ' . $task->title" :subtitle="$task->task_date->format('d M Y')">
    <div class="max-w-2xl rounded-xl border border-outline/60 bg-surface-card p-5 sm:p-6">
        <form method="POST" action="{{ route('admin.tasks.update', $task) }}" class="space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="title" class="block text-sm font-medium text-ink mb-1">Judul Tugas</label>
                <input id="title" name="title" type="text" value="{{ old('title', $task->title) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm text-ink">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-ink mb-1">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="w-full rounded-lg border border-outline px-3 py-2 text-sm text-ink">{{ old('description', $task->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="task_date" class="block text-sm font-medium text-ink mb-1">Tanggal Tugas</label>
                    <input id="task_date" name="task_date" type="date" value="{{ old('task_date', $task->task_date->toDateString()) }}" required class="w-full min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
                </div>
                <div>
                    <label for="shift_id" class="block text-sm font-medium text-ink mb-1">Shift Target</label>
                    <select id="shift_id" name="shift_id" required class="w-full min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(old('shift_id', $task->shift_id) == $shift->id)>{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <p class="block text-sm font-medium text-ink mb-2">Bagian Kerja Target</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach ($departments as $dept)
                        <label class="flex items-center gap-2 rounded-lg border border-outline/70 px-3 py-2 text-sm text-ink cursor-pointer min-h-[44px]">
                            <input type="checkbox" name="departments[]" value="{{ $dept->id }}" @checked(in_array($dept->id, old('departments', $selectedDepartmentIds))) class="h-4 w-4 rounded border-outline text-primary">
                            <span>{{ $dept->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.tasks.show', $task) }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-outline px-4 text-sm font-medium text-ink hover:bg-surface-low">
                    Batal
                </a>
            </div>
        </form>
    </div>
</x-layouts.admin>
