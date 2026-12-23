@props([
    'id' => null,
    'name',
    'value' => '',
    'required' => false,
    'placeholder' => 'Rp 0',
])

@php
    $inputId = $id ?? $name;
    $rawValue = $value === null ? '' : (string) $value;
@endphp

<div x-data="rupiahInput(@js($rawValue))">
    <input
        type="hidden"
        name="{{ $name }}"
        value="{{ $rawValue }}"
        x-model="raw"
    >
    <input
        id="{{ $inputId }}"
        type="text"
        inputmode="decimal"
        autocomplete="off"
        placeholder="{{ $placeholder }}"
        x-model="display"
        x-on:input="onInput($event)"
        x-on:paste.prevent="onPaste($event)"
        x-on:blur="onBlur()"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'gfm-input tabular-nums',
        ]) }}
    >
</div>
