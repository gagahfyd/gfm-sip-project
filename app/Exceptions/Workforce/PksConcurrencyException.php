<?php

namespace App\Exceptions\Workforce;

use RuntimeException;
use Throwable;

class PksConcurrencyException extends RuntimeException
{
    public function __construct(string $message = 'Proses PKS sedang bertabrakan dengan transaksi lain. Silakan coba lagi.', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
