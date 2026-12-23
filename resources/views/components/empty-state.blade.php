@props([
    'title',
    'description',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-lg border border-dashed border-gray-300 bg-surface px-5 py-7 text-center']) }}>
    @isset($icon)
        <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-lg bg-surface-subtle text-muted">
            {{ $icon }}
        </div>
    @else
        <div class="mb-2.5 flex h-9 w-9 items-center justify-center rounded-lg bg-surface-subtle text-muted" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
            </svg>
        </div>
    @endisset

    <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-xs leading-relaxed text-muted">{{ $description }}</p>

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>
