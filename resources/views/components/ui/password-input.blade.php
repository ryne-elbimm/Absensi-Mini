@props([
    'id',
    'name',
    'placeholder' => 'Masukkan password',
    'required' => false,
    'autocomplete' => 'current-password',
])

<div class="relative" data-password-wrapper>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="password"
        @if ($required) required @endif
        autocomplete="{{ $autocomplete }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->merge(['class' => 'w-full min-h-[44px] rounded-lg border border-outline bg-surface-card pl-3.5 pr-12 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-primary focus:outline-none']) }}
    >
    <button
        type="button"
        data-password-toggle
        aria-label="Tampilkan password"
        aria-pressed="false"
        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-ink-muted hover:text-ink transition-colors cursor-pointer"
    >
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
    </button>
</div>
