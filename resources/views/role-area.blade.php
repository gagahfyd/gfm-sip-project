<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $areaTitle }} | GFM SIP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F4F6] text-[#111827] antialiased">
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
            <div class="h-1.5 w-full bg-[#FFCE2E]" aria-hidden="true"></div>

            <div class="p-6 sm:p-8">
                <div class="flex flex-col gap-4 border-b border-gray-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-[#4B5563]">GFM SIP</p>
                        <h1 class="mt-1 text-xl font-semibold text-[#111827]">{{ $areaTitle }}</h1>
                        <p class="mt-1 text-sm text-[#4B5563]">{{ $areaDescription }}</p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-[#111827] hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#111827]"
                        >
                            Keluar
                        </button>
                    </form>
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg border border-gray-200 bg-[#F9FAFB] p-4">
                        <dt class="text-xs font-medium text-[#4B5563]">Nama Pengguna</dt>
                        <dd class="mt-1 text-sm font-semibold text-[#111827]">{{ $user->name }}</dd>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-[#F9FAFB] p-4">
                        <dt class="text-xs font-medium text-[#4B5563]">Email</dt>
                        <dd class="mt-1 text-sm font-semibold text-[#111827]">{{ $user->email }}</dd>
                    </div>
                    <div class="rounded-lg border border-gray-200 bg-[#F9FAFB] p-4">
                        <dt class="text-xs font-medium text-[#4B5563]">Role Aktif</dt>
                        <dd class="mt-1 text-sm font-semibold text-[#111827]">{{ $user->role->label() }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </main>
</body>
</html>
