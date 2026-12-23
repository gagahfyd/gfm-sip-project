<?php

namespace App\Http\Requests\Direktur;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class SetujuiKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::DIREKTUR) ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
