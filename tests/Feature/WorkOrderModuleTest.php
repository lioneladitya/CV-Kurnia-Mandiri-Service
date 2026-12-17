<?php

namespace Tests\Feature;

use App\Enums\JobWorkOrderStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Livewire\Admin\BillingDossierPanel;
use App\Livewire\Admin\Customers\CustomerIndex;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderForm;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderIndex;
use App\Livewire\Admin\JobWorkOrders\JobWorkOrderShow;
use App\Livewire\Admin\SalesOrders\SalesOrderShow;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WorkOrderModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;
    private BankAccount $bank;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Ari Kurnia',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        WorkshopSetting::query()->create([
            'name' => 'CV. KURNIA MANDIRI SERVICE',
            'address' => "Jl. Hj. Komarudin\ndepan Perum Glora Persada",
            'city' => 'Rajabasa, Bandar Lampung',
            'phone' => '082277662112',
            'default_terms' => '1/30 n/30',
            'default_prepared_by' => 'Jaya',
            'default_approved_by' => 'Ari Kurnia',
        ]);

        $this->bank = BankAccount::query()->create([
            'account_code' => '1000.06-MANDIRI',
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1220001022261',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'branch' => 'Bandar Lampung',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->customer = Customer::query()->create([
            'code' => 'CUST-0001',
            'name' => 'PT BATAVIA PROSPERINDO TRANS TBK',
            'customer_type' => 'company',
            'address' => 'Di Tempat',
            'pic_name' => 'epriyanti',
            'phone' => '+62 21 5319 1717',
            'default_terms' => '1/30 n/30',
        ]);

        $this->vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'end_user_client' => 'PT. GLOBAL JET EXPRESS',
            'plate_number' => 'B 9858 SCP',
            'brand' => 'Isuzu',
            'model' => 'ELF NMR L 4.6 / E4 Box',
            'year' => 2024,
            'color' => 'White',
            'chassis_number' => 'MHCNMR81LRJ125713',
            'engine_number' => '4HL1G125713',
            'last_odometer' => 249472,
            'driver_name' => 'Rudi',
            'driver_phone' => '+62 853-8115-6949',
        ]);
    }

    public function test_can_create_wo_convert_to_pkb_and_invoice_and_export_wo_and_bank_pdfs(): void
    {
        $this->actingAs($this->admin);

        // 1. Create & Approve JobWorkOrder via Livewire
        Livewire::test(JobWorkOrderForm::class)
            ->set('wo_number', 'WO 2026/89242')
            ->set('wo_category', 'NORMAL')
            ->set('request_date', '2026-12-01')
            ->set('estimated_completion_date', '2026-12-02')
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('settled_km', 249472)
            ->set('remark', 'keluhan overhoul clutch + ganti kampas kopling')
            ->set('serviceItems.0.item_code', 'SM-AD')
            ->set('serviceItems.0.item_description', 'OVERHOUL CLUTCH [Isuzu ELF NMR L]')
            ->set('serviceItems.0.qty', '1')
            ->set('serviceItems.0.unit_price', '900000')
            ->set('sparepartItems.0.item_code', '8-98255-140-1')
            ->set('sparepartItems.0.item_description', 'DISC CLUTCH ELF NMR81 EURO4')
            ->set('sparepartItems.0.qty', '1')
            ->set('sparepartItems.0.unit_price', '2550000')
            ->call('save', 'approved')
            ->assertHasNoErrors();

        $wo = JobWorkOrder::query()->where('wo_number', 'WO 2026/89242')->firstOrFail();
        $this->assertSame(JobWorkOrderStatus::Approved, $wo->status);
        $this->assertSame('900000.00', number_format((float) $wo->service_total, 2, '.', ''));
        $this->assertSame('2550000.00', number_format((float) $wo->sparepart_total, 2, '.', ''));
        $this->assertSame('3450000.00', number_format((float) $wo->grand_total, 2, '.', ''));

        // Index route renders cleanly
        Livewire::test(JobWorkOrderIndex::class)
            ->assertSee('WO 2026/89242')
            ->assertSee('B 9858 SCP');

        // 2. Convert WO -> PKB -> Sales Invoice
        Livewire::test(JobWorkOrderShow::class, ['jobWorkOrder' => $wo])
            ->call('convertToWorkOrder');

        $pkb = WorkOrder::query()->where('job_work_order_id', $wo->id)->firstOrFail();
        $this->assertSame('WO 2026/89242', $pkb->po_wo_number);
        $this->assertCount(2, $pkb->items);

        // Add Serial Number on PKB sparepart item & convert PKB -> Sales Invoice
        $pkb->items()->where('item_code', '8-98255-140-1')->update(['serial_number' => 'SN-CLUTCH-99']);
        app(\App\Services\DocumentWorkflowService::class)->convertWorkOrderToInvoice($pkb->fresh(), $this->admin);

        $invoice = SalesInvoice::query()->where('work_order_id', $pkb->id)->firstOrFail();
        $this->assertSame($wo->id, $invoice->job_work_order_id);
        $this->assertSame('3450000.00', number_format((float) $invoice->total_invoice, 2, '.', ''));
        $this->assertSame('SN-CLUTCH-99', $invoice->items()->where('item_code', '8-98255-140-1')->firstOrFail()->serial_number);

        // 3. Verify Work Order PDF & Bank Statement PDF endpoints return 200 application/pdf
        $woPdfResp = $this->get(route('admin.wo.pdf', $wo));
        $woPdfResp->assertOk()->assertHeader('content-type', 'application/pdf');

        $bankPdfResp = $this->get(route('admin.bank-statement.pdf', [
            'bank_account_id' => $this->bank->id,
            'job_work_order_id' => $wo->id,
            'sales_invoice_id' => $invoice->id,
        ]));
        $bankPdfResp->assertOk()->assertHeader('content-type', 'application/pdf');

        // Verify HTML content of both templates
        $woHtml = view('pdf.job-work-order', [
            'wo' => $wo->fresh(['customer', 'vehicle', 'serviceAdvisor', 'items']),
            'setting' => WorkshopSetting::current(),
            'logoDataUri' => null,
        ])->render();
        $this->assertStringContainsString('WORK ORDER', $woHtml);
        $this->assertStringContainsString('WO 2026/89242', $woHtml);
        $this->assertStringContainsString('Service / Sparepart', $woHtml);
        $this->assertStringContainsString('Supplied By', $woHtml);
        $this->assertStringContainsString('PT. GLOBAL JET EXPRESS', $woHtml);

        $bankHtml = view('pdf.bank-statement', [
            'setting' => WorkshopSetting::current(),
            'bank' => $this->bank,
            'wo' => $wo,
            'salesOrder' => null,
            'invoice' => $invoice,
            'logoDataUri' => null,
        ])->render();
        $this->assertStringContainsString('SURAT PERNYATAAN NOMOR REKENING BANK', $bankHtml);
        $this->assertStringContainsString('1220001022261', $bankHtml);
        $this->assertStringContainsString('1000.06-MANDIRI', $bankHtml);

        // 4. Round-trip Auto-Import PDF Work Order from generated DomPDF binary!
        Storage::fake('public');
        $pdfBinary = $woPdfResp->getContent();
        $uploadedWoPdf = UploadedFile::fake()->createWithContent('WO-2026-89242.pdf', $pdfBinary);

        Livewire::test(JobWorkOrderForm::class)
            ->set('woPdfFile', $uploadedWoPdf)
            ->call('importFromWoPdf')
            ->assertHasNoErrors()
            ->assertSet('wo_number', 'WO 2026/89242')
            ->assertSet('settled_km', 249472);
    }

    public function test_billing_dossier_panel_uploads_checklist_and_so_to_wo_conversion(): void
    {
        $this->actingAs($this->admin);
        Storage::fake('public');

        $so = app(\App\Services\DocumentWorkflowService::class)->saveSalesOrder([
            'so_number' => 'ESTKMS700',
            'so_date' => '2026-12-05',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'po_wo_number' => 'WO 2026/90100',
            'odometer' => 250000,
            'status' => SalesOrderStatus::Approved->value,
        ], [
            [
                'item_type' => 'jasa',
                'item_code' => 'JS-01',
                'item_description' => 'Service Berkala',
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 500000,
            ],
        ], null, $this->admin);

        // Convert SO -> WO
        Livewire::test(SalesOrderShow::class, ['salesOrder' => $so])
            ->call('convertToJobWorkOrder');

        $wo = JobWorkOrder::query()->where('sales_order_id', $so->id)->firstOrFail();
        $this->assertSame('WO 2026/90100', $wo->wo_number);

        // Test BillingDossierPanel uploads & checklist toggles
        $stampedPdf = UploadedFile::fake()->create('wo-stamped.pdf', 100, 'application/pdf');
        $receiptImg = UploadedFile::fake()->image('tanda-terima.png');

        Livewire::test(BillingDossierPanel::class, ['jobWorkOrderId' => $wo->id])
            ->set('woStampedUpload', $stampedPdf)
            ->call('uploadAttachment', 'wo_stamped')
            ->set('serviceReceiptUpload', $receiptImg)
            ->call('uploadAttachment', 'service_receipt')
            ->set('checklist_bank_statement', true)
            ->set('checklist_billing_name', true)
            ->assertHasNoErrors();

        $wo->refresh();
        $this->assertTrue($wo->checklist_wo_stamped);
        $this->assertTrue($wo->checklist_service_receipt);
        $this->assertTrue($wo->isBillingReady());
        $this->assertNotNull($wo->wo_stamped_file_path);
        $this->assertNotNull($wo->service_receipt_file_path);

        // Test secure attachment download route
        $this->get(route('admin.wo.file', ['jobWorkOrder' => $wo, 'slot' => 'wo_stamped']))
            ->assertOk();
    }

    public function test_customer_logo_letterhead_on_wo_pdf_and_wo_to_so_conversion(): void
    {
        $this->actingAs($this->admin);
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('batavia-logo.png', 120, 120);

        Livewire::test(CustomerIndex::class)
            ->call('openEdit', $this->customer->id)
            ->set('address', "Lengkong Gudang Timur 99A\nTangerang Selatan Banten 15321, Indonesia")
            ->set('fax', '+62 21 5319 1918')
            ->set('logoUpload', $logo)
            ->call('save')
            ->assertHasNoErrors();

        $this->customer->refresh();
        $this->assertNotNull($this->customer->logo_path);
        $this->assertSame('+62 21 5319 1918', $this->customer->fax);

        // Authenticated logo serving route returns 200
        $this->get(route('admin.customers.logo', $this->customer))
            ->assertOk();

        // Create WO via workflow & convert to Sales Order
        $workflow = app(\App\Services\DocumentWorkflowService::class);
        $wo = $workflow->saveJobWorkOrder([
            'wo_number' => 'WO 2026/89242',
            'wo_category' => 'NORMAL',
            'request_date' => '2026-12-01',
            'estimated_completion_date' => '2026-12-02',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'settled_km' => 249472,
            'remark' => 'keluhan overhoul clutch',
            'status' => JobWorkOrderStatus::Approved->value,
        ], [
            [
                'item_type' => 'jasa',
                'item_code' => 'SM-AD',
                'item_description' => 'OVERHOUL CLUTCH [Isuzu ELF NMR L]',
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 900000,
            ],
        ], null, $this->admin);

        // Verify WO PDF HTML renders client's letterhead + logo and KMS as vendor
        $customerLogoUri = 'data:image/png;base64,' . base64_encode('fake-logo');
        $vendorLogoUri = 'data:image/png;base64,' . base64_encode('fake-vendor');

        $woHtml = view('pdf.job-work-order', [
            'wo' => $wo->fresh(['customer', 'vehicle', 'serviceAdvisor', 'items']),
            'setting' => WorkshopSetting::current(),
            'customerLogoDataUri' => $customerLogoUri,
            'vendorLogoDataUri' => $vendorLogoUri,
        ])->render();

        $this->assertStringContainsString('PT BATAVIA PROSPERINDO TRANS TBK', $woHtml);
        $this->assertStringContainsString('Lengkong Gudang Timur 99A', $woHtml);
        $this->assertStringContainsString('+62 21 5319 1918', $woHtml);
        $this->assertStringContainsString($customerLogoUri, $woHtml);
        $this->assertStringContainsString($vendorLogoUri, $woHtml);
        $this->assertStringContainsString('CV. KURNIA MANDIRI SERVICE', $woHtml);

        // Endpoint PDF & round-trip parser extraction
        $pdfResp = $this->get(route('admin.wo.pdf', $wo));
        $pdfResp->assertOk()->assertHeader('content-type', 'application/pdf');

        $uploadedWoPdf = UploadedFile::fake()->createWithContent('WO-2026-89242.pdf', $pdfResp->getContent());
        Livewire::test(JobWorkOrderForm::class)
            ->set('woPdfFile', $uploadedWoPdf)
            ->call('importFromWoPdf')
            ->assertHasNoErrors()
            ->assertSet('wo_number', 'WO 2026/89242')
            ->assertSet('settled_km', 249472);

        // Convert WO -> Sales Order
        Livewire::test(JobWorkOrderShow::class, ['jobWorkOrder' => $wo])
            ->call('convertToSalesOrder');

        $wo->refresh();
        $this->assertNotNull($wo->sales_order_id);
        $so = SalesOrder::query()->findOrFail($wo->sales_order_id);
        $this->assertSame('WO 2026/89242', $so->po_wo_number);
        $this->assertSame(SalesOrderStatus::Approved, $so->status);
    }
}
