@props([
    'title',
    'description' => null,
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | GFM SIP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased">
    <div
        x-data="{ sidebarOpen: false }"
        x-on:keydown.escape.window="sidebarOpen = false"
        class="flex min-h-screen"
    >
        <div
            x-show="sidebarOpen"
            x-cloak
            x-on:click="sidebarOpen = false"
            aria-hidden="true"
            class="fixed inset-0 z-30 bg-navy/40 lg:hidden"
        ></div>

        @include('partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            @include('partials.header')

            <main class="flex-1 px-4 py-5 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-6xl space-y-5">
                    <div class="flex flex-col gap-3 border-b border-border pb-3.5 sm:flex-row sm:items-end sm:justify-between">
                        <div class="min-w-0">
                            <h1 class="text-lg font-semibold tracking-tight text-ink sm:text-xl">{{ $title }}</h1>
                            @if ($description)
                                <p class="mt-0.5 text-xs text-muted sm:text-[13px]">{{ $description }}</p>
                            @endif
                        </div>

                        @isset($actions)
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                {{ $actions }}
                            </div>
                        @endisset
                    </div>

                    @if (session('success'))
                        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-[13px] font-medium text-emerald-900">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-[13px] font-medium text-[#B91C1C]">
                            {{ session('error') }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
