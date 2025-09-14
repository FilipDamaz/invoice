<?php

declare(strict_types=1);

namespace Modules\Invoices\Application\Commands;

final readonly class CreateInvoiceCommand
{
    /**
     * @param array<int,array{name:string,quantity:int,price:int}> $lines
     */
    public function __construct(
        public string $customerName,
        public string $customerEmail,
        public array $lines = [],
    ) {
    }
}
