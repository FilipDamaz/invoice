<?php

declare(strict_types=1);

namespace Modules\Invoices\UI\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Invoices\Application\Commands\CreateInvoiceCommand;
use Modules\Invoices\Application\Commands\Handlers\CreateInvoiceHandler;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;
use Modules\Invoices\UI\Http\Controllers\Requests\CreateInvoiceRequest;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Application\Services\InvoiceService;
use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;
use Modules\Invoices\Domain\Exceptions\InvoiceNotFoundException;
use Illuminate\Validation\ValidationException;

final class InvoiceController
{
    public function __construct(
        private CreateInvoiceHandler $createHandler,
        private InvoiceRepositoryInterface $repository,
        private InvoiceService $service
    ) {
    }

    /**
     * Tworzy nową fakturę.
     */
    public function store(CreateInvoiceRequest $request): JsonResponse
    {
        try {
            $payload = $request->validatedPayload();

            $command = new CreateInvoiceCommand(
                $payload['customer_name'],
                $payload['customer_email'],
                $payload['lines'] ?? []
            );

            $invoiceId = $this->createHandler->handle($command);

            return response()->json([
                'ok' => true,
                'invoice_id' => $invoiceId->toString(),
                'status' => 'draft',
            ], 201);
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (\Throwable $e) {
            return $this->handleException($e, 422);
        }
    }

    /**
     * Pokazuje fakturę.
     */
    public function show(string $id): JsonResponse
    {
        $invoice = $this->repository->findById(InvoiceId::fromString($id));
        if ($invoice === null) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json($invoice->toPrimitives(), 200);
    }

    /**
     * Wysyła fakturę do klienta.
     */
    public function send(string $invoiceId): JsonResponse
    {
        try {
            $this->service->sendInvoice(InvoiceId::fromString($invoiceId));
            return response()->json(['ok' => true], 200);
        } catch (CannotSendInvoiceException $e) {
            return $this->handleException($e, 409);
        } catch (InvoiceNotFoundException $e) {
            return $this->handleException($e, 404);
        } catch (\Throwable $e) {
            return $this->handleException($e, 500);
        }
    }

    /**
     * Obsługuje ogólne wyjątki domenowe i systemowe.
     */
    private function handleException(\Throwable $e, int $status = 400): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => $e->getMessage(),
        ], $status);
    }

    /**
     * Obsługuje wyjątki walidacji requestów.
     */
    private function handleValidationException(ValidationException $e): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors(),
        ], 422);
    }
}
