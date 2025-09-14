<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Listeners;

use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Domain\Events\InvoiceSentEvent;

final readonly class ResourceDeliveredListener
{
    public function __construct(
        private InvoiceRepositoryInterface $repository,
    ) {}

    public function handle(InvoiceSentEvent $event): void
    {
        $invoice = $this->repository->find($event->invoiceId);
        $invoice->markAsSentToClient();
        $this->repository->save($invoice);
    }
}
