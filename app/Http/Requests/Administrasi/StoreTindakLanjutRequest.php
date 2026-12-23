<?php

namespace App\Http\Requests\Administrasi;

use App\Models\TindakLanjut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTindakLanjutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TindakLanjut::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis_tindak_lanjut' => ['required', Rule::in(TindakLanjut::JENIS_OPTIONS)],
            'tanggal_tindak_lanjut' => ['required', 'date'],
            'hasil_tindak_lanjut' => ['nullable', 'string'],
            'keterangan' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_tindak_lanjut.required' => 'Jenis tindak lanjut wajib dipilih.',
            'jenis_tindak_lanjut.in' => 'Jenis tindak lanjut tidak valid.',
            'tanggal_tindak_lanjut.required' => 'Tanggal tindak lanjut wajib diisi.',
            'tanggal_tindak_lanjut.date' => 'Tanggal tindak lanjut tidak valid.',
        ];
    }
}
