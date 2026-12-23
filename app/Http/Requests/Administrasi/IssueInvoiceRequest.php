<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class IssueInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) === true;
    }

    public function rules(): array
    {
        return [];
    }
}