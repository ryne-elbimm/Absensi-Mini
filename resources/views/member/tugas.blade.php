<x-layouts.member title="Tugas" subtitle="Daftar tugas shift Anda (gabungan seluruh bagian kerja)">
    <form method="GET" action="{{ route('member.tugas') }}" class="flex items-center gap-2">
        <input type="date" name="date" value="{{ $date }}" class="flex-1 min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm font-mono text-ink">
        <button type="submit" class="min-h-[44px] rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low cursor-pointer">
            Lihat
        </button>
    </form>

    @if (! $schedule)
        <div class="rounded-xl border border-outline/60 bg-surface-card p-6 text-center space-y-1">
            <p class="font-display text-base font-semibold text-ink">Tidak ada jadwal pada tanggal ini</p>
            <p class="text-sm text-ink-muted">Tugas hanya muncul jika Anda memiliki jadwal kerja pada tanggal tersebut.</p>
        </div>
    @else
        <section class="rounded-xl border border-outline/60 bg-surface-card p-4 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-semibold text-ink">Shift {{ $schedule->shift->name }}</p>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isShiftComplete ? 'bg-success-bg text-success' : 'bg-warning-bg text-warning' }}">
                    {{ $total === 0 ? 'Belum ada tugas' : ($isShiftComplete ? 'Semua Selesai' : "{$completed} / {$total} Selesai") }}
                </span>
            </div>
        </section>

        @if ($assignments->isEmpty())
            <div class="rounded-xl border border-outline/60 bg-surface-card p-6 text-center">
                <p class="text-sm text-ink-muted">Tidak ada tugas yang ditugaskan untuk shift ini.</p>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach ($assignments as $assignment)
                    @php $done = $assignment->status === 'completed'; @endphp
                    <form method="POST" action="{{ route('member.tugas.toggle', $assignment) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-full min-h-[56px] rounded-xl border {{ $done ? 'border-success/40 bg-success-bg/30' : 'border-outline/70 bg-surface-card' }} p-4 text-left flex items-start gap-3.5 hover:border-primary transition-colors cursor-pointer">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md border {{ $done ? 'border-success bg-success text-on-primary' : 'border-outline bg-surface-card' }}">
                                @if ($done)
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                                @endif
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <p class="text-sm font-semibold {{ $done ? 'line-through text-ink-muted' : 'text-ink' }}">
                                    {{ $assignment->task->title }}
                                </p>
                                @if ($assignment->task->description)
                                    <p class="text-xs text-ink-muted">{{ $assignment->task->description }}</p>
                                @endif
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($assignment->task->departments as $dept)
                                        <span class="rounded-full bg-surface-low px-2 py-0.5 text-[11px] text-ink-muted">{{ $dept->name }}</span>
                                    @endforeach
                                </div>
                            </div>
                            <span class="text-xs font-medium shrink-0 {{ $done ? 'text-success' : 'text-warning' }}">
                                {{ $done ? 'Selesai' : 'Belum Selesai' }}
                            </span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    @endif
</x-layouts.member>
