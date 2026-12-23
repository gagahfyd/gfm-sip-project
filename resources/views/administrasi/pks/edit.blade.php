<x-app-layout
    :title="'Edit Draft '.$pks->nomor_pks"
    description="Perbarui tenaga kerja atau tanggal pembuatan selama PKS masih berstatus Draft."
>
    <x-slot:actions>
        <x-button :href="route('pks.show', $pks)" variant="secondary">Kembali ke Detail PKS</x-button>
    </x-slot:actions>

    <x-validation-errors title="Perubahan tidak dapat disimpan:" />

    <x-card title="Ubah Draft PKS">
        <dl class="gfm-subpanel mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium text-muted">Nomor PKS</dt>
                <dd class="mt-0.5 text-[13px] font-semibold tabular-nums text-ink">{{ $pks->nomor_pks }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Transaksi Pengadaan</dt>
                <dd class="mt-0.5 text-[13px] text-ink">{{ $pks->transaksi?->nomor_transaksi }} - {{ $pks->transaksi?->nama_proyek }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('administrasi.pks.update', $pks) }}" class="space-y-5">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-form-field label="Tenaga Kerja" name="id_tenaga_kerja" :required="true">
                    <select
                        id="id_tenaga_kerja"
                        name="id_tenaga_kerja"
                        required
                        class="gfm-input"
                    >
                        @foreach ($workers as $worker)
                            <option value="{{ $worker->id_tenaga_kerja }}" @selected((int) old('id_tenaga_kerja', $pks->id_tenaga_kerja) === (int) $worker->id_tenaga_kerja)>
                                {{ $worker->nama }} ({{ $worker->keahlian }} - {{ $worker->status }})
                            </option>
                        @endforeach
                    </select>
                </x-form-field>

                <x-form-field label="Tanggal Pembuatan" name="tanggal_pembuatan" :required="true">
                    <input
                        id="tanggal_pembuatan"
                        type="date"
                        name="tanggal_pembuatan"
                        value="{{ old('tanggal_pembuatan', $pks->tanggal_pembuatan?->toDateString()) }}"
                        required
                        class="gfm-input tabular-nums"
                    >
                </x-form-field>
            </div>

            <div class="gfm-form-footer">
                <x-button :href="route('pks.show', $pks)" variant="secondary">Batal</x-button>
                <x-button type="submit" variant="primary">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
