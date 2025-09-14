<?php

declare(strict_types=1);

namespace Modules\Invoices\Application\Commands\Handlers;

use Modules\Invoices\Application\Commands\CreateInvoiceCommand;
use Modules\Invoices\Domain\Entities\Invoice;
use Modules\Invoices\Domain\Entities\InvoiceProductLine;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;

final class CreateInvoiceHandler
{
    public function __construct(private InvoiceRepositoryInterface $repository)
    {
    }

    public function handle(CreateInvoiceCommand $command): InvoiceId
    {
        $id = InvoiceId::generate();
        $invoice = new Invoice($id, $command->customerName, $command->customerEmail);

        foreach ($command->lines as $l) {
            // validation happens inside InvoiceProductLine constructor
            $invoice->addProductLine(InvoiceProductLine::fromArray($l));
        }

        $this->repository->save($invoice);

        return $id;
    }
}
