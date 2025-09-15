<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use Modules\Invoices\Domain\Entities\Invoice;
use Modules\Invoices\Domain\Entities\InvoiceProductLine;
use Modules\Invoices\Domain\Enums\StatusEnum;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;

final class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function save(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $attrs = [
                'id' => $invoice->getId()->toString(),
                'customer_name' => $invoice->getCustomerName(),
                'customer_email' => $invoice->getCustomerEmail(),
                'status' => $invoice->getStatus()->value,
            ];

            $eloquent = InvoiceEloquentModel::updateOrCreate(
                ['id' => $invoice->getId()->toString()],
                $attrs
            );

            // sync product lines: simple strategy - delete + recreate
            $eloquent->lines()->delete();

            foreach ($invoice->getProductLines() as $line) {
                /** @var InvoiceProductLine $line */
                $eloquent->lines()->create([
                    'name' => $line->getProductName(),
                    'quantity' => $line->getQuantity(),
                    'price' => $line->getPrice(),
                ]);
            }
        });
    }

    public function findById(InvoiceId $id): ?Invoice
    {
        $model = InvoiceEloquentModel::with('lines')->where('id', $id->toString())->first();
        if (!$model) {
            return null;
        }

        $lines = [];
        foreach ($model->lines as $lineModel) {
            $lines[] = InvoiceProductLine::fromArray([
                'name' => $lineModel->name,
                'quantity' => (int)$lineModel->quantity,
                'price' => (int)$lineModel->price,
            ]);
        }

        $status = StatusEnum::from($model->status);

        return Invoice::reconstitute(
            InvoiceId::fromString($model->id),
            (string)$model->customer_name,
            (string)$model->customer_email,
            $status,
            $lines
        );
    }
}
