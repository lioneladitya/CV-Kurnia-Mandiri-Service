<?php

namespace App\Livewire\Admin\Invoices;

use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\ServiceAdvisor;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentCalculationService;
use App\Services\DocumentNumberService;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Form Sales Invoice')]
class InvoiceForm extends Component
{
    public ?int $salesInvoiceId = null;

    public string $invoice_number = '';
    public string $invoice_date = '';
    public string $due_date = '';
    public string $customer_id = '';
    public string $vehicle_id = '';
    public string $service_advisor_id = '';
    public string $po_wo_number = '';
    public string $terms = '1/30 n/30';
    public string $fob = '';
    public string $ship_via = '';
    public string $ship_date = '';
    public string $bill_to = '';
    public string $ship_to = '';
    public int $odometer = 0;
    public string $discount_type = 'nominal';
    public string $discount_rate = '0';
    public string $freight = '0';
    public string $notes = '';
    public string $prepared_by = '';
    public string $approved_by = '';
    public string $shipped_by = '';
    public string $received_by = '';

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public function mount(?SalesInvoice $salesInvoice = null): void
    {
        $setting = WorkshopSetting::current();

        if ($salesInvoice && $salesInvoice->exists) {
            if (! $salesInvoice->canEdit()) {
                session()->flash('error', 'Faktur yang sudah memiliki pembayaran tidak dapat diedit.');
                $this->redirectRoute('admin.invoices.show', $salesInvoice);

                return;
            }

            $salesInvoice->load('items');
            $this->salesInvoiceId = $salesInvoice->id;
            $this->invoice_number = $salesInvoice->invoice_number;
            $this->invoice_date = $salesInvoice->invoice_date->toDateString();
            $this->due_date = $salesInvoice->due_date?->toDateString() ?? '';
            $this->customer_id = (string) $salesInvoice->customer_id;
            $this->vehicle_id = (string) $salesInvoice->vehicle_id;
            $this->service_advisor_id = (string) ($salesInvoice->service_advisor_id ?? '');
            $this->po_wo_number = (string) $salesInvoice->po_wo_number;
            $this->terms = (string) $salesInvoice->terms;
            $this->fob = (string) $salesInvoice->fob;
            $this->ship_via = (string) $salesInvoice->ship_via;
            $this->ship_date = $salesInvoice->ship_date?->toDateString() ?? '';
            $this->bill_to = (string) $salesInvoice->bill_to;
            $this->ship_to = (string) $salesInvoice->ship_to;
            $this->odometer = (int) $salesInvoice->odometer;
            $this->discount_type = $salesInvoice->discount_type;
            $this->discount_rate = (string) $salesInvoice->discount_rate;
            $this->freight = (string) $salesInvoice->freight;
            $this->notes = (string) $salesInvoice->notes;
            $this->prepared_by = (string) $salesInvoice->prepared_by;
            $this->approved_by = (string) $salesInvoice->approved_by;
            $this->shipped_by = (string) $salesInvoice->shipped_by;
            $this->received_by = (string) $salesInvoice->received_by;

            $this->items = $salesInvoice->items->map(fn ($item) => [
                'sales_order_item_id' => $item->sales_order_item_id,
                'work_order_item_id' => $item->work_order_item_id,
                'catalog_item_id' => $item->catalog_item_id ? (string) $item->catalog_item_id : '',
                'item_type' => $item->item_type ?: 'sparepart',
                'item_code' => $item->item_code,
                'item_description' => $item->item_description,
                'qty' => (string) max(1, (int) round((float) $item->qty)),
                'unit' => $item->unit,
                'unit_price' => (string) $item->unit_price,
                'discount_type' => $item->discount_type,
                'discount_value' => (string) $item->discount_value,
                'tax_percent' => (string) $item->tax_percent,
                'serial_number' => (string) ($item->serial_number ?? ''),
            ])->all();
        } else {
            $this->invoice_number = app(DocumentNumberService::class)->previewNextSalesInvoiceNumber();
            $this->invoice_date = now()->toDateString();
            $this->terms = (string) ($setting->default_terms ?: '1/30 n/30');
            $this->prepared_by = (string) ($setting->default_prepared_by ?: auth()->user()?->name ?: '');
            $this->approved_by = (string) ($setting->default_approved_by ?: '');
            $this->addItem();
        }
    }

    public function updatedCustomerId(string $value): void
    {
        if ($value === '') {
            $this->vehicle_id = '';

            return;
        }

        $customer = Customer::query()->with('vehicles')->find($value);
        if (! $customer) {
            return;
        }

        $this->terms = $customer->default_terms ?: $this->terms;
        $this->bill_to = trim($customer->name . ($customer->address ? "\n" . $customer->address : ''));
        $this->ship_to = (string) $customer->address;

        if ($customer->vehicles->count() === 1) {
            $firstVehicle = $customer->vehicles->first();
            $this->vehicle_id = (string) $firstVehicle->id;
            $this->odometer = (int) $firstVehicle->last_odometer;
        } elseif (! $customer->vehicles->contains('id', (int) $this->vehicle_id)) {
            $this->vehicle_id = '';
            $this->odometer = 0;
        }
    }

    public function updatedVehicleId(string $value): void
    {
        if ($value === '') {
            $this->odometer = 0;

            return;
        }

        $vehicle = Vehicle::query()->find($value);
        if ($vehicle) {
            $this->odometer = (int) $vehicle->last_odometer;
        }
    }

    public function updatedItems(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.catalog_item_id')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $this->applyCatalogItem($index, (string) $value);
        }
    }

    public function applyCatalogItem(int $index, string $catalogItemId): void
    {
        if (! isset($this->items[$index]) || $catalogItemId === '') {
            return;
        }

        $catalog = CatalogItem::query()->find($catalogItemId);
        if (! $catalog) {
            return;
        }

        $this->items[$index]['catalog_item_id'] = (string) $catalog->id;
        $this->items[$index]['item_type'] = $catalog->category->value;
        $this->items[$index]['item_code'] = $catalog->code;
        $this->items[$index]['item_description'] = $catalog->name;
        $this->items[$index]['unit'] = $catalog->unit;
        $this->items[$index]['unit_price'] = (string) $catalog->default_price;
    }

    public function addItem(): void
    {
        $this->items[] = [
            'sales_order_item_id' => null,
            'work_order_item_id' => null,
            'catalog_item_id' => '',
            'item_type' => 'sparepart',
            'item_code' => '',
            'item_description' => '',
            'qty' => '1',
            'unit' => 'PCS',
            'unit_price' => '0',
            'discount_type' => 'nominal',
            'discount_value' => '0',
            'tax_percent' => '0',
            'serial_number' => '',
        ];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function save(DocumentWorkflowService $workflow): void
    {
        $this->validate([
            'invoice_number' => ['required', 'string', 'max:50', Rule::unique('sales_invoices', 'invoice_number')->ignore($this->salesInvoiceId)],
            'invoice_date' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'odometer' => ['required', 'integer', 'min:0'],
            'discount_type' => ['required', Rule::in(['nominal', 'percent'])],
            'discount_rate' => ['required', 'numeric', 'min:0'],
            'freight' => ['required', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['nullable', Rule::in(['sparepart', 'sparepart_external', 'jasa'])],
            'items.*.item_code' => ['required', 'string', 'max:50'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'items.*.qty.integer' => 'Qty harus berupa angka bulat (1, 2, 3, ...).',
            'items.*.qty.min' => 'Qty minimal 1.',
        ]);

        try {
            $existing = $this->salesInvoiceId ? SalesInvoice::query()->findOrFail($this->salesInvoiceId) : null;

            $saved = $workflow->saveSalesInvoice([
                'invoice_number' => $this->invoice_number,
                'invoice_date' => $this->invoice_date,
                'due_date' => $this->due_date ?: null,
                'customer_id' => $this->customer_id,
                'vehicle_id' => $this->vehicle_id,
                'service_advisor_id' => $this->service_advisor_id ?: null,
                'po_wo_number' => $this->po_wo_number ?: null,
                'terms' => $this->terms,
                'fob' => $this->fob ?: null,
                'ship_via' => $this->ship_via ?: null,
                'ship_date' => $this->ship_date ?: null,
                'bill_to' => $this->bill_to,
                'ship_to' => $this->ship_to,
                'odometer' => $this->odometer,
                'discount_type' => $this->discount_type,
                'discount_rate' => $this->discount_rate,
                'freight' => $this->freight,
                'notes' => $this->notes ?: null,
                'prepared_by' => $this->prepared_by,
                'approved_by' => $this->approved_by ?: null,
                'shipped_by' => $this->shipped_by ?: null,
                'received_by' => $this->received_by ?: null,
            ], $this->items, $existing, auth()->user());

            session()->flash('success', "Sales Invoice {$saved->invoice_number} berhasil disimpan.");
            $this->redirectRoute('admin.invoices.show', $saved);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(DocumentCalculationService $calculator): View
    {
        $totals = $calculator->calculateDocumentTotals(
            $this->items,
            $this->discount_type,
            $this->discount_rate,
            $this->freight
        );

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $vehicles = Vehicle::query()
            ->when($this->customer_id !== '', fn ($q) => $q->where('customer_id', $this->customer_id))
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get(['id', 'customer_id', 'plate_number', 'brand', 'model', 'last_odometer']);

        $catalogItems = CatalogItem::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $advisors = ServiceAdvisor::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.admin.invoices.invoice-form', [
            'totals' => $totals,
            'customers' => $customers,
            'vehicles' => $vehicles,
            'catalogItems' => $catalogItems,
            'advisors' => $advisors,
        ]);
    }
}
