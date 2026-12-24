<?php

namespace Tests\Feature;

use App\Enums\ItemCategory;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\CatalogItems\CatalogItemIndex;
use App\Livewire\Admin\Invoices\InvoiceShow;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderForm;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderShow;
use App\Livewire\Admin\SalesOrders\SalesOrderForm;
use App\Livewire\Admin\SalesOrders\SalesOrderShow;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SparepartExternalAndSearchableSelectTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;
    private ServiceAdvisor $advisor;
    private BankAccount $bank;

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
            'code' => 'CUST-EXT-01',
            'name' => 'PT. Logistik Lampung',
            'customer_type' => 'company',
            'address' => 'Bandar Lampung',
            'default_terms' => '1/30 n/30',
            'is_active' => true,
        ]);

        $this->vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'plate_number' => 'BE 9988 KMS',
            'brand' => 'Hino',
            'model' => 'Dutro 130 HD',
            'last_odometer' => 50000,
            'is_active' => true,
        ]);
    }

    public function test_catalog_item_index_creates_sparepart_external_item(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CatalogItemIndex::class)
            ->call('openCreate')
            ->set('code', 'SPX-001')
            ->set('name', 'Alternator Denso OEM')
            ->set('category', ItemCategory::SparepartExternal->value)
            ->set('unit', 'PCS')
            ->set('default_price', '1500000')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('catalog_items', [
            'code' => 'SPX-001',
            'name' => 'Alternator Denso OEM',
            'category' => 'sparepart_external',
        ]);

        Livewire::test(CatalogItemIndex::class)
            ->assertSee('Sparepart External');
    }

    public function test_sparepart_external_flows_from_sales_order_through_wo_pkb_and_invoice(): void
    {
        $this->actingAs($this->admin);

        $externalCatalog = CatalogItem::query()->create([
            'code' => 'SPX-ALT-01',
            'name' => 'Kompresor AC External',
            'category' => ItemCategory::SparepartExternal,
            'unit' => 'PCS',
            'default_price' => 2500000,
            'is_active' => true,
        ]);

        Livewire::test(SalesOrderForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('service_advisor_id', (string) $this->advisor->id)
            ->set('odometer', 50100)
            ->set('items.0.catalog_item_id', (string) $externalCatalog->id)
            ->set('items.0.qty', '2')
            ->call('save', SalesOrderStatus::Approved->value)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sales_order_items', [
            'item_code' => 'SPX-ALT-01',
            'item_type' => 'sparepart_external',
        ]);

        $workflow = app(DocumentWorkflowService::class);
        $so = \App\Models\SalesOrder::query()->with('items')->firstOrFail();

        Livewire::test(SalesOrderShow::class, ['salesOrder' => $so])
            ->assertSee('Sparepart External');

        $wo = $workflow->convertSalesOrderToJobWorkOrder($so, $this->admin);
        $wo->load('items');

        $this->assertSame(1, $wo->sparepartItems()->count());
        $this->assertSame('sparepart_external', $wo->items->first()->item_type);
        $this->assertEquals(5000000.00, (float) $wo->sparepart_total);

        Livewire::test(JobWorkOrderShow::class, ['jobWorkOrder' => $wo])
            ->assertSee('Sparepart External');

        $pkb = $workflow->convertSalesOrderToWorkOrder($so, $this->admin);
        $invoice = $workflow->convertWorkOrderToInvoice($pkb, $this->admin);
        $invoice->load('items');

        $this->assertDatabaseHas('sales_invoice_items', [
            'sales_invoice_id' => $invoice->id,
            'item_code' => 'SPX-ALT-01',
            'item_type' => 'sparepart_external',
        ]);

        Livewire::test(InvoiceShow::class, ['salesInvoice' => $invoice])
            ->assertSee('Sparepart External');
    }

    public function test_job_work_order_form_defaults_supplied_by_external_for_sparepart_external(): void
    {
        $this->actingAs($this->admin);

        $externalCatalog = CatalogItem::query()->create([
            'code' => 'SPX-BAN-02',
            'name' => 'Ban Truk Bridgestone External',
            'category' => ItemCategory::SparepartExternal,
            'unit' => 'PCS',
            'default_price' => 3200000,
            'is_active' => true,
        ]);

        Livewire::test(JobWorkOrderForm::class)
            ->set('sparepartItems.0.catalog_item_id', (string) $externalCatalog->id)
            ->assertSet('sparepartItems.0.item_type', 'sparepart_external')
            ->assertSet('sparepartItems.0.supplied_by', 'EXTERNAL');
    }

    public function test_admin_form_pages_render_searchable_select_dropdowns(): void
    {
        $this->actingAs($this->admin);

        $routes = [
            route('admin.sales-orders.create'),
            route('admin.wo.create'),
            route('admin.work-orders.create'),
            route('admin.invoices.create'),
            route('admin.receipts.create'),
            route('admin.vehicles.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('role="listbox"', false)
                ->assertSee('Cari');
        }
    }
}
