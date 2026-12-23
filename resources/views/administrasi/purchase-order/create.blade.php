@php
    $oldVendorId = old('id_vendor');
    $firstAvailableVendorId = 0;

    foreach ($vendorGroups as $group) {
        $hasRemaining = collect($group['items'])->contains(fn (array $item): bool => $item['sisa_kebutuhan'] > 0);
        if ($hasRemaining) {
            $firstAvailableVendorId = (int) $group['id_vendor'];
            break;
        }
    }

    if ($firstAvailableVendorId === 0 && isset($vendorGroups[0]['id_vendor'])) {
        $firstAvailableVendorId = (int) $vendorGroups[0]['id_vendor'];
    }

    $defaultVendorId = $oldVendorId !== null
        ? (int) $oldVendorId
        : $firstAvailableVendorId;

    $hasOldItems = old('items') !== null;
    $oldQuantities = [];
    foreach ((array) old('items', []) as $oldItem) {
        if (isset($oldItem['id_detail_pengadaan'], $oldItem['jumlah_pesan'])) {
            $oldQuantities[(int) $oldItem['id_detail_pengadaan']] = max(0, (int) $oldItem['jumlah_pesan']);
        }
    }

    $initialQuantities = [];
    foreach ($vendorGroups as $group) {
        foreach ($group['items'] as $item) {
            $detailId = (int) $item['id_detail_pengadaan'];
            $remaining = (int) $item['sisa_kebutuhan'];

            if ($remaining <= 0) {
                $initialQuantities[$detailId] = 0;
            } elseif ($hasOldItems) {
                $initialQuantities[$detailId] = min($oldQuantities[$detailId] ?? 0, $remaining);
            } else {
                $initialQuantities[$detailId] = $remaining;
            }
        }
    }
@endphp

<x-app-layout title="Buat Purchase Order" description="Terbitkan Purchase Order kepada satu vendor terpilih dari transaksi pengadaan barang berkontrak Valid.">
    <x-slot:actions>
        <x-button :href="route('purchase-order.index')" variant="secondary">Daftar PO</x-button>
    </x-slot:actions>

    <x-validation-errors />

    @if ($selectionNotice !== null)
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-[#B91C1C]">
            {{ $selectionNotice }}
        </div>
    @endif

    @if ($eligibleTransactions->isEmpty())
        <x-empty-state
            title="Belum ada transaksi yang memenuhi syarat PO"
            description="Purchase Order hanya dapat dibuat untuk transaksi pengadaan barang berkontrak Valid yang masih memiliki sisa kebutuhan belum dipesan."
        >
            <x-slot:action>
                <x-button :href="route('administrasi.transaksi-pengadaan.index')">Buka Daftar Transaksi</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-card title="1. Pilih Transaksi Pengadaan" description="Hanya transaksi pengadaan barang berkontrak Valid yang masih memiliki sisa kebutuhan yang ditampilkan.">
            <form method="GET" action="{{ route('administrasi.purchase-order.create') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1 space-y-1">
                    <label for="transaksi" class="block text-[13px] font-medium text-ink">Transaksi Pengadaan Barang (Kontrak Valid)</label>
                    <select
                        id="transaksi"
                        name="transaksi"
                        required
                        class="gfm-input"
                    >
                        <option value="" disabled @selected($selectedTransaction === null)>Pilih transaksi pengadaan</option>
                        @foreach ($eligibleTransactions as $trx)
                            <option value="{{ $trx->id_transaksi }}" @selected($selectedTransaction?->id_transaksi === $trx->id_transaksi)>
                                {{ $trx->nomor_transaksi }} - {{ $trx->nama_proyek }} ({{ $trx->klien?->nama_perusahaan ?: '-' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <x-button type="submit" variant="secondary">Muat Kebutuhan</x-button>
            </form>
        </x-card>

        @if ($selectedTransaction !== null)
            <x-card title="Ringkasan Transaksi Sumber">
                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium text-muted">Nomor Transaksi</dt>
                        <dd class="mt-1 text-sm font-semibold tabular-nums text-ink">{{ $selectedTransaction->nomor_transaksi }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Proyek</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $selectedTransaction->nama_proyek }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Klien</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $selectedTransaction->klien?->nama_perusahaan ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-muted">Nomor Kontrak</dt>
                        <dd class="mt-1 text-sm tabular-nums text-ink">{{ $selectedTransaction->kontrak?->nomor_kontrak ?: '-' }}</dd>
                    </div>
                </dl>
            </x-card>

            @if ($vendorGroups === [])
                <x-empty-state
                    title="Belum ada detail barang dengan penawaran vendor terpilih"
                    description="Pastikan detail kebutuhan barang pada transaksi ini sudah memiliki penawaran vendor terpilih dengan harga beli yang konsisten."
                >
                    <x-slot:action>
                        <x-button :href="route('administrasi.transaksi-pengadaan.show', $selectedTransaction)">Lihat Detail Transaksi</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-card
                    title="2. Pilih Vendor dan Jumlah Pesan"
                    description="Satu PO hanya berlaku untuk satu vendor terpilih. Jumlah pesan otomatis diisi sesuai sisa kebutuhan dan dapat dikurangi untuk pemesanan sebagian."
                >
                    <form
                        method="POST"
                        action="{{ route('administrasi.purchase-order.store', $selectedTransaction) }}"
                        class="space-y-6"
                        x-data="{
                            groups: @js($vendorGroups),
                            selectedVendorId: @js($defaultVendorId),
                            quantities: @js($initialQuantities),
                            submitting: false,
                            activeGroup() {
                                return this.groups.find(g => Number(g.id_vendor) === Number(this.selectedVendorId)) || null;
                            },
                            qtyFor(id) {
                                const val = parseInt(this.quantities[id] ?? 0, 10);
                                return Number.isFinite(val) && val > 0 ? val : 0;
                            },
                            selectedItems() {
                                const group = this.activeGroup();
                                if (!group) return [];
                                return group.items.filter(item => this.qtyFor(item.id_detail_pengadaan) > 0);
                            },
                            totalCents() {
                                return this.selectedItems().reduce((sum, item) => sum + (this.qtyFor(item.id_detail_pengadaan) * item.harga_beli_cents), 0);
                            },
                            formatRupiah(cents) {
                                const amount = (cents / 100).toFixed(2);
                                const parts = amount.split('.');
                                parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                return 'Rp' + parts[0] + ',' + parts[1];
                            }
                        }"
                        x-on:submit="submitting = true"
                    >
                        @csrf
                        <input type="hidden" name="id_vendor" x-bind:value="selectedVendorId">

                        <div class="space-y-1">
                            <label for="id_vendor_select" class="block text-[13px] font-medium text-ink">
                                Vendor Terpilih
                                <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="id_vendor_select"
                                x-model.number="selectedVendorId"
                                class="gfm-input sm:max-w-md"
                            >
                                @foreach ($vendorGroups as $group)
                                    <option value="{{ $group['id_vendor'] }}">
                                        {{ $group['nama_vendor'] }} ({{ count($group['items']) }} item)
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-muted">Mengganti vendor menampilkan hanya detail barang milik vendor terpilih tersebut.</p>
                        </div>

                        @foreach ($vendorGroups as $group)
                            <div x-show="Number(selectedVendorId) === {{ $group['id_vendor'] }}" x-cloak class="overflow-x-auto rounded-lg border border-border">
                                <table class="gfm-table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Barang &amp; Spesifikasi</th>
                                            <th scope="col">Harga Beli</th>
                                            <th scope="col" class="text-center">Kebutuhan</th>
                                            <th scope="col" class="text-center">Sudah Dipesan</th>
                                            <th scope="col" class="text-center">Sisa Kebutuhan</th>
                                            <th scope="col">Jumlah Pesan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['items'] as $item)
                                            @php
                                                $detailId = $item['id_detail_pengadaan'];
                                                $remaining = $item['sisa_kebutuhan'];
                                            @endphp
                                            <tr class="align-top">
                                                <td>
                                                    <p class="font-medium text-ink">{{ $item['nama_barang'] }}</p>
                                                    @if ($item['spesifikasi'])
                                                        <p class="mt-0.5 text-xs text-muted">{{ $item['spesifikasi'] }}</p>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap text-right tabular-nums text-ink">
                                                    Rp{{ number_format((float) $item['harga_beli'], 2, ',', '.') }}
                                                    <span class="block text-xs text-muted">per {{ $item['satuan'] }}</span>
                                                </td>
                                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                                    {{ $item['jumlah_kebutuhan'] }} {{ $item['satuan'] }}
                                                </td>
                                                <td class="whitespace-nowrap text-center tabular-nums text-muted">
                                                    {{ $item['sudah_dipesan'] }} {{ $item['satuan'] }}
                                                </td>
                                                <td class="whitespace-nowrap text-center font-semibold tabular-nums text-ink">
                                                    {{ $remaining }} {{ $item['satuan'] }}
                                                </td>
                                                <td class="text-right">
                                                    @if ($remaining > 0)
                                                        <label for="qty_{{ $detailId }}" class="sr-only">Jumlah pesan {{ $item['nama_barang'] }}</label>
                                                        <input
                                                            id="qty_{{ $detailId }}"
                                                            type="number"
                                                            min="0"
                                                            max="{{ $remaining }}"
                                                            step="1"
                                                            inputmode="numeric"
                                                            value="{{ $initialQuantities[$detailId] ?? $remaining }}"
                                                            x-model.number="quantities[{{ $detailId }}]"
                                                            class="gfm-input ml-auto w-24 text-right tabular-nums"
                                                        >
                                                    @else
                                                        <span class="text-xs font-medium text-muted">Terpenuhi</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endforeach

                        <template x-for="(item, idx) in selectedItems()" :key="item.id_detail_pengadaan">
                            <div>
                                <input type="hidden" :name="`items[${idx}][id_detail_pengadaan]`" :value="item.id_detail_pengadaan">
                                <input type="hidden" :name="`items[${idx}][jumlah_pesan]`" :value="qtyFor(item.id_detail_pengadaan)">
                            </div>
                        </template>

                        <div class="flex flex-col gap-3 border-t border-border/80 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Ringkasan Nilai PO (Berdasarkan Harga Backend)</p>
                                <p class="mt-0.5 text-base font-bold tabular-nums text-ink" x-text="formatRupiah(totalCents())">Rp0,00</p>
                                <p class="mt-0.5 text-xs text-muted">Nomor PO, harga beli, dan validasi sisa kebutuhan ditetapkan final oleh sistem saat disimpan.</p>
                            </div>
                            <div class="flex flex-col-reverse gap-2 sm:flex-row">
                                <x-button :href="route('purchase-order.index')" variant="secondary">Batal</x-button>
                                <x-button type="submit" x-bind:disabled="submitting || selectedItems().length === 0">
                                    <span x-show="!submitting">Terbitkan Purchase Order</span>
                                    <span x-show="submitting" x-cloak>Menerbitkan...</span>
                                </x-button>
                            </div>
                        </div>
                    </form>
                </x-card>
            @endif
        @endif
    @endif
</x-app-layout>
