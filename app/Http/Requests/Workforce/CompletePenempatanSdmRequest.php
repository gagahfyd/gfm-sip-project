<?php

namespace App\Http\Requests\Workforce;

use Illuminate\Foundation\Http\FormRequest;

class CompletePenempatanSdmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal_selesai' => ['nullable', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_selesai' => 'tanggal selesai',
        ];
    }
}
