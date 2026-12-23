<?php

namespace App\Exceptions\Finance;

use RuntimeException;
use Throwable;

class FinanceConcurrencyException extends RuntimeException
{
    public function __construct(
        string $message = 'Data sedang diproses oleh permintaan lain. Periksa data terbaru lalu coba lagi.',
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
