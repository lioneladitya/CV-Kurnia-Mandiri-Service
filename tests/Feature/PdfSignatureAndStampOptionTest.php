<?php

namespace Tests\Feature;

use App\Enums\ItemCategory;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Invoices\InvoiceIndex;
use App\Livewire\Admin\Invoices\InvoiceShow;
use App\Livewire\Admin\Receipts\ReceiptIndex;
use App\Livewire\Admin\Receipts\ReceiptShow;
use App\Livewire\Admin\WorkOrders\WorkOrderIndex;
use App\Livewire\Admin\WorkOrders\WorkOrderShow;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\SalesInvoice;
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

class PdfSignatureAndStampOptionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private WorkshopSetting $setting;
    private BankAccount $bank;
    private WorkOrder $pkb;
    private SalesInvoice $invoice;
    private CustomerReceipt $receipt;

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

        $this->setting = WorkshopSetting::query()->create([
            'name' => 'CV. KURNIA MANDIRI SERVICE',
            'address' => 'Rajabasa, Bandar Lampung',
            'default_terms' => '1/30 n/30',
            'default_prepared_by' => 'Jaya',
            'default_approved_by' => 'Ari Kurnia',
        ]);

        $this->bank = BankAccount::query()->create([
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1220001022261',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'is_default' => true,
            'is_active' => true,
        ]);

        $advisor = ServiceAdvisor::query()->create([
            'code' => 'SA-01',
            'name' => 'Budi Santoso',
            'is_active' => true,
        ]);

        $customer = Customer::query()->create([
            'code' => 'CUST-SIG-01',
            'name' => 'PT. Armada Test',
            'customer_type' => 'company',
            'address' => 'Bandar Lampung',
            'default_terms' => '1/30 n/30',
            'is_active' => true,
        ]);

        $vehicle = Vehicle::query()->create([
            'customer_id' => $customer->id,
            'plate_number' => 'BE 1234 SIG',
            'brand' => 'Hino',
            'model' => 'Dutro 130 HD',
            'last_odometer' => 45000,
            'is_active' => true,
        ]);

        $catalog = CatalogItem::query()->create([
            'code' => 'JS-001',
            'name' => 'Service Berkala',
            'category' => ItemCategory::Jasa,
            'unit' => 'JASA',
            'default_price' => 500000,
            'is_active' => true,
        ]);

        $workflow = app(DocumentWorkflowService::class);

        $so = $workflow->saveSalesOrder([
            'so_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'service_advisor_id' => $advisor->id,
            'odometer' => 45100,
            'prepared_by' => 'Jaya',
            'approved_by' => 'Ari Kurnia',
            'status' => SalesOrderStatus::Approved->value,
        ], [
            [
                'catalog_item_id' => $catalog->id,
                'item_type' => 'jasa',
                'item_code' => $catalog->code,
                'item_description' => $catalog->name,
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 500000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $this->admin);

        $this->pkb = $workflow->convertSalesOrderToWorkOrder($so, $this->admin);
        $this->invoice = $workflow->convertWorkOrderToInvoice($this->pkb, $this->admin);
        $this->receipt = $workflow->createCustomerReceipt([
            'customer_id' => $customer->id,
            'bank_account_id' => $this->bank->id,
            'payment_date' => now()->toDateString(),
            'received_from' => $customer->name,
            'cheque_amount' => 500000,
            'regards_name' => 'CV. KURNIA MANDIRI SERVICE',
        ], [
            [
                'sales_invoice_id' => $this->invoice->id,
                'payment_amount' => 500000,
                'discount_amount' => 0,
            ],
        ], $this->admin);
    }

    public function test_pdf_views_toggle_signatures_and_stamp_cleanly(): void
    {
        $assets = [
            'prepared' => 'data:image/png;base64,PREPARED_DATA',
            'approved' => 'data:image/png;base64,APPROVED_DATA',
            'stamp' => 'data:image/png;base64,STAMP_DATA',
        ];

        $pkbModel = $this->pkb->fresh(['customer', 'vehicle', 'items']);
        $invModel = $this->invoice->fresh(['customer', 'vehicle', 'items']);
        $crModel = $this->receipt->fresh(['customer', 'bankAccount', 'items']);

        $pkbWithout = view('pdf.work-order', [
            'workOrder' => $pkbModel,
            'setting' => $this->setting,
            'logoDataUri' => null,
            'withSignature' => false,
            'signatureAssets' => [],
        ])->render();
        $this->assertStringNotContainsString('class="sig-stamp-overlay"', $pkbWithout);
        $this->assertStringNotContainsString('class="sig-img-prepared"', $pkbWithout);
        $this->assertStringNotContainsString('class="sig-img-approved"', $pkbWithout);

        $pkbWith = view('pdf.work-order', [
            'workOrder' => $pkbModel,
            'setting' => $this->setting,
            'logoDataUri' => 'data:image/png;base64,LOGO_DATA',
            'withSignature' => true,
            'signatureAssets' => $assets,
        ])->render();
        $this->assertStringContainsString('LOGO_DATA', $pkbWith);
        $this->assertStringContainsString('class="sig-stamp-overlay"', $pkbWith);
        $this->assertStringContainsString('PREPARED_DATA', $pkbWith);
        $this->assertStringContainsString('APPROVED_DATA', $pkbWith);
        $this->assertStringContainsString('STAMP_DATA', $pkbWith);

        $invWithout = view('pdf.sales-invoice', [
            'invoice' => $invModel,
            'setting' => $this->setting,
            'defaultBank' => $this->bank,
            'logoDataUri' => null,
            'withSignature' => false,
            'signatureAssets' => [],
        ])->render();
        $this->assertStringNotContainsString('class="sig-stamp-overlay"', $invWithout);
        $this->assertStringNotContainsString('class="sig-img-prepared"', $invWithout);
        $this->assertStringNotContainsString('class="sig-img-approved"', $invWithout);

        $invWith = view('pdf.sales-invoice', [
            'invoice' => $invModel,
            'setting' => $this->setting,
            'defaultBank' => $this->bank,
            'logoDataUri' => null,
            'withSignature' => true,
            'signatureAssets' => $assets,
        ])->render();
        $this->assertStringContainsString('class="sig-stamp-overlay"', $invWith);
        $this->assertStringContainsString('PREPARED_DATA', $invWith);
        $this->assertStringContainsString('APPROVED_DATA', $invWith);
        $this->assertStringContainsString('STAMP_DATA', $invWith);

        $crWithout = view('pdf.customer-receipt', [
            'receipt' => $crModel,
            'setting' => $this->setting,
            'logoDataUri' => null,
            'withSignature' => false,
            'signatureAssets' => [],
        ])->render();
        $this->assertStringNotContainsString('class="receipt-stamp-overlay"', $crWithout);
        $this->assertStringNotContainsString('class="receipt-sig-img"', $crWithout);

        $crWith = view('pdf.customer-receipt', [
            'receipt' => $crModel,
            'setting' => $this->setting,
            'logoDataUri' => null,
            'withSignature' => true,
            'signatureAssets' => $assets,
        ])->render();
        $this->assertStringContainsString('class="receipt-stamp-overlay"', $crWith);
        $this->assertStringContainsString('class="receipt-sig-img"', $crWith);
        $this->assertStringContainsString('APPROVED_DATA', $crWith);
        $this->assertStringContainsString('STAMP_DATA', $crWith);
    }

    public function test_pdf_routes_return_valid_pdfs_with_and_without_signature_flag(): void
    {
        $this->actingAs($this->admin);

        $urls = [
            route('admin.work-orders.pdf', $this->pkb),
            route('admin.work-orders.pdf', ['workOrder' => $this->pkb, 'with_signature' => 1]),
            route('admin.work-orders.pdf', ['workOrder' => $this->pkb, 'download' => 1, 'with_signature' => 1]),
            route('admin.invoices.pdf', $this->invoice),
            route('admin.invoices.pdf', ['salesInvoice' => $this->invoice, 'with_signature' => 1]),
            route('admin.invoices.pdf', ['salesInvoice' => $this->invoice, 'download' => 1, 'with_signature' => 1]),
            route('admin.receipts.pdf', $this->receipt),
            route('admin.receipts.pdf', ['customerReceipt' => $this->receipt, 'with_signature' => 1]),
            route('admin.receipts.pdf', ['customerReceipt' => $this->receipt, 'download' => 1, 'with_signature' => 1]),
        ];

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_show_and_index_livewire_components_toggle_with_signature_query_param(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(WorkOrderShow::class, ['workOrder' => $this->pkb])
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');

        Livewire::test(InvoiceShow::class, ['salesInvoice' => $this->invoice])
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');

        Livewire::test(ReceiptShow::class, ['customerReceipt' => $this->receipt])
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');

        Livewire::test(WorkOrderIndex::class)
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');

        Livewire::test(InvoiceIndex::class)
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');

        Livewire::test(ReceiptIndex::class)
            ->assertSet('withSignature', false)
            ->assertDontSee('with_signature=1')
            ->set('withSignature', true)
            ->assertSee('with_signature=1');
    }
}
