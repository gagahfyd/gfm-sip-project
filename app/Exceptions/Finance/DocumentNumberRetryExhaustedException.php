<?php

namespace App\Exceptions\Finance;

use RuntimeException;

class DocumentNumberRetryExhaustedException extends RuntimeException
{
    public function __construct(string $documentType)
    {
        parent::__construct("Nomor {$documentType} gagal dialokasikan. Silakan coba lagi.");
    }
}