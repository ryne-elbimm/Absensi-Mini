@props(['type' => 'info', 'message' => null])

@php
    $styles = match ($type) {
        'success' => 'bg-success-bg border-success/30 text-on-secondary-container',
        'error' => 'bg-error-bg border-error/30 text-error',
        'warning' => 'bg-warning-bg border-warning/30 text-warning',
        default => 'bg-info-bg border-info/30 text-info',
    };
    $icon = match ($type) {
        'success' => 'check_circle',
        'error' => 'error',
        'warning' => 'warning',
        default => 'info',
    };
@endphp

@if ($message || $slot->isNotEmpty())
    <div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {$styles}"]) }} role="alert">
        <span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5" aria-hidden="true">{{ $icon }}</span>
        <div class="min-w-0 flex-1">
            {{ $message ?? $slot }}
        </div>
    </div>
@endif
