<?php

namespace Tests\Support;

use App\Services\Procurement\PurchaseOrderNumberGenerator;

final class FakePurchaseOrderNumberGenerator extends PurchaseOrderNumberGenerator
{
    /**
     * @param  array<int, string>  $numbers
     */
    public function __construct(private array $numbers = [])
    {
    }

    public function next(int $year): string
    {
        return array_shift($this->numbers) ?? parent::next($year);
    }
}
