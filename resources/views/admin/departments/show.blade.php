<x-layouts.admin :title="'Bagian Kerja: ' . $department->name" subtitle="Kelola penempatan aktif tanpa menghapus riwayat">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.bagian-kerja') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-outline bg-surface-card px-4 text-sm font-medium text-ink hover:bg-surface-low">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            <span>Semua Bagian Kerja</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-4">
            <h2 class="font-display text-base font-semibold text-ink">Member Aktif ({{ $activeMembers->count() }})</h2>

            <form method="POST" action="{{ route('admin.departments.assign-member', $department) }}" class="flex flex-col sm:flex-row gap-2">
                @csrf
                <select name="user_id" required class="flex-1 min-h-[44px] rounded-lg border border-outline bg-surface-card px-3 text-sm text-ink">
                    <option value="">-- Pilih Member untuk ditambahkan --</option>
                    @foreach ($availableMembers as $member)
                        <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->identity_number }})</option>
                    @endforeach
                </select>
                <button type="submit" class="min-h-[44px] rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-container cursor-pointer shrink-0">
                    Tempatkan
                </button>
            </form>

            @if ($activeMembers->isEmpty())
                <p class="text-sm text-ink-muted">Belum ada Member aktif di bagian kerja ini.</p>
            @else
                <ul class="divide-y divide-outline/40">
                    @foreach ($activeMembers as $member)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink truncate">{{ $member->name }}</p>
                                <p class="text-xs font-mono text-ink-muted">{{ $member->identity_number }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.departments.unassign-member', [$department, $member]) }}" onsubmit="return confirm('Lepas penempatan aktif member ini? Riwayat tetap tersimpan.');">
                                @csrf @method('DELETE')
                                <button type="submit" class="min-h-[36px] rounded-lg border border-error/40 px-3 text-xs font-medium text-error hover:bg-error-bg/40 cursor-pointer">
                                    Lepas
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink">Riwayat Penempatan</h2>
            @if ($history->isEmpty())
                <p class="text-sm text-ink-muted">Belum ada riwayat penempatan.</p>
            @else
                <ul class="divide-y divide-outline/40 text-sm">
                    @foreach ($history as $item)
                        <li class="py-2 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-medium text-ink">{{ $item->name }}</p>
                                <p class="text-xs font-mono text-ink-muted">
                                    {{ \Carbon\Carbon::parse($item->pivot->assigned_at)->format('d M Y H:i') }}
                                    @if ($item->pivot->unassigned_at)
                                        → {{ \Carbon\Carbon::parse($item->pivot->unassigned_at)->format('d M Y H:i') }}
                                    @endif
                                </p>
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->pivot->is_active ? 'bg-success-bg text-success' : 'bg-surface-low text-ink-muted' }}">
                                {{ $item->pivot->is_active ? 'Aktif' : 'Riwayat' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.admin>
