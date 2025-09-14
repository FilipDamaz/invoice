<?php

use Illuminate\Support\Facades\Route;
use Modules\Invoices\UI\Http\Controllers\InvoiceController;
use Modules\Invoices\UI\Http\Controllers\WebhookController;


Route::post('invoices', [InvoiceController::class, 'store']);
Route::get('invoices/{id}', [InvoiceController::class, 'show']);
Route::post('invoices/{id}/send', [InvoiceController::class, 'send']);

// webhook endpoint for Notification provider to call back when resource delivered
Route::post('webhooks/resource-delivered', [WebhookController::class, 'resourceDelivered']);

