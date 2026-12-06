<x-layouts.member title="Pengajuan Izin / Sakit" subtitle="Daftar pengajuan izin dan sakit Anda" backRoute="member.beranda">
    <a href="{{ route('member.izin.create') }}" class="inline-flex w-full min-h-[48px] items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-on-primary hover:bg-primary-container">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
        <span>Ajukan Izin / Sakit Baru</span>
    </a>

    @if ($leaveRequests->isEmpty())
        <div class="rounded-xl border border-outline/60 bg-surface-card p-6 text-center">
            <p class="text-sm text-ink-muted">Belum ada pengajuan izin atau sakit.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($leaveRequests as $leave)
                <a href="{{ route('member.izin.show', $leave) }}" class="block rounded-xl border border-outline/60 bg-surface-card p-4 hover:border-primary transition-colors space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display text-sm font-semibold text-ink">{{ ucfirst($leave->type) }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $leave->status === 'approved' ? 'bg-success-bg text-success' : ($leave->status === 'rejected' ? 'bg-error-bg text-error' : 'bg-warning-bg text-warning') }}">
                            {{ $leave->status === 'pending' ? 'Menunggu' : ($leave->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                        </span>
                    </div>
                    <p class="text-xs font-mono text-ink-muted">{{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}</p>
                    <p class="text-sm text-ink-muted line-clamp-2">{{ $leave->reason }}</p>
                </a>
            @endforeach
        </div>
        <div>{{ $leaveRequests->links() }}</div>
    @endif
</x-layouts.member>
