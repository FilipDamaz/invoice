<?php

declare(strict_types=1);

namespace Modules\Invoices\UI\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Invoices\Application\Commands\CreateInvoiceCommand;
use Modules\Invoices\Application\Commands\SendInvoiceCommand;
use Modules\Invoices\Application\Commands\Handlers\CreateInvoiceHandler;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;
use Modules\Invoices\UI\Http\Controllers\Requests\CreateInvoiceRequest;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Application\Services\InvoiceService;
use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;


final class InvoiceController
{
    public function __construct(
        private CreateInvoiceHandler $createHandler,
        private InvoiceRepositoryInterface $repository,
        private InvoiceService $service
    ) {
    }

    public function store(CreateInvoiceRequest $request): JsonResponse
    {
        $payload = $request->validatedPayload();

        $command = new CreateInvoiceCommand(
            $payload['customer_name'],
            $payload['customer_email'],
            $payload['lines'] ?? []
        );

        $invoiceId = $this->createHandler->handle($command);

        return response()->json([
            'invoice_id' => $invoiceId->toString(),
            'status' => 'draft',
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $invoice = $this->repository->findById(InvoiceId::fromString($id));
        if ($invoice === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json([
            'id' => $invoice->getId()->toString(),
            'customer_name' => $invoice->getCustomerName(),
            'customer_email' => $invoice->getCustomerEmail(),
            'status' => $invoice->getStatus()->value,
            'product_lines' => array_map(fn($line) => [
                'name' => $line->getProductName(),
                'quantity' => $line->getQuantity(),
                'price' => $line->getPrice(),
                'total_price' => $line->getTotalUnitPrice(), // suma qty*price
            ], $invoice->getProductLines()),
            'total_price' => array_sum(array_map(fn($line) => $line->getTotalUnitPrice(), $invoice->getProductLines())),
        ]);
    }

    public function send(string $invoiceId): JsonResponse
    {
        try {
            $this->service->sendInvoice(InvoiceId::fromString($invoiceId));
        } catch (CannotSendInvoiceException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage()
            ], 409);
        }

        return response()->json(['ok' => true], 200);
    }
}
