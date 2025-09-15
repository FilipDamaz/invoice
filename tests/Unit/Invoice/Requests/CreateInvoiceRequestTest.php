<?php

declare(strict_types=1);

namespace Tests\Unit\Requests;

use Modules\Invoices\UI\Http\Controllers\Requests\CreateInvoiceRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class CreateInvoiceRequestTest extends TestCase
{
    public function test_valid_payload_passes_validation(): void
    {
        $payload = [
            'customer_name' => 'Jan Kowalski',
            'customer_email' => 'jan@example.com',
            'lines' => [
                ['name' => 'Produkt A', 'quantity' => 2, 'price' => 100],
            ],
        ];

        $request = new CreateInvoiceRequest();

        $validator = Validator::make($payload, $request->rules());

        $this->assertFalse($validator->fails(), 'Validation should pass for valid payload.');
    }

    public function test_missing_customer_name_fails_validation(): void
    {
        $payload = [
            'customer_email' => 'jan@example.com',
        ];

        $request = new CreateInvoiceRequest();
        $validator = Validator::make($payload, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('customer_name', $validator->errors()->messages());
    }

    public function test_invalid_email_fails_validation(): void
    {
        $payload = [
            'customer_name' => 'Jan Kowalski',
            'customer_email' => 'not-an-email',
        ];

        $request = new CreateInvoiceRequest();
        $validator = Validator::make($payload, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('customer_email', $validator->errors()->messages());
    }

    public function test_invalid_lines_fail_validation(): void
    {
        $payload = [
            'customer_name' => 'Jan Kowalski',
            'customer_email' => 'jan@example.com',
            'lines' => [
                ['name' => '', 'quantity' => 0, 'price' => -5],
            ],
        ];

        $request = new CreateInvoiceRequest();
        $validator = Validator::make($payload, $request->rules());

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->messages();

        $this->assertArrayHasKey('lines.0.name', $errors);
        $this->assertArrayHasKey('lines.0.quantity', $errors);
        $this->assertArrayHasKey('lines.0.price', $errors);
    }

    public function test_lines_are_optional(): void
    {
        $payload = [
            'customer_name' => 'Jan Kowalski',
            'customer_email' => 'jan@example.com',
        ];

        $request = new CreateInvoiceRequest();
        $validator = Validator::make($payload, $request->rules());

        $this->assertFalse($validator->fails(), 'Validation should pass when lines are omitted.');
    }
}
