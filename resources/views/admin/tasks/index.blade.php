<x-layouts.admin title="Manajemen Tugas" subtitle="Buat tugas per shift & bagian kerja dengan distribusi otomatis">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.tugas') }}" class="flex flex-wrap items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" class="min-h-[44px] rounded-lg border border-outline px-3 text-sm font-mono text-ink">
            <select name="shift_id" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                <option value="">Semua Shift</option>
                @foreach ($shifts as $shift)
                    <option value="{{ $shift->id }}" @selected((string) $shiftId === (string) $shift->id)>{{ $shift->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
                Filter
            </button>
        </form>

        <a href="{{ route('admin.tasks.create') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-container">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_task</span>
            <span>Buat Tugas</span>
        </a>
    </div>

    @if ($tasks->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-8 text-center">
            <p class="text-sm text-ink-muted">Belum ada tugas pada tanggal dan shift ini.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($tasks as $task)
                <div class="rounded-xl border border-outline/60 bg-surface-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <h2 class="font-display text-base font-semibold text-ink">{{ $task->title }}</h2>
                        <p class="text-xs font-mono text-ink-muted">
                            {{ $task->task_date->format('d M Y') }} · {{ $task->shift->name }}
                        </p>
                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                            @foreach ($task->departments as $dept)
                                <span class="rounded-full bg-surface-low border border-outline/50 px-2.5 py-0.5 text-xs text-ink-muted">{{ $dept->name }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                            <p class="text-sm font-mono font-semibold text-ink">{{ $task->completed_assignments_count }} / {{ $task->total_assignments_count }}</p>
                            <p class="text-xs text-ink-muted">Selesai</p>
                        </div>
                        <a href="{{ route('admin.tasks.show', $task) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-outline px-3 text-xs font-medium text-ink hover:bg-surface-low">
                            Detail
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $tasks->links() }}</div>
    @endif
</x-layouts.admin>
