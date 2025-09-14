<?php

declare(strict_types=1);

namespace Modules\Invoices\UI\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Modules\Invoices\Application\Services\InvoiceService;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;

final class WebhookController
{
    public function __construct(private InvoiceService $service) {}

    /**
     * Expected payload:
     *  - resource_type: 'invoice'
     *  - resource_id: string
     */
    public function resourceDelivered(Request $request): JsonResponse
    {
        $payload = $request->only(['resource_type', 'resource_id']);

        if (($payload['resource_type'] ?? '') !== 'invoice' || empty($payload['resource_id'])) {
            return response()->json(['ok' => false, 'message' => 'Invalid payload'], 422);
        }

        try {
            $invoiceId = InvoiceId::fromString((string) $payload['resource_id']);
            $this->service->markAsSentToClient($invoiceId);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json(['ok' => true], 200);
    }
}
