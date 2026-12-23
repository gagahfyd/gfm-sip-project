<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use App\Models\TransaksiPengadaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDetailPengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()?->hasRole(UserRole::ADMIN)) {
 return false;
 }

 $transaksi = $this->route('transaksi_pengadaan');
 $detail = $this->route('detail_pengadaan');

 if (! $transaksi instanceof TransaksiPengadaan || ! $detail instanceof DetailPengadaan) {
 return false;
 }

 abort_unless((int) $detail->id_transaksi === (int) $transaksi->id_transaksi, 404);

 return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->transaksi()?->jenis_pengadaan === 'barang') {
            $this->merge([
                'posisi_tenaga_kerja' => null,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nama_kebutuhan' => ['required', 'string', 'max:150'],
            'posisi_tenaga_kerja' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(fn () => $this->transaksi()?->jenis_pengadaan === 'jasa'),
            ],
            'spesifikasi' => ['nullable', 'string'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'persentase_markup' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'keterangan' => ['nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_kebutuhan' => 'nama kebutuhan',
            'posisi_tenaga_kerja' => 'posisi atau kebutuhan tenaga kerja',
            'spesifikasi' => 'spesifikasi',
            'jumlah' => 'jumlah',
            'satuan' => 'satuan',
            'harga_beli' => 'harga beli',
            'persentase_markup' => 'persentase markup',
            'keterangan' => 'keterangan',
        ];
    }

    public function messages(): array
    {
        return [
            'posisi_tenaga_kerja.required' => 'Posisi atau kebutuhan tenaga kerja wajib diisi untuk pengadaan jasa.',
            'posisi_tenaga_kerja.max' => 'Posisi atau kebutuhan tenaga kerja maksimal 100 karakter.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'harga_beli.decimal' => 'Harga beli maksimal 2 angka desimal.',
 'harga_beli.min' => 'Harga beli tidak boleh negatif.',
            'persentase_markup.decimal' => 'Persentase markup maksimal 2 angka desimal.',
 'persentase_markup.max' => 'Persentase markup maksimal 100%.',
        ];
    }

    private function transaksi(): ?TransaksiPengadaan
    {
        $transaksi = $this->route('transaksi_pengadaan');

        return $transaksi instanceof TransaksiPengadaan ? $transaksi : null;
    }
}
