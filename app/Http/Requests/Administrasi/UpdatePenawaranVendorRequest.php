<?php

namespace App\Http\Requests\Administrasi;

use App\Models\PenawaranVendor;
use Illuminate\Validation\Rules\Unique;

class UpdatePenawaranVendorRequest extends StorePenawaranVendorRequest
{
    protected function uniqueVendorRule(): Unique
    {
        return parent::uniqueVendorRule()
            ->ignore($this->penawaran()?->id_penawaran, 'id_penawaran');
    }

    private function penawaran(): ?PenawaranVendor
    {
        $penawaran = $this->route('penawaran_vendor');

        return $penawaran instanceof PenawaranVendor ? $penawaran : null;
    }
}
