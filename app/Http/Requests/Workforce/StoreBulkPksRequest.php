<?php

namespace App\Http\Requests\Workforce;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class StoreBulkPksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'worker_ids' => ['required', 'array', 'min:1'],
            'worker_ids.*' => ['required', 'integer', 'distinct', 'exists:tenaga_kerja,id_tenaga_kerja'],
            'tanggal_pembuatan' => ['nullable', 'date'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.kategori' => ['required', 'string', 'max:150'],
            'categories.*.upah' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'categories.*.satuan_upah' => ['required', 'string', 'max:50'],
            'categories.*.jadwal_kerja' => ['required', 'string', 'max:255'],
            'categories.*.waktu_istirahat' => ['required', 'string', 'max:255'],
            'categories.*.ketentuan_lembur' => ['required', 'string', 'max:255'],
            'categories.*.lokasi_penempatan' => ['required', 'string', 'max:255'],
            'categories.*.durasi_kerja' => ['required', 'string', 'max:255'],
            'categories.*.fasilitas' => ['nullable', 'string', 'max:500'],
            'categories.*.ketentuan_tambahan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'worker_ids' => 'daftar tenaga kerja',
            'worker_ids.*' => 'tenaga kerja',
            'tanggal_pembuatan' => 'tanggal pembuatan',
            'categories' => 'ketentuan kerja per kategori',
            'categories.*.kategori' => 'kategori tenaga kerja',
            'categories.*.upah' => 'upah',
            'categories.*.satuan_upah' => 'satuan upah',
            'categories.*.jadwal_kerja' => 'jadwal kerja',
            'categories.*.waktu_istirahat' => 'waktu istirahat',
            'categories.*.ketentuan_lembur' => 'ketentuan lembur',
            'categories.*.lokasi_penempatan' => 'lokasi penempatan',
            'categories.*.durasi_kerja' => 'durasi kerja',
            'categories.*.fasilitas' => 'fasilitas kerja',
            'categories.*.ketentuan_tambahan' => 'ketentuan tambahan',
        ];
    }
}
