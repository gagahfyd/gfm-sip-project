<?php

namespace App\Exceptions\Receiving;

use RuntimeException;
use Throwable;

class GoodsReceivingConcurrencyException extends RuntimeException
{
    public function __construct(
        string $message = 'Penerimaan barang sedang diproses oleh permintaan lain. Periksa status Purchase Order lalu coba lagi.',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
