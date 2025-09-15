<?php

declare(strict_types=1);

namespace Modules\Invoices\Domain\Entities;

use Modules\Invoices\Domain\Enums\StatusEnum;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;
use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;

final class Invoice
{
    /** @var InvoiceProductLine[] */
    private array $productLines = [];

    public function __construct(
        private InvoiceId $id,
        private string $customerName,
        private string $customerEmail,
        private StatusEnum $status = StatusEnum::Draft,
    ) {
    }

    /**
     * Factory to reconstitute an invoice from persistence (repository).
     *
     * @param InvoiceProductLine[] $lines
     */
    public static function reconstitute(InvoiceId $id, string $customerName, string $customerEmail, StatusEnum $status, array $lines = []): self
    {
        $invoice = new self($id, $customerName, $customerEmail, $status);
        foreach ($lines as $line) {
            $invoice->addProductLine($line);
        }
        return $invoice;
    }

    public function getId(): InvoiceId
    {
        return $this->id;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    /** @return InvoiceProductLine[] */
    public function getProductLines(): array
    {
        return $this->productLines;
    }

    public function addProductLine(InvoiceProductLine $line): void
    {
        $this->productLines[] = $line;
    }

    public function getTotalPrice(): int
    {
        $sum = 0;
        foreach ($this->productLines as $line) {
            $sum += $line->getTotalUnitPrice();
        }
        return $sum;
    }

    public function canBeSent(): bool
    {

        if ($this->status !== StatusEnum::Draft) {
            return false;
        }

        if (empty($this->productLines)) {
            return false;
        }

        foreach ($this->productLines as $line) {
            if (!$line->isValid()) {
                return false;
            }
        }
        return true;
    }

    /**
     * Transition invoice to 'sending'. Enforces precondition (must be Draft).
     *
     * @throws CannotSendInvoiceException
     */
    public function markAsSending(): void
    {
        if ($this->status !== StatusEnum::Draft) {
            throw new CannotSendInvoiceException('Invoice must be in draft to be marked as sending.');
        }
        $this->status = StatusEnum::Sending;
    }

    /**
     * Transition invoice to 'sent-to-client'. Enforces precondition (must be Sending).
     *
     * @throws CannotSendInvoiceException
     */
    public function markAsSentToClient(): void
    {
        if ($this->status !== StatusEnum::Sending) {
            throw new CannotSendInvoiceException('Invoice must be in sending to be marked as sent-to-client.');
        }
        $this->status = StatusEnum::SentToClient;
    }

    public function getStatus(): StatusEnum
    {
        return $this->status;
    }

    /**
     * @return array{
     *     invoice_id: string,
     *     status: string,
     *     customer_name: string,
     *     customer_email: string,
     *     product_lines: array<int, array{name: string, quantity: int, price: int, total_price: int}>,
     *     total_price: int
     * }
     */
    public function toPrimitives(): array
    {
        return [
            'invoice_id' => $this->id->toString(),
            'status' => $this->status->value,
            'customer_name' => $this->customerName,
            'customer_email' => $this->customerEmail,
            'product_lines' => array_map(fn(InvoiceProductLine $l) => $l->toArray(), $this->productLines),
            'total_price' => $this->getTotalPrice(),
        ];
    }
    public function isDraft(): bool
    {
        return $this->status === StatusEnum::Draft;
    }

    public function isSending(): bool
    {
        return $this->status === StatusEnum::Sending;
    }

    public function isSentToClient(): bool
    {
        return $this->status === StatusEnum::SentToClient;
    }

    public function hasValidLines(): bool
    {
        if (empty($this->productLines)) {
            return false;
        }

        foreach ($this->productLines as $line) {
            if (!$line->isValid()) {
                return false;
            }
        }

        return true;
    }
}
