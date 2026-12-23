<?php

namespace App\Exceptions\Finance;

use App\Models\Invoice;
use RuntimeException;

class InvoiceAlreadyExistsException extends RuntimeException
{
    public function __construct(public readonly Invoice $invoice)
    {
        parent::__construct('Kontrak ini sudah memiliki invoice.');
    }
}