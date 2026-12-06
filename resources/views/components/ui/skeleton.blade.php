@props(['rows' => 4, 'id' => 'data-skeleton'])

<div id="{{ $id }}" class="hidden space-y-3" aria-busy="true" aria-label="Memuat data...">
    @for ($i = 0; $i < $rows; $i++)
        <div class="rounded-xl border border-outline/60 bg-surface-card p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-3">
                <div class="skeleton-bar h-4 w-40 rounded-md"></div>
                <div class="skeleton-bar h-6 w-20 rounded-full"></div>
            </div>
            <div class="skeleton-bar h-3 w-2/3 rounded-md"></div>
        </div>
    @endfor
</div>
