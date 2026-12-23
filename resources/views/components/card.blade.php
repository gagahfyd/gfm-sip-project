@props([
    'title' => null,
    'description' => null,
    'padded' => true,
    'centered' => false,
])

<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-lg border border-border bg-surface'.($centered ? ' flex flex-col' : '')]) }}>
    @if ($title || $description || isset($actions))
        <div class="flex flex-col gap-2.5 border-b border-border/80 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-semibold text-ink">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-xs text-muted">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-4 sm:p-5' => $padded, 'flex flex-1 flex-col justify-center' => $centered])>
        {{ $slot }}
    </div>
</section>
