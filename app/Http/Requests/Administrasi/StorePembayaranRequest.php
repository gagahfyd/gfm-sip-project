<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) === true;
    }

    public function rules(): array
    {
        return [
            'tanggal_pembayaran' => ['required', 'date'],
            'jumlah_pembayaran' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'gt:0'],
            'metode_pembayaran' => ['required', Rule::in(['cash', 'transfer_bank'])],
            'keterangan' => ['nullable', 'string'],
            'file_bukti_pembayaran' => [
                'required',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
            'token_idempotensi' => ['required', 'string', 'max:128'],
        ];
    }

    public function attributes(): array
    {
        return [
            'file_bukti_pembayaran' => 'bukti pembayaran',
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_pembayaran.required' => 'Tanggal pembayaran wajib diisi.',
            'tanggal_pembayaran.date' => 'Tanggal pembayaran tidak valid.',
            'jumlah_pembayaran.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah_pembayaran.regex' => 'Jumlah pembayaran harus berupa angka dengan maksimal dua angka desimal.',
            'jumlah_pembayaran.gt' => 'Jumlah pembayaran harus lebih besar dari 0.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran harus Tunai atau Transfer Bank.',
            'file_bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'file_bukti_pembayaran.file' => 'Bukti pembayaran tidak valid.',
            'file_bukti_pembayaran.mimetypes' => 'Bukti pembayaran harus berupa berkas PDF, JPG, JPEG, atau PNG yang valid.',
            'file_bukti_pembayaran.mimes' => 'Bukti pembayaran harus berupa PDF, JPG, JPEG, atau PNG.',
            'file_bukti_pembayaran.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
            'token_idempotensi.required' => 'Token pembayaran tidak tersedia. Muat ulang formulir.',
        ];
    }
}