@props([
    'title' => 'Periksa kembali data yang diisi.',
])

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-[#B91C1C]">
        <p class="font-semibold">{{ $title }}</p>
        <ul class="mt-1.5 list-disc space-y-0.5 pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
