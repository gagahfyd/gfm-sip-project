@php
    $initialTransactionId = (int) ($selectedTransactionId ?: ($transactions->first()?->id_transaksi ?? 0));
    $workersPayload = $workers->map(fn ($w) => [
        'id_tenaga_kerja' => (int) $w->id_tenaga_kerja,
        'nama' => (string) $w->nama,
        'keahlian' => (string) $w->keahlian,
        'status' => (string) $w->status,
    ])->values()->all();

    $oldWorkerIds = array_values(array_map('intval', (array) old('worker_ids', [])));
    $oldCategories = [];
    foreach ((array) old('categories', []) as $catItem) {
        if (! empty($catItem['kategori'])) {
            $oldCategories[mb_strtolower(trim((string) $catItem['kategori']))] = $catItem;
        }
    }
@endphp

<x-app-layout
    title="Buat PKS Baru"
    description="Pilih satu atau beberapa tenaga kerja pada transaksi jasa berkontrak valid, lengkapi ketentuan kerja per kategori, lalu buat dan ajukan PKS individual ke Direktur."
>
    <x-slot:actions>
        <x-button :href="route('pks.index')" variant="secondary">Daftar PKS</x-button>
    </x-slot:actions>

    <x-validation-errors title="PKS tidak dapat dibuat:" />

    @if ($transactions->isEmpty())
        <x-card>
            <x-empty-state
                title="Tidak ada transaksi jasa yang memenuhi syarat"
                description="PKS hanya dapat dibuat untuk transaksi jenis jasa dengan kontrak Valid yang masih memiliki sisa kuota kebutuhan tenaga kerja."
            />
        </x-card>
    @else
        <div
            x-data="{
                transaksiId: {{ $initialTransactionId }},
                transactionMeta: @js($transactionMeta),
                workers: @js($workersPayload),
                selectedIds: @js($oldWorkerIds),
                workerSearch: '',
                categoryTerms: @js($oldCategories),
                showQuickCreate: false,
                quickSaving: false,
                quickError: '',
                quickSuccess: '',
                quickForm: {
                    nama: '',
                    keahlian: '',
                    nomor_telepon: '',
                    alamat: '',
                    status: 'tersedia',
                },
                currentMeta() {
                    return this.transactionMeta[this.transaksiId] || { sisa_kuota: 0, total_kuota: 0, assigned_worker_ids: [] };
                },
                isAssigned(workerId) {
                    return (this.currentMeta().assigned_worker_ids || []).includes(Number(workerId));
                },
                onTransactionChange() {
                    const assigned = this.currentMeta().assigned_worker_ids || [];
                    this.selectedIds = this.selectedIds.filter(id => !assigned.includes(Number(id)));
                },
                filteredWorkers() {
                    const q = this.workerSearch.trim().toLowerCase();
                    if (!q) return this.workers;
                    return this.workers.filter(w =>
                        w.nama.toLowerCase().includes(q) || w.keahlian.toLowerCase().includes(q)
                    );
                },
                toggleWorker(workerId) {
                    const id = Number(workerId);
                    if (this.isAssigned(id)) return;
                    if (this.selectedIds.includes(id)) {
                        this.selectedIds = this.selectedIds.filter(item => item !== id);
                    } else {
                        this.selectedIds = [...this.selectedIds, id];
                    }
                    this.syncCategoryTerms();
                },
                groupedCategories() {
                    const map = new Map();
                    for (const id of this.selectedIds) {
                        const worker = this.workers.find(w => Number(w.id_tenaga_kerja) === Number(id));
                        if (!worker) continue;
                        const label = worker.keahlian.trim();
                        const key = label.toLowerCase();
                        if (!map.has(key)) {
                            map.set(key, { key, label, workers: [] });
                        }
                        map.get(key).workers.push(worker);
                    }
                    return Array.from(map.values());
                },
                ensureTerms(key, label) {
                    if (!this.categoryTerms[key]) {
                        this.categoryTerms[key] = {
                            kategori: label,
                            upah: '',
                            satuan_upah: 'bulan',
                            jadwal_kerja: '',
                            waktu_istirahat: '',
                            ketentuan_lembur: '',
                            lokasi_penempatan: '',
                            durasi_kerja: '',
                            fasilitas: '',
                            ketentuan_tambahan: '',
                        };
                    }
                    return this.categoryTerms[key];
                },
                syncCategoryTerms() {
                    for (const group of this.groupedCategories()) {
                        this.ensureTerms(group.key, group.label);
                    }
                },
                async createWorkerQuick() {
                    this.quickError = '';
                    this.quickSuccess = '';
                    this.quickSaving = true;
                    try {
                        const res = await fetch('{{ route('administrasi.tenaga-kerja.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify(this.quickForm),
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            const firstError = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Gagal menambah tenaga kerja.');
                            this.quickError = firstError;
                            return;
                        }
                        if (data.status !== 'tidak_aktif') {
                            this.workers.push({
                                id_tenaga_kerja: Number(data.id_tenaga_kerja),
                                nama: data.nama,
                                keahlian: data.keahlian,
                                status: data.status,
                            });
                            if (!this.selectedIds.includes(Number(data.id_tenaga_kerja))) {
                                this.selectedIds = [...this.selectedIds, Number(data.id_tenaga_kerja)];
                            }
                            this.syncCategoryTerms();
                        }
                        this.quickSuccess = `Tenaga kerja ${data.nama} berhasil ditambahkan dan langsung dipilih.`;
                        this.quickForm = { nama: '', keahlian: '', nomor_telepon: '', alamat: '', status: 'tersedia' };
                        this.showQuickCreate = false;
                    } catch (err) {
                        this.quickError = 'Terjadi kesalahan jaringan saat menyimpan tenaga kerja.';
                    } finally {
                        this.quickSaving = false;
                    }
                },
            }"
            x-init="syncCategoryTerms()"
            class="space-y-6"
        >
            <template x-if="quickSuccess">
                <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] text-emerald-800" x-text="quickSuccess"></div>
            </template>

            <form
                method="POST"
                :action="`{{ url('/administrasi/transaksi-pengadaan') }}/${transaksiId}/pks/bulk`"
                action="{{ route('administrasi.pks.store-bulk', $initialTransactionId) }}"
                class="space-y-5"
            >
                @csrf

                <x-card title="1. Pilih Transaksi & Tanggal Pembuatan" description="Nomor PKS akan diterbitkan otomatis satu per tenaga kerja dengan format GFM/PKS/{TAHUN}/{URUT}.">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="space-y-1 sm:col-span-2">
                            <label for="id_transaksi" class="block text-[13px] font-medium text-ink">
                                Transaksi Pengadaan Jasa <span class="text-[#B91C1C]" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="id_transaksi"
                                name="id_transaksi"
                                x-model.number="transaksiId"
                                x-on:change="onTransactionChange()"
                                required
                                class="gfm-input"
                            >
                                @foreach ($transactions as $tx)
                                    @php
                                        $totalKuota = (int) $tx->details->sum('jumlah');
                                        $sisaKuota = max(0, $totalKuota - (int) $tx->pks_count);
                                    @endphp
                                    <option value="{{ $tx->id_transaksi }}" @selected($initialTransactionId === (int) $tx->id_transaksi)>
                                        {{ $tx->nomor_transaksi }} - {{ $tx->nama_proyek }} ({{ $tx->klien?->nama_perusahaan ?: '-' }} | Sisa {{ $sisaKuota }}/{{ $totalKuota }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label for="tanggal_pembuatan" class="block text-[13px] font-medium text-ink">
                                Tanggal Pembuatan
                            </label>
                            <input
                                id="tanggal_pembuatan"
                                type="date"
                                name="tanggal_pembuatan"
                                value="{{ old('tanggal_pembuatan', now('Asia/Jakarta')->toDateString()) }}"
                                class="gfm-input tabular-nums"
                            >
                        </div>
                    </div>
                </x-card>

                <x-card title="2. Pilih Tenaga Kerja" description="Pilih satu atau beberapa tenaga kerja aktif. Tenaga kerja yang dipilih akan dikelompokkan otomatis berdasarkan kategori keahliannya.">
                    <x-slot:actions>
                        <x-button
                            type="button"
                            variant="outline"
                            size="sm"
                            x-on:click="showQuickCreate = !showQuickCreate; quickError = ''"
                        >
                            + Tambah Tenaga Kerja Baru
                        </x-button>
                    </x-slot:actions>

                    <div x-show="showQuickCreate" x-cloak class="gfm-subpanel mb-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[13px] font-semibold text-ink">Tambah Tenaga Kerja Baru (Cepat)</h3>
                            <button type="button" x-on:click="showQuickCreate = false" class="text-xs font-medium text-muted hover:text-ink">Tutup</button>
                        </div>
                        <p class="text-xs text-muted">Data menggunakan aturan validasi dan status tenaga kerja yang sama, lalu langsung tersedia untuk dipilih di daftar bawah.</p>

                        <template x-if="quickError">
                            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-[#B91C1C]" x-text="quickError"></div>
                        </template>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="space-y-1">
                                <label for="quick_nama" class="block text-xs font-medium text-ink">Nama Lengkap <span class="text-[#B91C1C]">*</span></label>
                                <input id="quick_nama" type="text" x-model="quickForm.nama" maxlength="100" placeholder="Contoh: Andi Pratama" class="gfm-input">
                            </div>
                            <div class="space-y-1">
                                <label for="quick_keahlian" class="block text-xs font-medium text-ink">Kategori / Keahlian <span class="text-[#B91C1C]">*</span></label>
                                <input id="quick_keahlian" type="text" x-model="quickForm.keahlian" maxlength="150" placeholder="Contoh: Teknisi Listrik" class="gfm-input">
                            </div>
                            <div class="space-y-1">
                                <label for="quick_telepon" class="block text-xs font-medium text-ink">Nomor Telepon</label>
                                <input id="quick_telepon" type="text" x-model="quickForm.nomor_telepon" maxlength="20" placeholder="Opsional" class="gfm-input tabular-nums">
                            </div>
                            <div class="space-y-1">
                                <label for="quick_status" class="block text-xs font-medium text-ink">Status <span class="text-[#B91C1C]">*</span></label>
                                <select id="quick_status" x-model="quickForm.status" class="gfm-input">
                                    <option value="tersedia">Tersedia</option>
                                    <option value="ditempatkan">Ditempatkan</option>
                                    <option value="tidak_aktif">Tidak Aktif</option>
                                </select>
                            </div>
                            <div class="space-y-1 sm:col-span-2">
                                <label for="quick_alamat" class="block text-xs font-medium text-ink">Alamat</label>
                                <input id="quick_alamat" type="text" x-model="quickForm.alamat" placeholder="Opsional" class="gfm-input">
                            </div>
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" x-on:click="showQuickCreate = false" class="inline-flex min-h-8 items-center rounded-lg border border-gray-300 bg-surface px-3 py-1 text-xs font-medium text-ink hover:bg-gray-50">Batal</button>
                            <button
                                type="button"
                                x-on:click="createWorkerQuick()"
                                x-bind:disabled="quickSaving"
                                class="inline-flex min-h-8 items-center rounded-lg bg-navy px-3 py-1 text-xs font-semibold text-white hover:bg-[#1E293B] disabled:opacity-50"
                            >
                                <span x-show="!quickSaving">Simpan &amp; Pilih Tenaga Kerja</span>
                                <span x-show="quickSaving" x-cloak>Menyimpan...</span>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <input
                            type="search"
                            x-model="workerSearch"
                            placeholder="Cari nama atau kategori keahlian..."
                            class="gfm-toolbar-input sm:max-w-sm"
                        >
                        <p class="text-xs font-medium text-muted">
                            Dipilih: <span class="font-semibold tabular-nums text-ink" x-text="selectedIds.length">0</span>
                            / Sisa kuota transaksi: <span class="font-semibold tabular-nums text-ink" x-text="currentMeta().sisa_kuota">0</span> orang
                        </p>
                    </div>

                    <template x-if="workers.length === 0">
                        <p class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-muted">
                            Belum ada tenaga kerja aktif. Gunakan tombol "+ Tambah Tenaga Kerja Baru" di atas.
                        </p>
                    </template>

                    <div x-show="workers.length > 0" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="worker in filteredWorkers()" :key="worker.id_tenaga_kerja">
                            <label
                                class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition"
                                :class="isAssigned(worker.id_tenaga_kerja)
                                    ? 'cursor-not-allowed border-gray-200 bg-gray-50 opacity-60'
                                    : (selectedIds.includes(Number(worker.id_tenaga_kerja))
                                        ? 'border-navy bg-navy/5'
                                        : 'border-gray-200 bg-surface hover:bg-gray-50')"
                            >
                                <input
                                    type="checkbox"
                                    :value="worker.id_tenaga_kerja"
                                    :checked="selectedIds.includes(Number(worker.id_tenaga_kerja))"
                                    :disabled="isAssigned(worker.id_tenaga_kerja)"
                                    x-on:change="toggleWorker(worker.id_tenaga_kerja)"
                                    class="mt-0.5 h-4 w-4 rounded border-gray-300 text-navy focus:ring-navy"
                                >
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-ink" x-text="worker.nama"></p>
                                    <p class="truncate text-xs text-muted" x-text="worker.keahlian"></p>
                                    <p class="mt-0.5 text-[11px] font-mono text-muted" x-text="isAssigned(worker.id_tenaga_kerja) ? 'Sudah memiliki PKS' : worker.status"></p>
                                </div>
                            </label>
                        </template>
                    </div>

                    <template x-for="id in selectedIds" :key="`hidden-worker-${id}`">
                        <input type="hidden" name="worker_ids[]" :value="id">
                    </template>
                </x-card>

                <template x-if="groupedCategories().length > 0">
                    <div class="space-y-4">
                        <x-card title="3. Ketentuan Kerja per Kategori" description="Isi ketentuan kerja sekali untuk setiap kategori. Seluruh tenaga kerja dalam kategori yang sama menerima ketentuan identik. Ketentuan hanya digunakan untuk menyusun draft PDF PKS dan tidak disimpan di database.">
                            <div class="space-y-6">
                                <template x-for="(group, gIdx) in groupedCategories()" :key="group.key">
                                    <div class="gfm-subpanel">
                                        <div class="mb-3.5 flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                                            <div>
                                                <h3 class="text-[13px] font-semibold text-ink">
                                                    Kategori: <span x-text="group.label"></span>
                                                </h3>
                                                <p class="mt-0.5 text-xs text-muted">
                                                    <span x-text="group.workers.length"></span> tenaga kerja:
                                                    <span class="font-medium text-ink" x-text="group.workers.map(w => w.nama).join(', ')"></span>
                                                </p>
                                            </div>
                                        </div>

                                        <input type="hidden" :name="`categories[${gIdx}][kategori]`" :value="group.label">

                                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                            <div class="space-y-1" x-data="rupiahInput(ensureTerms(group.key, group.label).upah)">
                                                <label class="block text-xs font-medium text-ink">Upah (Rp) <span class="text-[#B91C1C]">*</span></label>
                                                <input type="hidden" :name="`categories[${gIdx}][upah]`" x-model="raw">
                                                <input
                                                    type="text"
                                                    inputmode="decimal"
                                                    autocomplete="off"
                                                    required
                                                    placeholder="Rp 0"
                                                    x-model="display"
                                                    x-on:input="onInput($event); ensureTerms(group.key, group.label).upah = raw"
                                                    x-on:paste.prevent="onPaste($event); ensureTerms(group.key, group.label).upah = raw"
                                                    x-on:blur="onBlur(); ensureTerms(group.key, group.label).upah = raw"
                                                    class="gfm-input tabular-nums"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Satuan Upah <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][satuan_upah]`"
                                                    x-model="ensureTerms(group.key, group.label).satuan_upah"
                                                    required
                                                    maxlength="50"
                                                    placeholder="Contoh: bulan, hari, proyek"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Jadwal Kerja <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][jadwal_kerja]`"
                                                    x-model="ensureTerms(group.key, group.label).jadwal_kerja"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Contoh: Senin - Sabtu, 08.00 - 17.00 WIB"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Waktu Istirahat <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][waktu_istirahat]`"
                                                    x-model="ensureTerms(group.key, group.label).waktu_istirahat"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Contoh: 12.00 - 13.00 WIB"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Ketentuan Lembur <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][ketentuan_lembur]`"
                                                    x-model="ensureTerms(group.key, group.label).ketentuan_lembur"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Contoh: Sesuai persetujuan koordinator"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Lokasi Penempatan <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][lokasi_penempatan]`"
                                                    x-model="ensureTerms(group.key, group.label).lokasi_penempatan"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Contoh: Lokasi proyek klien"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Durasi Kerja <span class="text-[#B91C1C]">*</span></label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][durasi_kerja]`"
                                                    x-model="ensureTerms(group.key, group.label).durasi_kerja"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Contoh: 3 bulan"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1">
                                                <label class="block text-xs font-medium text-ink">Fasilitas Kerja (Opsional)</label>
                                                <input
                                                    type="text"
                                                    :name="`categories[${gIdx}][fasilitas]`"
                                                    x-model="ensureTerms(group.key, group.label).fasilitas"
                                                    maxlength="500"
                                                    placeholder="Contoh: APD standar"
                                                    class="gfm-input"
                                                >
                                            </div>

                                            <div class="space-y-1 sm:col-span-2">
                                                <label class="block text-xs font-medium text-ink">Ketentuan Tambahan (Opsional)</label>
                                                <textarea
                                                    :name="`categories[${gIdx}][ketentuan_tambahan]`"
                                                    x-model="ensureTerms(group.key, group.label).ketentuan_tambahan"
                                                    rows="2"
                                                    maxlength="2000"
                                                    placeholder="Opsional"
                                                    class="gfm-textarea"
                                                ></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </x-card>

                        <x-card title="4. Tinjau Ringkasan Sebelum Mengajukan" description="Setiap tenaga kerja akan dibuatkan 1 record dan PDF PKS individual lalu langsung diajukan kepada Direktur untuk ditinjau dan diputuskan secara individual.">
                            <div class="space-y-2 text-sm">
                                <template x-for="group in groupedCategories()" :key="`review-${group.key}`">
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-100 bg-gray-50/70 px-3.5 py-2.5">
                                        <div>
                                            <span class="font-semibold text-ink" x-text="group.label"></span>
                                            <span class="text-xs text-muted"> (<span x-text="group.workers.map(w => w.nama).join(', ')"></span>)</span>
                                        </div>
                                        <span class="text-xs font-semibold text-navy" x-text="`${group.workers.length} PKS`"></span>
                                    </div>
                                </template>
                            </div>

                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                                <p class="text-xs text-muted">
                                    Total yang akan dibuat &amp; diajukan: <strong class="text-ink" x-text="selectedIds.length"></strong> PKS individual.
                                </p>
                                <div class="flex items-center gap-3">
                                    <x-button :href="route('pks.index')" variant="secondary" size="md">Batal</x-button>
                                    <x-button
                                        type="submit"
                                        variant="primary"
                                        size="md"
                                        x-bind:disabled="selectedIds.length === 0 || selectedIds.length > currentMeta().sisa_kuota"
                                    >
                                        Buat &amp; Ajukan PKS ke Direktur
                                    </x-button>
                                </div>
                            </div>
                        </x-card>
                    </div>
                </template>
            </form>
        </div>
    @endif
</x-app-layout>
