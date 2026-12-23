<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenagaKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'keahlian' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(['tersedia', 'ditempatkan', 'tidak_aktif'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama lengkap',
            'alamat' => 'alamat',
            'nomor_telepon' => 'nomor telepon',
            'keahlian' => 'keahlian',
            'status' => 'status',
        ];
    }
}
