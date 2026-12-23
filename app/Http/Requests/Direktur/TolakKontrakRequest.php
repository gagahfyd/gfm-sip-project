<?php

namespace App\Http\Requests\Direktur;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class TolakKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::DIREKTUR) ?? false;
    }

    public function prepareForValidation(): void
    {
        $catatan = $this->input('catatan_penolakan');

        if (is_string($catatan)) {
            $this->merge([
                'catatan_penolakan' => trim($catatan),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'catatan_penolakan' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_penolakan' => 'alasan penolakan',
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'catatan_penolakan.string' => 'Alasan penolakan tidak valid.',
        ];
    }
}
