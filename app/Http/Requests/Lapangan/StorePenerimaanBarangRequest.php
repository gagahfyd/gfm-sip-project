<?php

namespace App\Http\Requests\Lapangan;

use App\Models\DetailPenerimaan;
use App\Models\Ketidaksesuaian;
use App\Models\PenerimaanBarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenerimaanBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PenerimaanBarang::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nomor_surat_jalan' => ['required', 'string', 'max:50'],
            'tanggal_terima' => ['required', 'date'],
            'catatan_pemeriksaan' => ['nullable', 'string'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id_detail_po' => ['required', 'integer', 'distinct'],
            'details.*.jumlah_diterima' => ['required', 'integer', 'min:0'],
            'details.*.kondisi_barang' => ['required', 'string', 'max:100'],
            'details.*.hasil_pemeriksaan' => [
                'required',
                Rule::in([DetailPenerimaan::HASIL_SESUAI, DetailPenerimaan::HASIL_TIDAK_SESUAI]),
            ],
            'details.*.catatan' => ['nullable', 'string'],
            'details.*.ketidaksesuaian' => ['nullable', 'array'],
            'details.*.ketidaksesuaian.*.jenis_ketidaksesuaian' => [
                'required',
                Rule::in(Ketidaksesuaian::JENIS_OPTIONS),
            ],
            'details.*.ketidaksesuaian.*.jumlah_bermasalah' => ['required', 'integer', 'min:1'],
            'details.*.ketidaksesuaian.*.deskripsi' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_surat_jalan.required' => 'Nomor surat jalan wajib diisi.',
            'nomor_surat_jalan.max' => 'Nomor surat jalan maksimal 50 karakter.',
            'tanggal_terima.required' => 'Tanggal penerimaan wajib diisi.',
            'tanggal_terima.date' => 'Tanggal penerimaan tidak valid.',
            'details.required' => 'Seluruh detail barang pada Purchase Order wajib diisi.',
            'details.*.id_detail_po.required' => 'Detail Purchase Order wajib dipilih.',
            'details.*.id_detail_po.distinct' => 'Detail Purchase Order tidak boleh diduplikasi.',
            'details.*.jumlah_diterima.required' => 'Jumlah diterima wajib diisi.',
            'details.*.jumlah_diterima.integer' => 'Jumlah diterima harus berupa bilangan bulat.',
            'details.*.jumlah_diterima.min' => 'Jumlah diterima tidak boleh negatif.',
            'details.*.kondisi_barang.required' => 'Kondisi barang wajib diisi.',
            'details.*.kondisi_barang.max' => 'Kondisi barang maksimal 100 karakter.',
            'details.*.hasil_pemeriksaan.required' => 'Hasil pemeriksaan wajib dipilih.',
            'details.*.hasil_pemeriksaan.in' => 'Hasil pemeriksaan tidak valid.',
            'details.*.ketidaksesuaian.*.jenis_ketidaksesuaian.required' => 'Jenis ketidaksesuaian wajib dipilih.',
            'details.*.ketidaksesuaian.*.jenis_ketidaksesuaian.in' => 'Jenis ketidaksesuaian tidak valid.',
            'details.*.ketidaksesuaian.*.jumlah_bermasalah.required' => 'Jumlah bermasalah wajib diisi.',
            'details.*.ketidaksesuaian.*.jumlah_bermasalah.integer' => 'Jumlah bermasalah harus berupa bilangan bulat.',
            'details.*.ketidaksesuaian.*.jumlah_bermasalah.min' => 'Jumlah bermasalah minimal 1.',
            'details.*.ketidaksesuaian.*.deskripsi.required' => 'Deskripsi ketidaksesuaian wajib diisi.',
        ];
    }
}
