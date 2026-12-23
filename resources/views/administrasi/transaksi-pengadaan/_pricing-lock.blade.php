@php
    $permanentlyLocked = $kontrak->hasPermanentPricingLock();
    $cancelled = $kontrak->status_kontrak === 'dibatalkan';
    $tone = match (true) {
        $cancelled => 'border-gray-200 bg-gray-50 text-gray-700',
        $permanentlyLocked => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        default => 'border-amber-200 bg-amber-50 text-amber-900',
    };
    $title = match (true) {
        $cancelled => 'Kontrak dibatalkan',
        $permanentlyLocked => 'Harga dan markup dikunci permanen',
        default => 'Menunggu persetujuan Direktur',
    };
@endphp

@if ($kontrak->isLocked())
<div role="status" class="rounded-lg border px-4 py-3 text-[13px] {{ $tone }}">
 <p class="font-semibold">{{ $title }}</p>
 <p class="mt-0.5">{{ $kontrak->lockMessage() }}</p>
</div>
@endif
