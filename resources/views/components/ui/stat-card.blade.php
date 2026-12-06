@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'analytics',
    'tone' => 'primary',
])

@php
    $iconWrap = match ($tone) {
        'accent' => 'bg-accent/10 text-accent',
        'warning' => 'bg-warning-bg text-warning',
        'success' => 'bg-success-bg text-success',
        default => 'bg-secondary-container text-on-secondary-container',
    };
@endphp

<div class="rounded-xl border border-outline/60 bg-surface-card p-4 sm:p-5 flex items-start justify-between gap-3">
    <div class="min-w-0">
        <p class="text-xs font-medium text-ink-muted">{{ $label }}</p>
        <p class="mt-1.5 font-display text-2xl sm:text-3xl font-bold tracking-tight text-ink font-mono">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1 text-xs text-ink-muted">{{ $hint }}</p>
        @endif
    </div>
    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $iconWrap }}">
        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $icon }}</span>
    </div>
</div>
