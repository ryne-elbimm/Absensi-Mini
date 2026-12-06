<button
    type="button"
    data-theme-toggle
    aria-label="Ubah tema tampilan"
    aria-pressed="false"
    {{ $attributes->merge(['class' => 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-0 bg-transparent p-0 text-ink-muted hover:bg-transparent hover:text-ink active:scale-90 transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary cursor-pointer']) }}
>
    <span data-theme-icon class="material-symbols-outlined text-[20px]" aria-hidden="true">dark_mode</span>
</button>
