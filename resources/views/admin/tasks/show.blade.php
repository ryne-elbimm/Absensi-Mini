<x-layouts.admin :title="$task->title" :subtitle="$task->task_date->format('d M Y') . ' · ' . $task->shift->name">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.tugas', ['date' => $task->task_date->toDateString()]) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Daftar Tugas</span>
        </a>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('admin.tasks.redistribute', $task) }}">
                @csrf
                <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
                    Sinkronkan Jadwal Baru
                </button>
            </form>
            <a href="{{ route('admin.tasks.edit', $task) }}" class="inline-flex min-h-[44px] items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary">
                Edit Tugas
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.stat-card label="Total Penerima" :value="$total" icon="group" tone="primary" />
        <x-ui.stat-card label="Selesai" :value="$completed" icon="check_circle" tone="success" />
        <x-ui.stat-card label="Belum Selesai" :value="$pending" icon="pending" tone="accent" />
    </div>

    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <h2 class="font-display text-base font-semibold text-ink">Progres Penyelesaian per Member</h2>
        @if ($task->assignments->isEmpty())
            <p class="text-sm text-ink-muted">Belum ada Member yang terjadwal cocok dengan shift dan bagian kerja target.</p>
        @else
            <ul class="divide-y divide-outline/40 text-sm">
                @foreach ($task->assignments as $assignment)
                    <li class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <p class="font-medium text-ink">{{ $assignment->user->name }}</p>
                            <p class="text-xs font-mono text-ink-muted">{{ $assignment->user->identity_number }}</p>
                        </div>
                        <div class="text-right">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $assignment->status === 'completed' ? 'bg-success-bg text-success' : 'bg-warning-bg text-warning' }}">
                                {{ $assignment->status === 'completed' ? 'Selesai' : 'Belum Selesai' }}
                            </span>
                            @if ($assignment->completed_at)
                                <p class="text-[11px] font-mono text-ink-muted mt-0.5">{{ $assignment->completed_at->format('d/m H:i') }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.admin>
