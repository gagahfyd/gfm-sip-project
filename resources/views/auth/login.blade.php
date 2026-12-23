<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | GFM SIP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md">
            <div class="overflow-hidden rounded-xl border border-border bg-surface shadow-xs">
                <div class="h-1.5 w-full bg-accent" aria-hidden="true"></div>

                <div class="px-6 py-7 sm:px-8 sm:py-8">
                    <div class="mb-6 flex items-center gap-3 border-b border-border/80 pb-5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-accent text-sm font-bold tracking-tight text-ink">
                            GFM
                        </div>
                        <div>
                            <h1 class="text-lg font-semibold leading-tight text-ink">GFM SIP</h1>
                            <p class="text-xs text-muted">PT Golden Fortune Makmur</p>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mb-5 flex items-start gap-2.5 rounded-lg border border-red-200 bg-[#FEF2F2] px-3.5 py-3 text-sm text-[#B91C1C]">
                            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('login.store') }}"
                        x-data="{ showPassword: false, submitting: false }"
                        x-on:submit="submitting = true"
                        novalidate
                        class="space-y-4"
                    >
                        @csrf

                        <div>
                            <label for="username" class="block text-sm font-medium text-ink">
                                Nama Pengguna <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="nama.pengguna"
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/70 focus:border-navy focus:outline-2 focus:outline-offset-0 focus:outline-navy',
                                    'border-[#B91C1C]' => $errors->has('username'),
                                    'border-gray-300' => ! $errors->has('username'),
                                ])
                            >
                            @error('username')
                                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-ink">
                                Kata Sandi <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    name="password"
                                    x-bind:type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    @class([
                                        'block w-full rounded-lg border bg-surface py-2.5 pl-3.5 pr-11 text-sm text-ink placeholder:text-muted/70 focus:border-navy focus:outline-2 focus:outline-offset-0 focus:outline-navy',
                                        'border-[#B91C1C]' => $errors->has('password'),
                                        'border-gray-300' => ! $errors->has('password'),
                                    ])
                                >
                                <button
                                    type="button"
                                    x-on:click="showPassword = !showPassword"
                                    x-bind:aria-pressed="showPassword.toString()"
                                    x-bind:aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    aria-label="Tampilkan kata sandi"
                                    class="absolute inset-y-0 right-0 flex w-10 cursor-pointer items-center justify-center rounded-r-lg text-muted transition-colors hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-navy"
                                >
                                    <svg
                                        x-show="!showPassword"
                                        class="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.75"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg
                                        x-show="showPassword"
                                        x-cloak
                                        class="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.75"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <x-button
                                type="submit"
                                variant="primary"
                                size="md"
                                x-bind:disabled="submitting"
                                class="w-full"
                            >
                                <span x-show="!submitting">Masuk</span>
                                <span x-show="submitting" x-cloak>Memproses...</span>
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
