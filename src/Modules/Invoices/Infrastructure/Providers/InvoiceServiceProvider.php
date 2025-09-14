<?php

declare(strict_types=1);

namespace Modules\Invoices\Infrastructure\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Invoices\Domain\Repositories\InvoiceRepositoryInterface;
use Modules\Invoices\Infrastructure\Persistence\Eloquent\InvoiceRepository;
use Modules\Invoices\UI\Http\Controllers\InvoiceController;
use Modules\Invoices\UI\Http\Controllers\WebhookController;
use Modules\Invoices\Application\Handlers\CreateInvoiceHandler;
use Modules\Invoices\Application\Handlers\SendInvoiceHandler;

/**
 * Binds repository and registers routes.
 */
final class InvoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InvoiceRepositoryInterface::class, InvoiceRepository::class);

        // Bind handlers so they can be injected (Laravel will auto-resolve dependencies)
        $this->app->singleton(CreateInvoiceHandler::class);
        $this->app->singleton(SendInvoiceHandler::class);
    }

    public function boot(): void
    {
        // load routes from module
        $this->loadRoutesFrom(__DIR__ . '/../../UI/routes.php');
    }
}
