<?php

namespace App\Http\Requests\Administrasi;

use App\Models\PurchaseOrder;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PurchaseOrder::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_vendor' => ['nullable', 'integer', 'exists:vendor,id_vendor'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_detail_pengadaan' => ['required', 'integer', 'distinct'],
            'items.*.jumlah_pesan' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_vendor.exists' => 'Vendor yang dipilih tidak ditemukan.',
            'items.required' => 'Minimal satu detail barang harus dipilih.',
            'items.min' => 'Minimal satu detail barang harus dipilih.',
            'items.*.id_detail_pengadaan.required' => 'Detail pengadaan wajib dipilih.',
            'items.*.id_detail_pengadaan.distinct' => 'Detail pengadaan tidak boleh diduplikasi dalam satu Purchase Order.',
            'items.*.jumlah_pesan.required' => 'Jumlah pesan wajib diisi.',
            'items.*.jumlah_pesan.integer' => 'Jumlah pesan harus berupa bilangan bulat.',
            'items.*.jumlah_pesan.min' => 'Jumlah pesan minimal 1.',
        ];
    }
}
