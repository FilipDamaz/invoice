<?php

declare(strict_types=1);

namespace Tests\Unit\Invoice\Services;

use Modules\Invoices\Application\Services\InvoiceService;
use Modules\Invoices\Domain\Entities\Invoice;
use Modules\Invoices\Domain\Entities\InvoiceProductLine;
use Modules\Invoices\Domain\Exceptions\CannotSendInvoiceException;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Domain\ValueObjects\InvoiceId;
use Modules\Notifications\Application\Facades\NotificationFacade;
use Mockery;
use Modules\Notifications\Infrastructure\Drivers\DriverInterface;
use PHPUnit\Framework\TestCase;

final class InvoiceServiceTest extends TestCase
{
    private NotificationFacade $notificationsFacade;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_invoice_saves_invoice(): void
    {
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldNotReceive('send');

        $this->notificationsFacade = new NotificationFacade($driverMock);

        /** @var InvoiceRepositoryInterface&\Mockery\MockInterface $repoMock */
        $repoMock = Mockery::mock(InvoiceRepositoryInterface::class);
        $repoMock->expects('save')->once();

        $service = new InvoiceService($repoMock, $this->notificationsFacade);

        $lines = [
            ['name' => 'Produkt A', 'quantity' => 2, 'price' => 100],
        ];

        $invoice = $service->createInvoice('Jan Kowalski', 'jan@example.com', $lines);

        $this->assertInstanceOf(Invoice::class, $invoice);
        $this->assertEquals('Jan Kowalski', $invoice->getCustomerName());
        $this->assertCount(1, $invoice->getProductLines());
        $this->assertEquals(200, $invoice->getTotalPrice());
    }

    public function test_send_invoice_marks_as_sending(): void
    {
        /** @var DriverInterface&\Mockery\MockInterface $driverMock */
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldReceive('send')->once();

        $this->notificationsFacade = new NotificationFacade($driverMock);

        $invoiceId = InvoiceId::generate();
        $invoice = new Invoice($invoiceId, 'Jan Kowalski', 'jan@example.com');
        $invoice->addProductLine(new InvoiceProductLine('Produkt A', 1, 100));

        /** @var InvoiceRepositoryInterface&\Mockery\MockInterface $repoMock */
        $repoMock = Mockery::mock(InvoiceRepositoryInterface::class);
        $repoMock->expects('findById')->with($invoiceId)->andReturn($invoice);
        $repoMock->expects('save')->once();

        $service = new InvoiceService($repoMock, $this->notificationsFacade);

        $service->sendInvoice($invoiceId);

        $this->assertEquals('sending', $invoice->getStatus()->value);
    }

    public function test_send_invoice_throws_if_cannot_be_sent(): void
    {
        /** @var DriverInterface&\Mockery\MockInterface $driverMock */
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldNotReceive('send');

        $this->notificationsFacade = new NotificationFacade($driverMock);

        $invoiceId = InvoiceId::generate();
        $invoice = new Invoice($invoiceId, 'Jan Kowalski', 'jan@example.com');

        /** @var InvoiceRepositoryInterface&\Mockery\MockInterface $repoMock */
        $repoMock = Mockery::mock(InvoiceRepositoryInterface::class);
        $repoMock->expects('findById')->with($invoiceId)->andReturn($invoice);

        $service = new InvoiceService($repoMock, $this->notificationsFacade);

        $this->expectException(CannotSendInvoiceException::class);
        $service->sendInvoice($invoiceId);
    }

    public function test_mark_as_sent_to_client_changes_status(): void
    {
        /** @var DriverInterface&\Mockery\MockInterface $driverMock */
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldNotReceive('send');

        $this->notificationsFacade = new NotificationFacade($driverMock);

        $invoiceId = InvoiceId::generate();
        $invoice = new Invoice($invoiceId, 'Jan Kowalski', 'jan@example.com');
        $invoice->addProductLine(new InvoiceProductLine('Produkt A', 1, 100));
        $invoice->markAsSending();

        /** @var InvoiceRepositoryInterface&\Mockery\MockInterface $repoMock */
        $repoMock = Mockery::mock(InvoiceRepositoryInterface::class);
        $repoMock->expects('findById')->with($invoiceId)->andReturn($invoice);
        $repoMock->expects('save')->once();

        $service = new InvoiceService($repoMock, $this->notificationsFacade);

        $service->markAsSentToClient($invoiceId);

        $this->assertEquals('sent-to-client', $invoice->getStatus()->value);
    }

    public function test_mark_as_sent_to_client_throws_if_invoice_not_found(): void
    {
        /** @var DriverInterface&\Mockery\MockInterface $driverMock */
        $driverMock = Mockery::mock(DriverInterface::class);
        $driverMock->shouldNotReceive('send');

        $this->notificationsFacade = new NotificationFacade($driverMock);

        $invoiceId = InvoiceId::generate();

        /** @var InvoiceRepositoryInterface&\Mockery\MockInterface $repoMock */
        $repoMock = Mockery::mock(InvoiceRepositoryInterface::class);
        $repoMock->expects('findById')->with($invoiceId)->andReturn(null);

        $service = new InvoiceService($repoMock, $this->notificationsFacade);

        $this->expectException(\InvalidArgumentException::class);
        $service->markAsSentToClient($invoiceId);
    }
}
