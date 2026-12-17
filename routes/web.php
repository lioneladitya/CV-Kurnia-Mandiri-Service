<?php

use App\Http\Controllers\Admin\BillingDossierController;
use App\Http\Controllers\Admin\CustomerLogoController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PdfExportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LandingMediaController;
use App\Livewire\Admin\CatalogItems\CatalogItemIndex;
use App\Livewire\Admin\Customers\CustomerIndex;
use App\Livewire\Admin\Invoices\InvoiceForm;
use App\Livewire\Admin\Invoices\InvoiceIndex;
use App\Livewire\Admin\Invoices\InvoiceShow;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderForm;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderIndex;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderShow;
use App\Livewire\Admin\Landing\LandingPageManager;
use App\Livewire\Admin\Receipts\ReceiptForm;
use App\Livewire\Admin\Receipts\ReceiptIndex;
use App\Livewire\Admin\Receipts\ReceiptShow;
use App\Livewire\Admin\SalesOrders\SalesOrderForm;
use App\Livewire\Admin\SalesOrders\SalesOrderIndex;
use App\Livewire\Admin\SalesOrders\SalesOrderShow;
use App\Livewire\Admin\Settings\WorkshopSettings;
use App\Livewire\Admin\Users\UserIndex;
use App\Livewire\Admin\Vehicles\VehicleIndex;
use App\Livewire\Admin\WorkOrders\WorkOrderForm;
use App\Livewire\Admin\WorkOrders\WorkOrderIndex;
use App\Livewire\Admin\WorkOrders\WorkOrderShow;
use Illuminate\Support\Facades\Route;

// Public Landing Page / Redirect Entry
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/landing-media/{type}/{id}', [LandingMediaController::class, 'show'])
    ->where(['type' => 'setting|slider|service|gallery', 'id' => '[0-9]+'])
    ->name('landing.media');

// Guest Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Protected Workshop Admin Panel
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // 1. Estimasi & Sales Order
        Route::get('/sales-orders', SalesOrderIndex::class)->name('sales-orders.index');
        Route::get('/sales-orders/create', SalesOrderForm::class)->name('sales-orders.create');
        Route::get('/sales-orders/{salesOrder}', SalesOrderShow::class)->name('sales-orders.show');
        Route::get('/sales-orders/{salesOrder}/edit', SalesOrderForm::class)->name('sales-orders.edit');
        Route::get('/sales-orders/{salesOrder}/pdf', [PdfExportController::class, 'salesOrder'])->name('sales-orders.pdf');

        // 2. Work Order (WO)
        Route::get('/wo', JobWorkOrderIndex::class)->name('wo.index');
        Route::get('/wo/create', JobWorkOrderForm::class)->name('wo.create');
        Route::get('/wo/{jobWorkOrder}', JobWorkOrderShow::class)->name('wo.show');
        Route::get('/wo/{jobWorkOrder}/edit', JobWorkOrderForm::class)->name('wo.edit');
        Route::get('/wo/{jobWorkOrder}/pdf', [PdfExportController::class, 'jobWorkOrder'])->name('wo.pdf');
        Route::get('/wo/{jobWorkOrder}/file/{slot}', [BillingDossierController::class, 'download'])->name('wo.file');

        // Surat Pernyataan Rekening Bank
        Route::get('/bank-statement/pdf', [PdfExportController::class, 'bankStatement'])->name('bank-statement.pdf');

        // 2. Perintah Kerja Bengkel (PKB)
        Route::get('/work-orders', WorkOrderIndex::class)->name('work-orders.index');
        Route::get('/work-orders/create', WorkOrderForm::class)->name('work-orders.create');
        Route::get('/work-orders/{workOrder}', WorkOrderShow::class)->name('work-orders.show');
        Route::get('/work-orders/{workOrder}/edit', WorkOrderForm::class)->name('work-orders.edit');
        Route::get('/work-orders/{workOrder}/pdf', [PdfExportController::class, 'workOrder'])->name('work-orders.pdf');

        // 3. Sales Invoice (Faktur Penjualan)
        Route::get('/invoices', InvoiceIndex::class)->name('invoices.index');
        Route::get('/invoices/create', InvoiceForm::class)->name('invoices.create');
        Route::get('/invoices/{salesInvoice}', InvoiceShow::class)->name('invoices.show');
        Route::get('/invoices/{salesInvoice}/edit', InvoiceForm::class)->name('invoices.edit');
        Route::get('/invoices/{salesInvoice}/pdf', [PdfExportController::class, 'salesInvoice'])->name('invoices.pdf');

        // 4. Customer Receipt (Kuitansi Pembayaran)
        Route::get('/receipts', ReceiptIndex::class)->name('receipts.index');
        Route::get('/receipts/create', ReceiptForm::class)->name('receipts.create');
        Route::get('/receipts/{customerReceipt}', ReceiptShow::class)->name('receipts.show');
        Route::get('/receipts/{customerReceipt}/pdf', [PdfExportController::class, 'customerReceipt'])->name('receipts.pdf');

        // Master Data & Pengaturan
        Route::get('/customers', CustomerIndex::class)->name('customers.index');
        Route::get('/customers/{customer}/logo', [CustomerLogoController::class, 'show'])->name('customers.logo');
        Route::get('/vehicles', VehicleIndex::class)->name('vehicles.index');
        Route::get('/catalog-items', CatalogItemIndex::class)->name('catalog-items.index');
        Route::get('/settings', WorkshopSettings::class)->name('settings.index');
        Route::get('/landing-page', LandingPageManager::class)->name('landing-page.index');
        Route::get('/users', UserIndex::class)->name('users.index');
    });
