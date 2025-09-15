<?php

declare(strict_types=1);

namespace Modules\Invoices\Application\Commands\Handlers;

use Modules\Invoices\Application\Commands\SendInvoiceCommand;
use Modules\Invoices\Application\Services\InvoiceService;
use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;

final class SendInvoiceHandler
{
    public function __construct(private InvoiceService $invoiceService)
    {
    }

    /**
     * @throws CannotSendInvoiceException
     */
    public function handle(SendInvoiceCommand $command): void
    {
        $this->invoiceService->sendInvoice($command->invoiceId);
    }
}
