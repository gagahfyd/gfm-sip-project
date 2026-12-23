<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransaksiPengadaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'id_klien' => ['required', 'integer', Rule::exists('klien', 'id_klien')],
            'tanggal_transaksi' => ['required', 'date'],
            'nama_proyek' => ['required', 'string', 'max:150'],
            'jenis_pengadaan' => ['required', Rule::in(['barang', 'jasa'])],
            'deskripsi' => ['nullable', 'string'],
            'skema_pembayaran' => ['required', Rule::in(['lunas', 'dp_lunas'])],
            'persentase_dp' => ['nullable', 'required_if:skema_pembayaran,dp_lunas', 'numeric', 'gt:0', 'lt:100', 'decimal:0,2'],
            'tanggal_jatuh_tempo_dp' => ['nullable', 'required_if:skema_pembayaran,dp_lunas', 'date', 'before:tanggal_jatuh_tempo_pelunasan'],
            'tanggal_jatuh_tempo_pelunasan' => ['required', 'date'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('skema_pembayaran') !== 'lunas') {
                return;
            }

            if ($this->filled('persentase_dp') || $this->filled('tanggal_jatuh_tempo_dp')) {
                $validator->errors()->add(
                    'skema_pembayaran',
                    'Transaksi lunas tidak boleh memiliki persentase atau tanggal jatuh tempo DP.',
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'id_klien' => 'klien',
            'tanggal_transaksi' => 'tanggal transaksi',
            'nama_proyek' => 'nama proyek',
            'jenis_pengadaan' => 'jenis pengadaan',
            'deskripsi' => 'deskripsi',
            'status_transaksi' => 'status transaksi',
            'skema_pembayaran' => 'skema pembayaran',
            'persentase_dp' => 'persentase DP',
            'tanggal_jatuh_tempo_dp' => 'tanggal jatuh tempo DP',
            'tanggal_jatuh_tempo_pelunasan' => 'tanggal jatuh tempo pelunasan',
        ];
    }

    public function messages(): array
    {
        return [
            'id_klien.required' => 'Klien wajib dipilih.',
            'id_klien.exists' => 'Klien yang dipilih tidak tersedia.',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal_transaksi.date' => 'Tanggal transaksi tidak valid.',
            'nama_proyek.required' => 'Nama proyek wajib diisi.',
            'jenis_pengadaan.required' => 'Jenis pengadaan wajib dipilih.',
            'jenis_pengadaan.in' => 'Jenis pengadaan harus barang atau jasa.',
            'status_transaksi.required' => 'Status transaksi wajib dipilih.',
            'status_transaksi.in' => 'Status transaksi tidak valid.',
            'skema_pembayaran.required' => 'Skema pembayaran wajib dipilih.',
            'skema_pembayaran.in' => 'Skema pembayaran harus lunas atau DP + Lunas.',
            'persentase_dp.required_if' => 'Persentase DP wajib diisi untuk skema DP + Lunas.',
            'persentase_dp.numeric' => 'Persentase DP harus berupa angka.',
            'persentase_dp.gt' => 'Persentase DP harus lebih besar dari 0%.',
            'persentase_dp.lt' => 'Persentase DP harus kurang dari 100%.',
            'persentase_dp.decimal' => 'Persentase DP maksimal dua angka desimal.',
            'tanggal_jatuh_tempo_dp.required_if' => 'Tanggal jatuh tempo DP wajib diisi untuk skema DP + Lunas.',
            'tanggal_jatuh_tempo_dp.date' => 'Tanggal jatuh tempo DP tidak valid.',
            'tanggal_jatuh_tempo_dp.before' => 'Tanggal jatuh tempo DP harus lebih awal daripada pelunasan.',
            'tanggal_jatuh_tempo_pelunasan.required' => 'Tanggal jatuh tempo pelunasan wajib diisi.',
            'tanggal_jatuh_tempo_pelunasan.date' => 'Tanggal jatuh tempo pelunasan tidak valid.',
        ];
    }
}
