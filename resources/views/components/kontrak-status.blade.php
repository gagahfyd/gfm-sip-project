@props([
    'status',
])

@php
    $tone = match ($status) {
        'diajukan' => 'warning',
        'disetujui', 'valid' => 'success',
        'ditolak', 'dibatalkan' => 'danger',
        default => 'neutral',
    };

    $label = match ($status) {
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'ditolak' => 'Ditolak',
        'disetujui' => 'Disetujui',
        'valid' => 'Valid',
        'dibatalkan' => 'Dibatalkan',
        default => ucfirst((string) $status),
    };
@endphp

<x-status-badge :tone="$tone">{{ $label }}</x-status-badge>
