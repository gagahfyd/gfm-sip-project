<?php

namespace App\Http\Requests\Workforce;

use Illuminate\Foundation\Http\FormRequest;

class UploadSignedPksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'file_pks' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'tanggal_penandatanganan' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_pks.mimes' => 'Dokumen PKS bertanda tangan harus berformat PDF, JPG, atau PNG.',
            'file_pks.max' => 'Ukuran dokumen PKS maksimal 5 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'file_pks' => 'dokumen PKS bertanda tangan',
            'tanggal_penandatanganan' => 'tanggal penandatanganan',
        ];
    }
}
