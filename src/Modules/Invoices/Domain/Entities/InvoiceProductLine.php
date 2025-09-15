<?php

declare(strict_types=1);

namespace Modules\Invoices\Domain\Entities;

use Modules\Invoices\Domain\Exceptions\InvalidInvoiceLineException;

final class InvoiceProductLine
{
    public function __construct(
        private string $productName,
        private int $quantity,
        private int $price, // integer (cena jednostkowa)
    ) {
        if ($quantity <= 0 || $price <= 0) {
            throw new InvalidInvoiceLineException('Quantity and price must be positive integers greater than zero.');
        }
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getTotalUnitPrice(): int
    {
        return $this->quantity * $this->price;
    }

    public function isValid(): bool
    {
        return $this->quantity > 0 && $this->price > 0;
    }

    /**
     * @return array{
     *     name: string,
     *     quantity: int,
     *     price: int,
     *     total_price: int
     * }
     */
    public function toArray(): array
    {
        return [
            'name' => $this->productName,
            'quantity' => $this->quantity,
            'price' => $this->price,
            'total_price' => $this->getTotalUnitPrice(),
        ];
    }

    /**
     * @param array{name?: string, quantity?: int, price?: int} $data
     */
    public static function fromArray(array $data): self
    {
        $productName = (string)($data['name'] ?? '');
        $quantity = (int)($data['quantity'] ?? 0);
        $price = (int)($data['price'] ?? 0);

        return new self($productName, $quantity, $price);
    }
}

