<x-app-layout
    title="Buat Penempatan SDM"
    description="Catat penempatan tenaga kerja dari PKS yang sudah ditandatangani. Status awal ditetapkan otomatis sebagai Direncanakan."
>
    <x-slot:actions>
        <x-button :href="route('penempatan-sdm.index')" variant="secondary">Daftar Penempatan SDM</x-button>
    </x-slot:actions>

    <x-validation-errors title="Penempatan SDM tidak dapat disimpan:" />

    @if ($eligiblePks->isEmpty())
        <x-card>
            <x-empty-state
                title="Tidak ada PKS bertanda tangan yang tersedia"
                description="Penempatan SDM hanya dapat dibuat untuk PKS berstatus Ditandatangani yang belum memiliki penempatan dan tenaga kerjanya aktif."
            />
        </x-card>
    @else
        <x-card title="Formulir Penempatan SDM" description="Satu PKS hanya mendukung satu penempatan SDM dengan status awal direncanakan.">
            <form
                x-data="{ pksId: '{{ $selectedPksId ?: $eligiblePks->first()->id_pks }}' }"
                method="POST"
                :action="`{{ url('/administrasi/pks') }}/${pksId}/penempatan-sdm`"
                action="{{ route('administrasi.penempatan-sdm.store', $selectedPksId ?: $eligiblePks->first()->id_pks) }}"
                class="space-y-5"
            >
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-form-field label="PKS Bertanda Tangan" name="id_pks" :required="true" class="sm:col-span-2">
                        <select
                            id="id_pks"
                            name="id_pks"
                            x-model="pksId"
                            required
                            class="gfm-input"
                        >
                            @foreach ($eligiblePks as $pks)
                                <option value="{{ $pks->id_pks }}" @selected((int) $selectedPksId === (int) $pks->id_pks)>
                                    {{ $pks->nomor_pks }} - {{ $pks->tenagaKerja?->nama ?: '-' }} ({{ $pks->transaksi?->nama_proyek ?: '-' }})
                                </option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-form-field label="Posisi Pekerjaan" name="posisi_pekerjaan" :required="true">
                        <input
                            id="posisi_pekerjaan"
                            type="text"
                            name="posisi_pekerjaan"
                            maxlength="100"
                            value="{{ old('posisi_pekerjaan') }}"
                            required
                            placeholder="Contoh: Teknisi Jaringan"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Lokasi Proyek" name="lokasi_proyek" :required="true">
                        <input
                            id="lokasi_proyek"
                            type="text"
                            name="lokasi_proyek"
                            maxlength="150"
                            value="{{ old('lokasi_proyek') }}"
                            required
                            placeholder="Contoh: Kantor Cabang Sragen"
                            class="gfm-input"
                        >
                    </x-form-field>

                    <x-form-field label="Tanggal Mulai" name="tanggal_mulai" :required="true">
                        <input
                            id="tanggal_mulai"
                            type="date"
                            name="tanggal_mulai"
                            value="{{ old('tanggal_mulai', now('Asia/Jakarta')->toDateString()) }}"
                            required
                            class="gfm-input tabular-nums"
                        >
                    </x-form-field>

                    <x-form-field label="Estimasi Tanggal Selesai (opsional)" name="tanggal_selesai">
                        <input
                            id="tanggal_selesai"
                            type="date"
                            name="tanggal_selesai"
                            value="{{ old('tanggal_selesai') }}"
                            class="gfm-input tabular-nums"
                        >
                    </x-form-field>
                </div>

                <div class="gfm-form-footer">
                    <x-button :href="route('penempatan-sdm.index')" variant="secondary">Batal</x-button>
                    <x-button type="submit" variant="primary">Simpan Penempatan SDM</x-button>
                </div>
            </form>
        </x-card>
    @endif
</x-app-layout>
