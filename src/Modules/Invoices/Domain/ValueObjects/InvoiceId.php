<?php

declare(strict_types=1);

namespace Modules\Invoices\Domain\ValueObjects;

final readonly class InvoiceId
{
    public function __construct(private string $value)
    {
    }

    public static function generate(): self
    {
        // 32 hex chars unique id
        return new self(bin2hex(random_bytes(16)));
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
