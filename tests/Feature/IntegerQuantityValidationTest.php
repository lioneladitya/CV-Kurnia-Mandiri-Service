<?php

namespace Tests\Feature;

use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Livewire\Admin\Invoices\InvoiceForm;
use App\Livewire\Admin\SalesOrders\SalesOrderForm;
use App\Livewire\Admin\WorkOrders\WorkOrderForm;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class IntegerQuantityValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Customer $customer;
    private Vehicle $vehicle;
    private ServiceAdvisor $advisor;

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

        $this->advisor = ServiceAdvisor::query()->create([
            'code' => 'SA-01',
            'name' => 'Jaya',
            'is_active' => true,
        ]);

        $this->customer = Customer::query()->create([
            'code' => 'CUST-QTY-01',
            'name' => 'PT. Uji Kuantiti',
            'customer_type' => 'company',
            'address' => 'Bandar Lampung',
            'default_terms' => '1/30 n/30',
            'is_active' => true,
        ]);

        $this->vehicle = Vehicle::query()->create([
            'customer_id' => $this->customer->id,
            'plate_number' => 'BE 1234 QTY',
            'brand' => 'Isuzu',
            'model' => 'ELF NMR',
            'last_odometer' => 10000,
            'is_active' => true,
        ]);
    }

    public function test_sales_order_form_rejects_decimal_and_zero_qty_and_saves_integer_qty(): void
    {
        $this->actingAs($this->admin);

        foreach (['1.2', '1.3', '0'] as $invalidQty) {
            Livewire::test(SalesOrderForm::class)
                ->assertSeeHtml('step="1"')
                ->assertSeeHtml('min="1"')
                ->assertDontSeeHtml('step="0.01" min="0.01"')
                ->set('customer_id', (string) $this->customer->id)
                ->set('vehicle_id', (string) $this->vehicle->id)
                ->set('service_advisor_id', (string) $this->advisor->id)
                ->set('items.0.item_code', 'KMS-1')
                ->set('items.0.item_description', 'Ban GT Radial')
                ->set('items.0.qty', $invalidQty)
                ->set('items.0.unit_price', '1500000')
                ->call('save', app(\App\Services\DocumentWorkflowService::class))
                ->assertHasErrors(['items.0.qty']);
        }

        Livewire::test(SalesOrderForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('service_advisor_id', (string) $this->advisor->id)
            ->set('items.0.item_code', 'KMS-1')
            ->set('items.0.item_description', 'Ban GT Radial')
            ->set('items.0.qty', '2')
            ->set('items.0.unit_price', '1500000')
            ->call('save', app(\App\Services\DocumentWorkflowService::class))
            ->assertHasNoErrors();

        $salesOrder = SalesOrder::query()->with('items')->firstOrFail();
        $this->assertSame(2, $salesOrder->items->first()->qty);

        Livewire::test(SalesOrderForm::class, ['salesOrder' => $salesOrder])
            ->assertSet('items.0.qty', '2')
            ->assertSeeHtml('step="1"')
            ->assertSeeHtml('min="1"')
            ->assertDontSeeHtml('step="0.01" min="0.01"');
    }

    public function test_work_order_form_rejects_decimal_and_zero_qty_and_saves_integer_qty(): void
    {
        $this->actingAs($this->admin);

        foreach (['1.2', '1.3', '0'] as $invalidQty) {
            Livewire::test(WorkOrderForm::class)
                ->assertSeeHtml('step="1"')
                ->assertSeeHtml('min="1"')
                ->assertDontSeeHtml('step="0.01" min="0.01"')
                ->set('customer_id', (string) $this->customer->id)
                ->set('vehicle_id', (string) $this->vehicle->id)
                ->set('items.0.item_code', 'PKB-1')
                ->set('items.0.item_description', 'Aki GS Astra')
                ->set('items.0.qty', $invalidQty)
                ->call('save', app(\App\Services\DocumentWorkflowService::class))
                ->assertHasErrors(['items.0.qty']);
        }

        Livewire::test(WorkOrderForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('items.0.item_code', 'PKB-1')
            ->set('items.0.item_description', 'Aki GS Astra')
            ->set('items.0.qty', '1')
            ->call('save', app(\App\Services\DocumentWorkflowService::class))
            ->assertHasNoErrors();

        $workOrder = WorkOrder::query()->with('items')->firstOrFail();
        $this->assertSame(1, $workOrder->items->first()->qty);
        $this->assertSame(WorkOrderStatus::Open, $workOrder->status);

        Livewire::test(WorkOrderForm::class, ['workOrder' => $workOrder])
            ->assertSet('items.0.qty', '1')
            ->assertSeeHtml('step="1"')
            ->assertSeeHtml('min="1"')
            ->assertDontSeeHtml('step="0.01" min="0.01"');
    }

    public function test_invoice_form_rejects_decimal_and_zero_qty_and_saves_integer_qty(): void
    {
        $this->actingAs($this->admin);

        foreach (['1.2', '1.3', '0'] as $invalidQty) {
            Livewire::test(InvoiceForm::class)
                ->assertSeeHtml('step="1"')
                ->assertSeeHtml('min="1"')
                ->assertDontSeeHtml('step="0.01" min="0.01"')
                ->set('customer_id', (string) $this->customer->id)
                ->set('vehicle_id', (string) $this->vehicle->id)
                ->set('items.0.item_code', 'INV-1')
                ->set('items.0.item_description', 'Oli Mesin')
                ->set('items.0.qty', $invalidQty)
                ->set('items.0.unit_price', '250000')
                ->call('save', app(\App\Services\DocumentWorkflowService::class))
                ->assertHasErrors(['items.0.qty']);
        }

        Livewire::test(InvoiceForm::class)
            ->set('customer_id', (string) $this->customer->id)
            ->set('vehicle_id', (string) $this->vehicle->id)
            ->set('items.0.item_code', 'INV-1')
            ->set('items.0.item_description', 'Oli Mesin')
            ->set('items.0.qty', '3')
            ->set('items.0.unit_price', '250000')
            ->call('save', app(\App\Services\DocumentWorkflowService::class))
            ->assertHasNoErrors();

        $invoice = SalesInvoice::query()->with('items')->firstOrFail();
        $this->assertSame(3, $invoice->items->first()->qty);

        Livewire::test(InvoiceForm::class, ['salesInvoice' => $invoice])
            ->assertSet('items.0.qty', '3')
            ->assertSeeHtml('step="1"')
            ->assertSeeHtml('min="1"')
            ->assertDontSeeHtml('step="0.01" min="0.01"');
    }
}
