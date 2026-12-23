<?php

namespace App\Exceptions\Finance;

use RuntimeException;

class PaymentProofStorageException extends RuntimeException
{
    public function __construct(
        string $message = 'Bukti pembayaran gagal disimpan. Silakan coba lagi.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
