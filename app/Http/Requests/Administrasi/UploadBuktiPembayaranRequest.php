<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class UploadBuktiPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) === true;
    }

    public function rules(): array
    {
        return [
            'file_bukti_pembayaran' => [
                'required',
                'file',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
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
            'file_bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'file_bukti_pembayaran.file' => 'Bukti pembayaran tidak valid.',
            'file_bukti_pembayaran.mimetypes' => 'Bukti pembayaran harus berupa berkas PDF, JPG, JPEG, atau PNG yang valid.',
            'file_bukti_pembayaran.mimes' => 'Bukti pembayaran harus berupa PDF, JPG, JPEG, atau PNG.',
            'file_bukti_pembayaran.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ];
    }
}
