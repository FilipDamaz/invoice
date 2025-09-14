<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Notifications\Application\Facades\NotificationFacade;
use Modules\Notifications\Infrastructure\Drivers\DriverInterface;
use Mockery;

final class InvoiceModuleFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();


    }

    public function test_create_invoice_with_empty_lines(): void
    {
        $payload = [
            'customer_name' => 'Jan Kowalski',
            'customer_email' => 'jan@example.com',
        ];

        $response = $this->postJson('/api/invoices', $payload);
        $response->assertStatus(201);

        $invoiceId = $response->json('invoice_id');
        $this->assertNotEmpty($invoiceId, 'invoice_id should be returned on create');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'customer_name' => $payload['customer_name'],
            'customer_email' => $payload['customer_email'],
            'status' => 'draft',
        ]);

        $this->assertDatabaseMissing('invoice_product_lines', [
            'invoice_id' => $invoiceId,
        ]);
    }

    public function test_create_invoice_with_lines_and_view_returns_totals(): void
    {
        $lines = [
            ['name' => 'Produkt A', 'quantity' => 2, 'price' => 150],
            ['name' => 'Produkt B', 'quantity' => 1, 'price' => 50],
        ];

        $payload = [
            'customer_name' => 'Anna Nowak',
            'customer_email' => 'anna@example.com',
            'lines' => $lines,
        ];

        $create = $this->postJson('/api/invoices', $payload);
        $create->assertStatus(201);

        $invoiceId = $create->json('invoice_id');
        $this->assertNotEmpty($invoiceId);

        $get = $this->getJson("/api/invoices/{$invoiceId}");
        $get->assertStatus(200);

        $json = $get->json();

        $this->assertEquals($payload['customer_name'], $json['customer_name']);
        $this->assertEquals($payload['customer_email'], $json['customer_email']);
        $this->assertEquals('draft', $json['status']);

        $this->assertArrayHasKey('product_lines', $json);
        $this->assertCount(2, $json['product_lines']);

        $expectedFirstLineTotal = $lines[0]['quantity'] * $lines[0]['price'];
        $this->assertEquals($expectedFirstLineTotal, $json['product_lines'][0]['total_price']);

        $expectedTotal = $lines[0]['quantity'] * $lines[0]['price']
            + $lines[1]['quantity'] * $lines[1]['price'];
        $this->assertEquals($expectedTotal, $json['total_price']);
    }

    public function test_send_invoice_triggers_notification_and_webhook_marks_sent(): void
    {
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldReceive('send')
            ->once()
            ->withArgs(function ($toEmail, $subject, $message, $reference) {
                return str_contains($subject, 'Invoice') && str_contains($message, 'Your invoice total');
            });

        $facade = new NotificationFacade($driverMock);
        $this->app->singleton(NotificationFacade::class, fn() => $facade);


        $lines = [
            ['name' => 'Usługa X', 'quantity' => 3, 'price' => 100],
        ];

        $create = $this->postJson('/api/invoices', [
            'customer_name' => 'Piotr',
            'customer_email' => 'piotr@example.com',
            'lines' => $lines,
        ]);
        $create->assertStatus(201);
        $invoiceId = $create->json('invoice_id');
        $this->assertNotEmpty($invoiceId);

        $send = $this->postJson("/api/invoices/{$invoiceId}/send");
        $send->assertStatus(200);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'sending',
        ]);

        $web = $this->postJson('/api/webhooks/resource-delivered', [
            'resource_type' => 'invoice',
            'resource_id' => $invoiceId,
        ]);
        $web->assertStatus(200);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'sent-to-client',
        ]);
    }

    public function test_cannot_send_invoice_if_not_draft(): void
    {
        $invoiceId = $this->createInvoice([
            'customer_name' => 'Piotr',
            'customer_email' => 'piotr@example.com',
            'status' => 'sent-to-client', // nie draft
            'lines' => [
                ['name' => 'Usługa X', 'quantity' => 1, 'price' => 100],
            ],
        ]);

        $send = $this->postJson("/api/invoices/{$invoiceId}/send");

        $send->assertStatus(409);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'sent-to-client',
        ]);
    }

    public function test_cannot_mark_invoice_sent_to_client_if_not_sending(): void
    {
        $invoiceId = $this->createInvoice([
            'customer_name' => 'Piotr',
            'customer_email' => 'piotr@example.com',
            'status' => 'draft', // nie sending
            'lines' => [
                ['name' => 'Usługa X', 'quantity' => 1, 'price' => 100],
            ],
        ]);

        $web = $this->postJson('/api/webhooks/resource-delivered', [
            'resource_type' => 'invoice',
            'resource_id' => $invoiceId,
        ]);

        $web->assertStatus(409);

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'status' => 'draft',
        ]);
    }

    public function test_cannot_send_invoice_with_invalid_lines(): void
    {
        $payload = [
            'customer_name' => 'Piotr',
            'customer_email' => 'piotr@example.com',
            'lines' => [
                ['name' => 'Usługa X', 'quantity' => 0, 'price' => 100], // invalid
                ['name' => 'Usługa Y', 'quantity' => 1, 'price' => 0],   // invalid
            ],
        ];

        $response = $this->postJson('/api/invoices', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'lines.0.quantity',
            'lines.1.price',
        ]);
    }

    /**
     * Helper do tworzenia faktur w testach
     */
    private function createInvoice(array $data): string
    {
        $payload = [
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'],
            'lines' => $data['lines'] ?? [],
            'status' => $data['status'] ?? 'draft',
        ];

        $response = $this->postJson('/api/invoices', $payload);
        $response->assertStatus(201);

        if (isset($data['status']) && $data['status'] !== 'draft') {
            \DB::table('invoices')
                ->where('id', $response->json('invoice_id'))
                ->update(['status' => $data['status']]);
        }

        return $response->json('invoice_id');
    }

}
