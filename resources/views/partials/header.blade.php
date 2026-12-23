@php
    $user = auth()->user();
    $role = $user?->role;

    $roleDisplayLabel = match ($role) {
        \App\Enums\UserRole::ADMIN => 'Staf Administrasi',
        \App\Enums\UserRole::DIREKTUR => 'Direktur',
        \App\Enums\UserRole::PENERIMA_LAPANGAN => 'Staf Lapangan',
        default => $role?->label() ?? '',
    };

    $userName = trim((string) ($user?->nama ?? $user?->name ?? ''));
    $showHeaderRole = $roleDisplayLabel !== ''
        && mb_strtolower($userName) !== mb_strtolower($roleDisplayLabel);
@endphp

<header class="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between gap-4 border-b border-border bg-surface px-4 sm:px-6 lg:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            x-on:click="sidebarOpen = true"
            x-bind:aria-expanded="sidebarOpen.toString()"
            aria-controls="app-sidebar"
            aria-label="Buka menu navigasi"
            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-border bg-surface text-ink hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-navy lg:hidden"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        <div class="flex min-w-0 items-center gap-2 lg:hidden">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-accent text-[11px] font-bold text-ink">
                GFM
            </span>
            <span class="truncate text-sm font-semibold text-ink">GFM SIP</span>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-3">
        <div class="hidden text-right sm:block">
            <p class="text-sm font-semibold leading-tight text-ink">{{ $userName ?: $roleDisplayLabel }}</p>
            @if ($showHeaderRole)
                <p class="text-[11px] leading-tight text-muted">{{ $roleDisplayLabel }}</p>
            @endif
        </div>

        <div class="hidden h-6 w-px bg-border sm:block" aria-hidden="true"></div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button type="submit" variant="secondary" size="sm">
                Keluar
            </x-button>
        </form>
    </div>
</header>
