<?php

namespace App\Exceptions\Procurement;

use RuntimeException;

class PurchaseOrderNumberRetryExhaustedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nomor Purchase Order gagal dialokasikan. Silakan coba lagi.');
    }
}
