<?php

namespace App\Http\Requests\Workforce;

use Illuminate\Foundation\Http\FormRequest;

class StorePksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'id_tenaga_kerja' => ['required', 'integer', 'exists:tenaga_kerja,id_tenaga_kerja'],
            'tanggal_pembuatan' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_tenaga_kerja' => 'tenaga kerja',
            'tanggal_pembuatan' => 'tanggal pembuatan',
        ];
    }
}
