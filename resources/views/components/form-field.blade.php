@props([
    'label',
    'name',
    'required' => false,
    'hint' => null,
])

@php
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1']) }}>
    <label for="{{ $name }}" class="block text-[13px] font-medium text-ink">
        {{ $label }}
        @if ($required)
            <span class="text-[#B91C1C]" aria-hidden="true">*</span>
            <span class="sr-only">(wajib)</span>
        @endif
    </label>

    {{ $slot }}

    @if ($hint && ! $hasError)
        <p class="text-xs leading-relaxed text-muted">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="text-xs font-medium text-[#B91C1C]" role="alert">{{ $message }}</p>
    @enderror
</div>
