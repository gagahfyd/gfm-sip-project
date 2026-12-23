<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class UploadKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'file_kontrak' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'file_kontrak' => 'dokumen kontrak',
        ];
    }

    public function messages(): array
    {
        return [
            'file_kontrak.required' => 'Dokumen kontrak wajib diunggah.',
            'file_kontrak.file' => 'Dokumen kontrak tidak valid.',
            'file_kontrak.mimes' => 'Dokumen kontrak harus berupa PDF, JPG, JPEG, atau PNG.',
            'file_kontrak.max' => 'Ukuran dokumen kontrak maksimal 10 MB.',
        ];
    }
}
