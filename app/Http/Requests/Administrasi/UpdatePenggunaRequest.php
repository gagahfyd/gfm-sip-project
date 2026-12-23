<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePenggunaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('username')) {
            $this->merge([
                'username' => Str::lower(trim((string) $this->input('username'))),
            ]);
        }
    }

    public function rules(): array
    {
        $pengguna = $this->route('pengguna');

        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('pengguna', 'username')->ignore($pengguna->id_pengguna, 'id_pengguna'),
            ],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'status' => ['required', 'boolean'],
        ];
    }
}
