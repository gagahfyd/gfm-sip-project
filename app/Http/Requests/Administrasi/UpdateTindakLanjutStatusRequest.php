<?php

namespace App\Http\Requests\Administrasi;

use App\Models\TindakLanjut;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTindakLanjutStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tindakLanjut = $this->route('tindakLanjut');

        return $tindakLanjut instanceof TindakLanjut
            && ($this->user()?->can('update', $tindakLanjut) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([TindakLanjut::STATUS_SELESAI])],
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
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Status tindak lanjut hanya dapat diubah menjadi Selesai.',
        ];
    }
}
