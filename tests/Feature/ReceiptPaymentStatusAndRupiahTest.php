<?php

namespace Tests\Feature;

use App\Enums\InvoicePaymentStatus;
use App\Enums\ItemCategory;
use App\Enums\ReceiptPaymentStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Receipts\ReceiptForm;
use App\Livewire\Admin\Receipts\ReceiptIndex;
use App\Livewire\Admin\Receipts\ReceiptShow;
use App\Models\BankAccount;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\SalesInvoice;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ReceiptPaymentStatusAndRupiahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private WorkshopSetting $setting;
    private BankAccount $bank;
    private Customer $customer;
    private SalesInvoice $invoice1;
    private SalesInvoice $invoice2;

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

        $this->customer = Customer::query()->create([
            'code' => 'CUST-RPS-01',
            'name' => 'PT. Nusantara Trans',
            'customer_type' => 'company',
            'address' => 'Bandar Lampung',
            'default_terms' => '1/30 n/30',
            'is_active' => true,
        ]);

        $vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'plate_number' => 'BE 7788 RPS',
            'brand' => 'Hino',
            'model' => 'Dutro 130 HD',
            'last_odometer' => 60000,
            'is_active' => true,
        ]);

        $catalog = CatalogItem::query()->create([
            'code' => 'JS-RPS-01',
            'name' => 'Tune Up Armada',
            'category' => ItemCategory::Jasa,
            'unit' => 'JASA',
            'default_price' => 1000000,
            'is_active' => true,
        ]);

        $workflow = app(DocumentWorkflowService::class);

        $so1 = $workflow->saveSalesOrder([
            'so_date' => now()->toDateString(),
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
            'service_advisor_id' => $advisor->id,
            'odometer' => 60100,
            'status' => SalesOrderStatus::Approved->value,
        ], [[
            'catalog_item_id' => $catalog->id,
            'item_type' => 'jasa',
            'item_code' => $catalog->code,
            'item_description' => $catalog->name,
            'qty' => 1,
            'unit' => 'JASA',
            'unit_price' => 1000000,
            'discount_type' => 'nominal',
            'discount_value' => 0,
            'tax_percent' => 0,
        ]], null, $this->admin);
        $this->invoice1 = $workflow->convertWorkOrderToInvoice(
            $workflow->convertSalesOrderToWorkOrder($so1, $this->admin),
            $this->admin
        );

        $so2 = $workflow->saveSalesOrder([
            'so_date' => now()->toDateString(),
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle->id,
            'service_advisor_id' => $advisor->id,
            'odometer' => 60200,
            'status' => SalesOrderStatus::Approved->value,
        ], [[
            'catalog_item_id' => $catalog->id,
            'item_type' => 'jasa',
            'item_code' => $catalog->code,
            'item_description' => $catalog->name,
            'qty' => 2,
            'unit' => 'JASA',
            'unit_price' => 1000000,
            'discount_type' => 'nominal',
            'discount_value' => 0,
            'tax_percent' => 0,
        ]], null, $this->admin);
        $this->invoice2 = $workflow->convertWorkOrderToInvoice(
            $workflow->convertSalesOrderToWorkOrder($so2, $this->admin),
            $this->admin
        );
    }

    public function test_pending_receipt_keeps_invoice_unpaid_excludes_dashboard_income_and_appends_rupiah(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ReceiptForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('bank_account_id', (string) $this->bank->id)
            ->set('payment_status', ReceiptPaymentStatus::Pending->value)
            ->set('invoiceRows.0.selected', true)
            ->assertSee('Satu juta rupiah')
            ->call('save')
            ->assertHasNoErrors();

        $receipt = CustomerReceipt::query()->firstOrFail();
        $this->assertSame(ReceiptPaymentStatus::Pending, $receipt->payment_status);
        $this->assertNull($receipt->paid_at);
        $this->assertSame('Satu juta rupiah', $receipt->terbilang_rupiah);

        // Invoice must still be Unpaid with full owing
        $freshInv1 = $this->invoice1->fresh();
        $this->assertSame(InvoicePaymentStatus::Unpaid, $freshInv1->payment_status);
        $this->assertEquals(1000000.00, (float) $freshInv1->owing_amount);

        // Dashboard realized monthly income must exclude pending receipt
        $dashboard = $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(0.0, (float) $dashboard->viewData('monthlyIncome'));
        $this->assertSame(0, (int) $dashboard->viewData('monthlyReceiptsCount'));

        // Duplicate pending receipt for same invoice must be blocked
        $this->expectException(DomainException::class);
        $workflow = app(DocumentWorkflowService::class);
        try {
            $workflow->createCustomerReceipt([
                'customer_id' => $this->customer->id,
                'bank_account_id' => $this->bank->id,
                'payment_date' => now()->toDateString(),
                'received_from' => $this->customer->name,
                'cheque_amount' => 1000000,
                'payment_status' => ReceiptPaymentStatus::Pending->value,
            ], [[
                'sales_invoice_id' => $this->invoice1->id,
                'payment_amount' => 1000000,
                'discount_amount' => 0,
            ]], $this->admin);
        } finally {
            // Check PDF and Show view render "rupiah"
            $pdfHtml = view('pdf.customer-receipt', [
                'receipt' => $receipt->fresh(['customer', 'bankAccount', 'items']),
                'setting' => $this->setting,
                'logoDataUri' => null,
            ])->render();
            $this->assertStringContainsString('Satu juta rupiah', $pdfHtml);

            Livewire::test(ReceiptShow::class, ['customerReceipt' => $receipt])
                ->assertSee('Proses Pembayaran')
                ->assertSee('Satu juta rupiah');
        }
    }

    public function test_marking_receipt_paid_and_pending_updates_invoice_and_dashboard(): void
    {
        $this->actingAs($this->admin);
        $workflow = app(DocumentWorkflowService::class);

        $receipt = $workflow->createCustomerReceipt([
            'customer_id' => $this->customer->id,
            'bank_account_id' => $this->bank->id,
            'payment_date' => now()->toDateString(),
            'received_from' => $this->customer->name,
            'cheque_amount' => 1000000,
            'payment_status' => ReceiptPaymentStatus::Pending->value,
        ], [[
            'sales_invoice_id' => $this->invoice1->id,
            'payment_amount' => 1000000,
            'discount_amount' => 0,
        ]], $this->admin);

        // Confirm paid from ReceiptIndex
        Livewire::test(ReceiptIndex::class)
            ->call('markAsPaid', $receipt->id)
            ->assertSee('Terbayar Lunas');

        $receipt->refresh();
        $this->assertSame(ReceiptPaymentStatus::Paid, $receipt->payment_status);
        $this->assertNotNull($receipt->paid_at);

        $this->assertSame(InvoicePaymentStatus::Paid, $this->invoice1->fresh()->payment_status);
        $this->assertEquals(0.0, (float) $this->invoice1->fresh()->owing_amount);

        $dashboard = $this->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(1000000.0, (float) $dashboard->viewData('monthlyIncome'));
        $this->assertSame(1, (int) $dashboard->viewData('monthlyReceiptsCount'));

        // Revert back to pending from ReceiptShow
        Livewire::test(ReceiptShow::class, ['customerReceipt' => $receipt])
            ->call('markAsPending')
            ->assertSee('Proses Pembayaran');

        $this->assertSame(ReceiptPaymentStatus::Pending, $receipt->fresh()->payment_status);
        $this->assertSame(InvoicePaymentStatus::Unpaid, $this->invoice1->fresh()->payment_status);
        $this->assertEquals(1000000.0, (float) $this->invoice1->fresh()->owing_amount);
    }

    public function test_receipt_index_filters_and_sorts_by_payment_status(): void
    {
        $this->actingAs($this->admin);
        $workflow = app(DocumentWorkflowService::class);

        $pendingReceipt = $workflow->createCustomerReceipt([
            'form_number' => 'CR-PENDING-01',
            'customer_id' => $this->customer->id,
            'bank_account_id' => $this->bank->id,
            'payment_date' => now()->subDay()->toDateString(),
            'received_from' => $this->customer->name,
            'cheque_amount' => 1000000,
            'payment_status' => ReceiptPaymentStatus::Pending->value,
        ], [[
            'sales_invoice_id' => $this->invoice1->id,
            'payment_amount' => 1000000,
            'discount_amount' => 0,
        ]], $this->admin);

        $paidReceipt = $workflow->createCustomerReceipt([
            'form_number' => 'CR-PAID-01',
            'customer_id' => $this->customer->id,
            'bank_account_id' => $this->bank->id,
            'payment_date' => now()->toDateString(),
            'received_from' => $this->customer->name,
            'cheque_amount' => 2000000,
            'payment_status' => ReceiptPaymentStatus::Paid->value,
        ], [[
            'sales_invoice_id' => $this->invoice2->id,
            'payment_amount' => 2000000,
            'discount_amount' => 0,
        ]], $this->admin);

        Livewire::test(ReceiptIndex::class)
            ->set('statusFilter', ReceiptPaymentStatus::Pending->value)
            ->assertSee($pendingReceipt->form_number)
            ->assertDontSee($paidReceipt->form_number)
            ->set('statusFilter', ReceiptPaymentStatus::Paid->value)
            ->assertSee($paidReceipt->form_number)
            ->assertDontSee($pendingReceipt->form_number)
            ->set('statusFilter', '')
            ->set('sortBy', 'pending_first')
            ->assertSeeInOrder([$pendingReceipt->form_number, $paidReceipt->form_number])
            ->set('sortBy', 'paid_first')
            ->assertSeeInOrder([$paidReceipt->form_number, $pendingReceipt->form_number]);
    }

    public function test_receipt_form_defaults_regards_name_to_ari_kurnia(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ReceiptForm::class)
            ->assertSet('regards_name', 'Ari Kurnia');
    }
}
