<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | GFM SIP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F4F6] text-[#111827] antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:px-6">
        <div class="w-full max-w-md">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
                <div class="h-1.5 w-full bg-[#FFCE2E]" aria-hidden="true"></div>

                <div class="px-6 py-7 sm:px-8 sm:py-8">
                    <div class="mb-6 flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#FFCE2E] text-sm font-bold tracking-tight text-[#111827]">
                            GFM
                        </div>
                        <div>
                            <h1 class="text-lg font-semibold leading-tight text-[#111827]">GFM SIP</h1>
                            <p class="text-xs text-[#4B5563]">Sistem Informasi Pengadaan Barang dan Jasa</p>
                        </div>
                    </div>

                    <div class="mb-6 border-t border-gray-100 pt-5">
                        <h2 class="text-base font-semibold text-[#111827]">Masuk ke Akun Internal</h2>
                        <p class="mt-1 text-sm text-[#4B5563]">
                            Gunakan email dan kata sandi yang terdaftar pada PT Golden Fortune Makmur.
                        </p>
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
                            <label for="email" class="block text-sm font-medium text-[#111827]">
                                Alamat Email <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="nama@gfm.local"
                                @class([
                                    'mt-1.5 block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-[#111827] placeholder:text-gray-400 focus:outline-2 focus:outline-offset-0 focus:outline-[#111827]',
                                    'border-red-500' => $errors->has('email'),
                                    'border-gray-300' => ! $errors->has('email'),
                                ])
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-[#111827]">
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
                                        'block w-full rounded-lg border bg-white py-2.5 pl-3.5 pr-20 text-sm text-[#111827] placeholder:text-gray-400 focus:outline-2 focus:outline-offset-0 focus:outline-[#111827]',
                                        'border-red-500' => $errors->has('password'),
                                        'border-gray-300' => ! $errors->has('password'),
                                    ])
                                >
                                <button
                                    type="button"
                                    x-on:click="showPassword = !showPassword"
                                    x-bind:aria-pressed="showPassword.toString()"
                                    class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3 text-xs font-medium text-[#4B5563] hover:text-[#111827] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#111827]"
                                >
                                    <span x-text="showPassword ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-[#111827] focus:ring-2 focus:ring-[#111827]"
                            >
                            <label for="remember" class="ml-2 block cursor-pointer text-sm text-[#4B5563]">
                                Ingat sesi saya di perangkat ini
                            </label>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                x-bind:disabled="submitting"
                                class="flex w-full cursor-pointer items-center justify-center rounded-lg bg-[#111827] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#1F2937] active:bg-[#030712] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#111827] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span x-show="!submitting">Masuk</span>
                                <span x-show="submitting" x-cloak>Memproses...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <p class="mt-4 text-center text-xs text-[#4B5563]">
                Akses terbatas untuk pengguna internal PT Golden Fortune Makmur.
            </p>
        </div>
    </main>
</body>
</html>
