<x-layouts.member title="Detail Pengajuan" subtitle="Informasi status dan keputusan Admin" backRoute="member.izin">
    <section class="rounded-xl border border-outline/60 bg-surface-card p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-display text-base font-semibold text-ink">{{ ucfirst($leave->type) }}</h2>
            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $leave->status === 'approved' ? 'bg-success-bg text-success' : ($leave->status === 'rejected' ? 'bg-error-bg text-error' : 'bg-warning-bg text-warning') }}">
                {{ $leave->status === 'pending' ? 'Menunggu' : ($leave->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
            </span>
        </div>
        <p class="text-xs font-mono text-ink-muted">{{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}</p>
        <div class="rounded-lg bg-surface-low p-3 text-sm text-ink">
            {{ $leave->reason }}
        </div>
        @if ($leave->reviewed_at)
            <div class="border-t border-outline/40 pt-3 text-xs text-ink-muted space-y-1">
                <p>Ditinjau oleh: <span class="font-medium text-ink">{{ $leave->reviewer?->name }}</span> ({{ $leave->reviewed_at->format('d M Y H:i') }})</p>
                @if ($leave->review_note)
                    <p>Catatan: {{ $leave->review_note }}</p>
                @endif
            </div>
        @endif
    </section>
</x-layouts.member>
