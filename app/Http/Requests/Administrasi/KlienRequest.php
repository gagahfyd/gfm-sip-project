<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class KlienRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string'],
            'nama_kontak' => ['nullable', 'string', 'max:100'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_perusahaan' => 'nama perusahaan',
            'alamat' => 'alamat',
            'nama_kontak' => 'nama kontak',
            'nomor_telepon' => 'nomor telepon',
            'email' => 'email',
        ];
    }
}
