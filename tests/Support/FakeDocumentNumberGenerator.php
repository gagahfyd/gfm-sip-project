<?php

namespace Tests\Support;

use App\Services\Finance\DocumentNumberGenerator;

final class FakeDocumentNumberGenerator extends DocumentNumberGenerator
{
    public function __construct(
        private array $invoiceNumbers = [],
        private array $receiptNumbers = []
    ) {
    }

    public function nextInvoiceNumber(int $year): string
    {
        return array_shift($this->invoiceNumbers) ?? parent::nextInvoiceNumber($year);
    }

    public function nextReceiptNumber(int $year): string
    {
        return array_shift($this->receiptNumbers) ?? parent::nextReceiptNumber($year);
    }
}