<?php

namespace Tests\Feature;

use App\Enums\InvoicePaymentStatus;
use App\Enums\ItemCategory;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Livewire\Admin\Invoices\InvoiceIndex;
use App\Livewire\Admin\Invoices\InvoiceShow;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderIndex;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderShow;
use App\Livewire\Admin\Receipts\ReceiptForm;
use App\Livewire\Admin\Receipts\ReceiptIndex;
use App\Livewire\Admin\SalesOrders\SalesOrderIndex;
use App\Livewire\Admin\SalesOrders\SalesOrderShow;
use App\Livewire\Admin\WorkOrders\WorkOrderIndex;
use App\Livewire\Admin\WorkOrders\WorkOrderShow;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentDeleteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;
    private BankAccount $bank;
    private ServiceAdvisor $advisor;
    private CatalogItem $serviceItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Administrator',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        WorkshopSetting::query()->create([
            'name' => 'CV. KURNIA MANDIRI SERVICE',
            'address' => 'Rajabasa, Bandar Lampung',
            'default_terms' => '1/30 n/30',
        ]);

        $this->bank = BankAccount::query()->create([
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1220001022261',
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
            'code' => 'CUST-DEL-01',
            'name' => 'PT. Armada Jaya',
            'customer_type' => 'company',
            'address' => 'Bandar Lampung',
            'default_terms' => '1/30 n/30',
        ]);

        $this->vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'plate_number' => 'BE 9123 KMS',
            'brand' => 'Isuzu',
            'model' => 'ELF NMR',
            'last_odometer' => 120000,
        ]);

        $this->serviceItem = CatalogItem::query()->create([
            'code' => 'JASA-DEL-01',
            'name' => 'Tune Up & Servis Berkala',
            'category' => ItemCategory::Jasa,
            'unit' => 'JASA',
            'default_price' => 1500000,
            'is_active' => true,
        ]);
    }

    public function test_delete_is_blocked_with_active_children_and_succeeds_from_downstream_to_upstream(): void
    {
        $this->actingAs($this->admin);
        $workflow = app(DocumentWorkflowService::class);

        // Build full chain: SO -> WO -> PKB -> Invoice -> Customer Receipt
        $so = $workflow->saveSalesOrder([
            'so_date' => '2026-12-10',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'service_advisor_id' => $this->advisor->id,
            'odometer' => 120500,
            'status' => SalesOrderStatus::Approved->value,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 1500000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $this->admin);

        $wo = $workflow->convertSalesOrderToJobWorkOrder($so, $this->admin);
        $pkb = $workflow->convertJobWorkOrderToWorkOrder($wo, $this->admin);
        $pkb = $workflow->updateWorkOrderStatus($pkb, WorkOrderStatus::Completed);
        $invoice = $workflow->convertWorkOrderToInvoice($pkb, $this->admin);

        Livewire::withQueryParams(['invoice_id' => $invoice->id])
            ->test(ReceiptForm::class)
            ->set('bank_account_id', (string) $this->bank->id)
            ->set('invoiceRows.0.payment_amount', '1500000')
            ->call('syncChequeToTotalPayment')
            ->call('save')
            ->assertHasNoErrors();

        $receipt = CustomerReceipt::query()->firstOrFail();
        $this->assertSame(InvoicePaymentStatus::Paid, $invoice->fresh()->payment_status);

        // Upstream deletions must be blocked while children exist
        Livewire::test(SalesOrderIndex::class)
            ->call('delete', $so->id)
            ->assertSet('feedbackError', 'Estimasi / SO ini sudah memiliki turunan Work Order (WO). Hapus Work Order terkait terlebih dahulu.');

        Livewire::test(JobWorkOrderIndex::class)
            ->call('delete', $wo->id)
            ->assertSet('feedbackError', 'Work Order ini sudah memiliki turunan PKB Bengkel. Hapus PKB terkait terlebih dahulu.');

        Livewire::test(WorkOrderIndex::class)
            ->call('delete', $pkb->id)
            ->assertSet('feedbackError', 'PKB ini sudah dikonversi menjadi Sales Invoice. Hapus Sales Invoice terkait terlebih dahulu.');

        Livewire::test(InvoiceIndex::class)
            ->call('delete', $invoice->id)
            ->assertSet('feedbackError', 'Sales Invoice ini sudah memiliki Kuitansi Pembayaran (Customer Receipt). Batalkan atau hapus kuitansi terkait terlebih dahulu.');

        $this->assertDatabaseHas('sales_orders', ['id' => $so->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('job_work_orders', ['id' => $wo->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('work_orders', ['id' => $pkb->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('sales_invoices', ['id' => $invoice->id, 'deleted_at' => null]);

        // Step 1 (downstream): Delete Customer Receipt from ReceiptIndex -> Invoice restores to Unpaid
        Livewire::test(ReceiptIndex::class)
            ->call('delete', $receipt->id)
            ->assertSet('feedbackError', null);

        $this->assertSoftDeleted('customer_receipts', ['id' => $receipt->id]);
        $invoice->refresh();
        $this->assertSame(InvoicePaymentStatus::Unpaid, $invoice->payment_status);
        $this->assertSame('1500000.00', number_format((float) $invoice->owing_amount, 2, '.', ''));
        $this->assertTrue($invoice->canDelete());

        // Step 2: Delete Invoice from InvoiceShow -> PKB status reverts from Invoiced back to Completed
        Livewire::test(InvoiceShow::class, ['salesInvoice' => $invoice])
            ->call('deleteInvoice')
            ->assertRedirect(route('admin.invoices.index'));

        $this->assertSoftDeleted('sales_invoices', ['id' => $invoice->id]);
        $pkb->refresh();
        $this->assertSame(WorkOrderStatus::Completed, $pkb->status);
        $this->assertTrue($pkb->canDelete());

        // Step 3: Delete PKB from WorkOrderShow
        Livewire::test(WorkOrderShow::class, ['workOrder' => $pkb])
            ->call('deletePkb')
            ->assertRedirect(route('admin.work-orders.index'));

        $this->assertSoftDeleted('work_orders', ['id' => $pkb->id]);
        $this->assertTrue($wo->fresh()->canDelete());

        // Step 4: Delete WO from JobWorkOrderShow
        Livewire::test(JobWorkOrderShow::class, ['jobWorkOrder' => $wo->fresh()])
            ->call('deleteWorkOrder')
            ->assertRedirect(route('admin.wo.index'));

        $this->assertSoftDeleted('job_work_orders', ['id' => $wo->id]);
        $this->assertTrue($so->fresh()->canDelete());

        // Step 5 (upstream): Delete SO from SalesOrderShow
        Livewire::test(SalesOrderShow::class, ['salesOrder' => $so->fresh()])
            ->call('deleteSalesOrder')
            ->assertRedirect(route('admin.sales-orders.index'));

        $this->assertSoftDeleted('sales_orders', ['id' => $so->id]);
    }

    public function test_standalone_documents_can_be_deleted_directly_from_index_pages(): void
    {
        $this->actingAs($this->admin);
        $workflow = app(DocumentWorkflowService::class);

        $so = $workflow->saveSalesOrder([
            'so_date' => '2026-12-11',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'odometer' => 121000,
            'status' => SalesOrderStatus::Draft->value,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 500000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $this->admin);

        $wo = $workflow->saveJobWorkOrder([
            'wo_number' => 'WO 2026/99100',
            'wo_category' => 'NORMAL',
            'request_date' => '2026-12-11',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'settled_km' => 121100,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_type' => 'jasa',
                'supplied_by' => 'WORKSHOP',
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 450000,
            ],
        ], null, $this->admin);

        $pkb = $workflow->saveWorkOrder([
            'job_date' => '2026-12-11',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'odometer' => 121200,
            'status' => WorkOrderStatus::Open->value,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'serial_number' => null,
            ],
        ], null, $this->admin);

        $invoice = $workflow->saveSalesInvoice([
            'invoice_date' => '2026-12-11',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'odometer' => 121300,
        ], [
            [
                'catalog_item_id' => $this->serviceItem->id,
                'item_code' => $this->serviceItem->code,
                'item_description' => $this->serviceItem->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 600000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $this->admin);

        Livewire::test(SalesOrderIndex::class)
            ->call('delete', $so->id)
            ->assertSet('feedbackError', null);

        Livewire::test(JobWorkOrderIndex::class)
            ->call('delete', $wo->id)
            ->assertSet('feedbackError', null);

        Livewire::test(WorkOrderIndex::class)
            ->call('delete', $pkb->id)
            ->assertSet('feedbackError', null);

        Livewire::test(InvoiceIndex::class)
            ->call('delete', $invoice->id)
            ->assertSet('feedbackError', null);

        $this->assertSoftDeleted('sales_orders', ['id' => $so->id]);
        $this->assertSoftDeleted('job_work_orders', ['id' => $wo->id]);
        $this->assertSoftDeleted('work_orders', ['id' => $pkb->id]);
        $this->assertSoftDeleted('sales_invoices', ['id' => $invoice->id]);
    }
}
