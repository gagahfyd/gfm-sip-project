<?php

namespace App\Exceptions\Procurement;

use RuntimeException;
use Throwable;

class PurchaseOrderConcurrencyException extends RuntimeException
{
    public function __construct(
        string $message = 'Purchase Order sedang diproses oleh permintaan lain. Periksa data terbaru lalu coba lagi.',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
