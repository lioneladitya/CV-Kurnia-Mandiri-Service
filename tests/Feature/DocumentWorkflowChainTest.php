<?php

namespace Tests\Feature;

use App\Enums\InvoicePaymentStatus;
use App\Enums\ItemCategory;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Livewire\Admin\Receipts\ReceiptForm;
use App\Livewire\Admin\Receipts\ReceiptShow;
use App\Livewire\Admin\SalesOrders\SalesOrderForm;
use App\Livewire\Admin\SalesOrders\SalesOrderShow;
use App\Livewire\Admin\WorkOrders\WorkOrderForm;
use App\Livewire\Admin\WorkOrders\WorkOrderShow;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentWorkflowChainTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;
    private BankAccount $bank;
    private ServiceAdvisor $advisor;
    private CatalogItem $tireItem;
    private CatalogItem $serviceItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Admin KMS',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        WorkshopSetting::query()->create([
            'name' => 'CV. KURNIA MANDIRI SERVICE',
            'address' => 'Jl. Industri No. 88',
            'default_terms' => '1/30 n/30',
        ]);

        $this->bank = BankAccount::query()->create([
            'bank_name' => 'Bank BCA',
            'account_number' => '5220881290',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->advisor = ServiceAdvisor::query()->create([
            'code' => 'SA-01',
            'name' => 'Budi Santoso',
            'is_active' => true,
        ]);

        $this->customer = Customer::query()->create([
            'code' => 'CUST-001',
            'name' => 'PT. Pelanggan Utama',
            'customer_type' => 'company',
            'address' => 'Jakarta Utara',
            'pic_name' => 'Bpk. Andi',
            'default_terms' => '1/30 n/30',
        ]);

        $this->vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'plate_number' => 'B 9001 KMS',
            'brand' => 'Hino',
            'model' => 'Ranger FM 260',
            'year' => 2023,
            'last_odometer' => 50000,
        ]);

        $this->tireItem = CatalogItem::query()->create([
            'code' => 'SP-BAN-01',
            'name' => 'Ban Bridgestone 10.00-20',
            'category' => ItemCategory::Sparepart,
            'unit' => 'PCS',
            'default_price' => 3250000,
            'requires_serial_number' => true,
        ]);

        $this->serviceItem = CatalogItem::query()->create([
            'code' => 'JS-SPOR-01',
            'name' => 'Jasa Pasang & Spooring',
            'category' => ItemCategory::Jasa,
            'unit' => 'JASA',
            'default_price' => 1100000,
            'requires_serial_number' => false,
        ]);
    }

    public function test_full_chained_workflow_so_pkb_invoice_multi_receipt_rollback_and_pdfs(): void
    {
        $this->actingAs($this->admin);

        // Ensure work_order_items strictly has NO price columns
        $this->assertFalse(Schema::hasColumn('work_order_items', 'unit_price'));
        $this->assertFalse(Schema::hasColumn('work_order_items', 'amount'));

        // 1. Create & Approve Estimasi / Sales Order via Livewire
        Livewire::test(SalesOrderForm::class)
            ->set('so_date', now()->toDateString())
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('service_advisor_id', (string) $this->advisor->id)
            ->set('po_wo_number', 'WO 2026/89938')
            ->set('odometer', 51250)
            ->set('items.0.catalog_item_id', (string) $this->tireItem->id)
            ->set('items.0.qty', '2')
            ->call('addItem')
            ->set('items.1.catalog_item_id', (string) $this->serviceItem->id)
            ->set('items.1.qty', '1')
            ->call('save', 'approved')
            ->assertHasNoErrors();

        $so = SalesOrder::query()->firstOrFail();
        $this->assertSame(SalesOrderStatus::Approved, $so->status);
        $this->assertSame('7600000.00', number_format((float) $so->total_order, 2, '.', ''));
        $this->assertSame('Tujuh juta enam ratus ribu', $so->terbilang);
        $this->assertSame(51250, $this->vehicle->fresh()->last_odometer);

        // 2. Convert Approved SO -> PKB
        Livewire::test(SalesOrderShow::class, ['salesOrder' => $so])
            ->call('convertToWorkOrder');

        $pkb = WorkOrder::query()->where('sales_order_id', $so->id)->firstOrFail();
        $this->assertSame(WorkOrderStatus::Open, $pkb->status);
        $this->assertSame('WO 2026/89938', $pkb->po_wo_number);
        $this->assertCount(2, $pkb->items);

        // 3. Edit PKB to add Serial Numbers & mark Completed
        Livewire::test(WorkOrderForm::class, ['workOrder' => $pkb])
            ->set('items.0.serial_number', 'SN-BAN-001, SN-BAN-002')
            ->set('status', WorkOrderStatus::Completed->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('SN-BAN-001, SN-BAN-002', $pkb->fresh()->items->first()->serial_number);

        // 4. Convert PKB -> Sales Invoice (carries prices from SO + Serial Number from PKB)
        Livewire::test(WorkOrderShow::class, ['workOrder' => $pkb->fresh()])
            ->call('convertToInvoice');

        $invoice1 = SalesInvoice::query()->where('work_order_id', $pkb->id)->firstOrFail();
        $this->assertSame(WorkOrderStatus::Invoiced, $pkb->fresh()->status);
        $this->assertSame(InvoicePaymentStatus::Unpaid, $invoice1->payment_status);
        $this->assertSame('7600000.00', number_format((float) $invoice1->total_invoice, 2, '.', ''));
        $this->assertSame('7600000.00', number_format((float) $invoice1->owing_amount, 2, '.', ''));
        $this->assertSame('SN-BAN-001, SN-BAN-002', $invoice1->items->first()->serial_number);

        // 5. Create Partial Customer Receipt (4,000,000)
        Livewire::withQueryParams(['invoice_id' => $invoice1->id])
            ->test(ReceiptForm::class)
            ->set('bank_account_id', (string) $this->bank->id)
            ->set('invoiceRows.0.payment_amount', '4000000')
            ->call('syncChequeToTotalPayment')
            ->call('save')
            ->assertHasNoErrors();

        $invoice1->refresh();
        $this->assertSame(InvoicePaymentStatus::Partial, $invoice1->payment_status);
        $this->assertSame('4000000.00', number_format((float) $invoice1->paid_amount, 2, '.', ''));
        $this->assertSame('3600000.00', number_format((float) $invoice1->owing_amount, 2, '.', ''));

        // 6. Create a second invoice via workflow directly from a second SO, then settle BOTH invoices in one Receipt with discount + overpay
        $so2 = app(\App\Services\DocumentWorkflowService::class)->saveSalesOrder([
            'so_date' => now()->toDateString(),
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'odometer' => 52000,
            'status' => SalesOrderStatus::Approved->value,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 1000000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $this->admin);

        $invoice2 = app(\App\Services\DocumentWorkflowService::class)->convertSalesOrderToInvoice($so2, $this->admin);

        Livewire::test(ReceiptForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('bank_account_id', (string) $this->bank->id)
            ->set('invoiceRows.0.selected', true)
            ->set('invoiceRows.0.payment_amount', '3500000')
            ->set('invoiceRows.0.discount_amount', '100000') // 3.5M + 100k = 3.6M -> settles invoice1
            ->set('invoiceRows.1.selected', true)
            ->set('invoiceRows.1.payment_amount', '1000000') // settles invoice2
            ->set('cheque_amount', '4700000') // overpay 200,000
            ->call('save')
            ->assertHasNoErrors();

        $receipt2 = CustomerReceipt::query()->orderByDesc('id')->firstOrFail();
        $this->assertSame('4500000.00', number_format((float) $receipt2->total_payment, 2, '.', ''));
        $this->assertSame('100000.00', number_format((float) $receipt2->total_discount, 2, '.', ''));
        $this->assertSame('200000.00', number_format((float) $receipt2->overpay, 2, '.', ''));
        $this->assertStringContainsString('B 9001 KMS', (string) $receipt2->memo);

        $this->assertSame(InvoicePaymentStatus::Paid, $invoice1->fresh()->payment_status);
        $this->assertSame('0.00', number_format((float) $invoice1->fresh()->owing_amount, 2, '.', ''));
        $this->assertSame(InvoicePaymentStatus::Paid, $invoice2->fresh()->payment_status);

        // 7. Test PDF HTML structure parity and PDF Exports (stream and download) for all 4 documents
        $setting = WorkshopSetting::current();
        $setting->update([
            'address' => "Jl. Hj. Komarudin\ndepan Perum Glora Persada",
            'city' => 'Rajabasa, Bandar Lampung',
        ]);

        $soHtml = view('pdf.sales-order', ['salesOrder' => $so->fresh(['customer', 'vehicle', 'serviceAdvisor', 'items']), 'setting' => $setting, 'logoDataUri' => null])->render();
        $this->assertStringContainsString('Sales Order', $soHtml);
        $this->assertStringContainsString('Rajabasa, Bandar Lampung', $soHtml);
        $this->assertStringContainsString('Say :', $soHtml);
        $this->assertStringContainsString('Description:', $soHtml);

        $pkbHtml = view('pdf.work-order', ['workOrder' => $pkb->fresh(['salesOrder', 'customer', 'vehicle', 'items']), 'setting' => $setting, 'logoDataUri' => null])->render();
        $this->assertStringContainsString('PKB', $pkbHtml);
        $this->assertStringContainsString('Serial Number', $pkbHtml);
        $this->assertStringNotContainsString('Unit Price', $pkbHtml);

        $invHtml = view('pdf.sales-invoice', ['invoice' => $invoice1->fresh(['customer', 'vehicle', 'items']), 'setting' => $setting, 'defaultBank' => $this->bank, 'logoDataUri' => null])->render();
        $this->assertStringContainsString('Sales Invoice', $invHtml);
        $this->assertStringContainsString('Total Invoice :', $invHtml);

        $crHtml = view('pdf.customer-receipt', ['receipt' => $receipt2->fresh(['customer', 'bankAccount', 'items']), 'setting' => $setting, 'logoDataUri' => null])->render();
        $this->assertStringContainsString('Cust. Receipt', $crHtml);
        $this->assertStringContainsString('REGARDS', $crHtml);
        $this->assertStringContainsString('Memo', $crHtml);

        $this->get(route('admin.sales-orders.pdf', $so))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.work-orders.pdf', ['workOrder' => $pkb, 'download' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.invoices.pdf', $invoice1))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin.receipts.pdf', ['customerReceipt' => $receipt2, 'download' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 8. Cancel receipt2 and verify invoice1 reverts to Partial (3,600,000 owing) & invoice2 reverts to Unpaid (1,000,000 owing)
        Livewire::test(ReceiptShow::class, ['customerReceipt' => $receipt2])
            ->call('cancelReceipt');

        $this->assertSame(InvoicePaymentStatus::Partial, $invoice1->fresh()->payment_status);
        $this->assertSame('3600000.00', number_format((float) $invoice1->fresh()->owing_amount, 2, '.', ''));
        $this->assertSame(InvoicePaymentStatus::Unpaid, $invoice2->fresh()->payment_status);
        $this->assertSame('1000000.00', number_format((float) $invoice2->fresh()->owing_amount, 2, '.', ''));
    }
}
