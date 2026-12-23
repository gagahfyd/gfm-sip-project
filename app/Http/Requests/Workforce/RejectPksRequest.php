<?php

namespace App\Http\Requests\Workforce;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class RejectPksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::DIREKTUR) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->catatan_penolakan)) {
            $this->merge([
                'catatan_penolakan' => trim($this->catatan_penolakan),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'catatan_penolakan' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_penolakan' => 'alasan penolakan',
        ];
    }
}
