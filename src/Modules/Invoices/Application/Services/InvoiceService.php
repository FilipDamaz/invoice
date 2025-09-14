<?php

declare(strict_types=1);

namespace Modules\Invoices\Application\Services;

use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;
use Modules\Notifications\Application\Facades\NotificationFacade;
use Modules\Notifications\Api\Dtos\NotifyData;
use Ramsey\Uuid\Uuid;

final class InvoiceService
{
    public function __construct(
        private InvoiceRepositoryInterface $repository,
        private NotificationFacade $notificationFacade,
    ) {}

    /**
     * @throws CannotSendInvoiceException
     */
    public function sendInvoice(string $invoiceId): void
    {
        $invoiceVO = InvoiceId::fromString($invoiceId);
        $invoice = $this->repository->findById($invoiceVO);

        if ($invoice === null) {
            throw new CannotSendInvoiceException("Invoice not found: {$invoiceId}");
        }

        if (!$invoice->isDraft()) {
            throw new CannotSendInvoiceException("Invoice must be in draft to send");
        }

        if (!$invoice->hasValidLines()) {
            throw new CannotSendInvoiceException("Invoice contains invalid lines");
        }

        $invoice->markAsSending();
        $this->repository->save($invoice);

        $notify = new NotifyData(
            resourceId: Uuid::fromString($invoiceId),
            toEmail: $invoice->getCustomerEmail(),
            subject: "Invoice {$invoice->getId()}",
            message: "Your invoice total is {$invoice->getTotalPrice()}",
        );

        $this->notificationFacade->notify($notify);
    }

    public function markAsSentToClient(string $invoiceId): void
    {
        $invoiceVO = InvoiceId::fromString($invoiceId);
        $invoice = $this->repository->findById($invoiceVO);

        if ($invoice === null) {
            throw new CannotSendInvoiceException("Invoice not found: {$invoiceId}");
        }

        if (!$invoice->isSending()) {
            throw new CannotSendInvoiceException("Invoice must be sending to mark as sent-to-client");
        }

        $invoice->markAsSentToClient();
        $this->repository->save($invoice);
    }
}
