<?php

declare(strict_types=1);

namespace Modules\Invoices\Application\Services;

use Modules\Invoices\Domain\Entities\Invoice;
use Modules\Invoices\Domain\Entities\InvoiceProductLine;
use Modules\Invoices\Domain\Enums\StatusEnum;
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
        private NotificationFacade $notifications,
    ) {}

    /**
     *
     * @param string $customerName
     * @param string $customerEmail
     * @param array<int, array{name:string, quantity:int, price:int}> $lines
     */
    public function createInvoice(string $customerName, string $customerEmail, array $lines = []): Invoice
    {
        $invoice = new Invoice(
            InvoiceId::generate(),
            $customerName,
            $customerEmail,
        );

        foreach ($lines as $line) {
            $productLine = new InvoiceProductLine(
                $line['name'],
                $line['quantity'],
                $line['price'],
            );

            $invoice->addProductLine($productLine);
        }

        $this->repository->save($invoice);

        return $invoice;
    }

    /**
     *
     * @throws CannotSendInvoiceException
     */
    public function sendInvoice(InvoiceId $invoiceId): void
    {
        $invoice = $this->repository->findById($invoiceId);
        if ($invoice === null) {
            throw new \InvalidArgumentException('Invoice not found');
        }

        if (!$invoice->canBeSent()) {
            throw new CannotSendInvoiceException('Invoice cannot be sent. Either not draft or invalid lines.');
        }

        $invoice->markAsSending();

        $this->repository->save($invoice);

        $this->notifications->notify(new NotifyData(
            resourceId: Uuid::fromString($invoiceId->toString()), // <-- konwersja InvoiceId na UuidInterface
            toEmail: $invoice->getCustomerEmail(),
            subject: "Invoice #{$invoiceId->toString()}",
            message: "Your invoice total is {$invoice->getTotalPrice()}"
        ));
    }

    /**
     *
     * @throws CannotSendInvoiceException
     */
    public function markAsSentToClient(InvoiceId $invoiceId): void
    {
        $invoice = $this->repository->findById($invoiceId);
        if ($invoice === null) {
            throw new \InvalidArgumentException('Invoice not found');
        }

        $invoice->markAsSentToClient();
        $this->repository->save($invoice);
    }
}
