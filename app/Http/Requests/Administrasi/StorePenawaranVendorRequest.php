<?php

namespace App\Http\Requests\Administrasi;

use App\Enums\UserRole;
use App\Models\DetailPengadaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StorePenawaranVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::ADMIN) ?? false;
    }

    public function rules(): array
    {
        return [
            'id_vendor' => [
                'required',
                'integer',
                'exists:vendor,id_vendor',
                $this->uniqueVendorRule(),
            ],
            'tanggal_penawaran' => ['required', 'date'],
            'harga_penawaran' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'jumlah_ditawarkan' => [
                'required',
                'integer',
                'min:1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $detail = $this->detail();

                    if ($detail !== null && is_numeric($value) && (int) $value !== (int) $detail->jumlah) {
                        $fail('Jumlah ditawarkan harus sama dengan jumlah kebutuhan detail pengadaan.');
                    }
                },
            ],
            'estimasi_pengiriman' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string'],
            'id_detail_pengadaan' => ['prohibited'],
            'status_pemilihan' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_vendor' => 'vendor',
            'tanggal_penawaran' => 'tanggal penawaran',
            'harga_penawaran' => 'harga penawaran',
            'jumlah_ditawarkan' => 'jumlah ditawarkan',
            'estimasi_pengiriman' => 'estimasi pengiriman',
            'keterangan' => 'keterangan',
        ];
    }

    public function messages(): array
    {
        return [
            'id_vendor.unique' => 'Vendor ini sudah memiliki penawaran pada detail pengadaan tersebut.',
            'harga_penawaran.decimal' => 'Harga penawaran maksimal 2 angka desimal.',
            'harga_penawaran.min' => 'Harga penawaran tidak boleh negatif.',
            'jumlah_ditawarkan.min' => 'Jumlah ditawarkan minimal 1.',
        ];
    }

    protected function uniqueVendorRule(): Unique
    {
        return Rule::unique('penawaran_vendor', 'id_vendor')
            ->where(fn ($query) => $query->where('id_detail_pengadaan', $this->detail()?->id_detail_pengadaan ?? 0));
    }

    protected function detail(): ?DetailPengadaan
    {
        $detail = $this->route('detail_pengadaan');

        return $detail instanceof DetailPengadaan ? $detail : null;
    }
}
