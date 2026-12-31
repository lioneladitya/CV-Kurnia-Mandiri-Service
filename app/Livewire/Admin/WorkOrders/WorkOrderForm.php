<?php

namespace App\Livewire\Admin\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\ServiceAdvisor;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use App\Services\DocumentNumberService;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Form Perintah Kerja Bengkel (PKB)')]
class WorkOrderForm extends Component
{
    public ?int $workOrderId = null;

    public string $pkb_number = '';
    public string $job_date = '';
    public ?int $sales_order_id = null;
    public string $customer_id = '';
    public string $vehicle_id = '';
    public string $service_advisor_id = '';
    public string $po_wo_number = '';
    public string $bill_to = '';
    public string $ship_to = '';
    public string $ship_via = '';
    public int $odometer = 0;
    public string $mechanic_notes = '';
    public string $prepared_by = '';
    public string $approved_by = '';
    public string $shipped_by = '';
    public string $received_by = '';
    public string $status = 'open';

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public function mount(?WorkOrder $workOrder = null): void
    {
        $setting = WorkshopSetting::current();

        if ($workOrder && $workOrder->exists) {
            if (! $workOrder->canEdit()) {
                session()->flash('error', 'PKB ini sudah difaktur atau dibatalkan sehingga tidak dapat diedit.');
                $this->redirectRoute('admin.work-orders.show', $workOrder);

                return;
            }

            $workOrder->load('items.catalogItem');
            $this->workOrderId = $workOrder->id;
            $this->pkb_number = $workOrder->pkb_number;
            $this->job_date = $workOrder->job_date->toDateString();
            $this->sales_order_id = $workOrder->sales_order_id;
            $this->customer_id = (string) $workOrder->customer_id;
            $this->vehicle_id = (string) $workOrder->vehicle_id;
            $this->service_advisor_id = (string) ($workOrder->service_advisor_id ?? '');
            $this->po_wo_number = (string) $workOrder->po_wo_number;
            $this->bill_to = (string) $workOrder->bill_to;
            $this->ship_to = (string) $workOrder->ship_to;
            $this->ship_via = (string) $workOrder->ship_via;
            $this->odometer = (int) $workOrder->odometer;
            $this->mechanic_notes = (string) $workOrder->mechanic_notes;
            $this->prepared_by = (string) $workOrder->prepared_by;
            $this->approved_by = (string) $workOrder->approved_by;
            $this->shipped_by = (string) $workOrder->shipped_by;
            $this->received_by = (string) $workOrder->received_by;
            $this->status = $workOrder->status->value;

            $this->items = $workOrder->items->map(fn ($item) => [
                'sales_order_item_id' => $item->sales_order_item_id,
                'catalog_item_id' => $item->catalog_item_id ? (string) $item->catalog_item_id : '',
                'item_code' => $item->item_code,
                'item_description' => $item->item_description,
                'qty' => (string) max(1, (int) round((float) $item->qty)),
                'unit' => $item->unit,
                'serial_number' => (string) ($item->serial_number ?? ''),
                'notes' => (string) ($item->notes ?? ''),
                'requires_sn' => (bool) ($item->catalogItem?->requires_serial_number ?? false),
            ])->all();
        } else {
            $this->pkb_number = app(DocumentNumberService::class)->previewNextWorkOrderNumber();
            $this->job_date = now()->toDateString();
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
        $this->items[$index]['item_code'] = $catalog->code;
        $this->items[$index]['item_description'] = $catalog->name;
        $this->items[$index]['unit'] = $catalog->unit;
        $this->items[$index]['requires_sn'] = (bool) $catalog->requires_serial_number;
    }

    public function addItem(): void
    {
        $this->items[] = [
            'sales_order_item_id' => null,
            'catalog_item_id' => '',
            'item_code' => '',
            'item_description' => '',
            'qty' => '1',
            'unit' => 'PCS',
            'serial_number' => '',
            'notes' => '',
            'requires_sn' => false,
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
            'pkb_number' => ['required', 'string', 'max:50', Rule::unique('work_orders', 'pkb_number')->ignore($this->workOrderId)],
            'job_date' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'odometer' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in([
                WorkOrderStatus::Open->value,
                WorkOrderStatus::InProgress->value,
                WorkOrderStatus::Completed->value,
            ])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_code' => ['required', 'string', 'max:50'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.serial_number' => ['nullable', 'string', 'max:150'],
        ], [
            'items.*.qty.integer' => 'Qty harus berupa angka bulat (1, 2, 3, ...).',
            'items.*.qty.min' => 'Qty minimal 1.',
        ]);

        try {
            $existing = $this->workOrderId ? WorkOrder::query()->findOrFail($this->workOrderId) : null;

            $saved = $workflow->saveWorkOrder([
                'pkb_number' => $this->pkb_number,
                'job_date' => $this->job_date,
                'sales_order_id' => $this->sales_order_id,
                'customer_id' => $this->customer_id,
                'vehicle_id' => $this->vehicle_id,
                'service_advisor_id' => $this->service_advisor_id ?: null,
                'po_wo_number' => $this->po_wo_number ?: null,
                'bill_to' => $this->bill_to,
                'ship_to' => $this->ship_to,
                'ship_via' => $this->ship_via ?: null,
                'odometer' => $this->odometer,
                'mechanic_notes' => $this->mechanic_notes ?: null,
                'prepared_by' => $this->prepared_by,
                'approved_by' => $this->approved_by ?: null,
                'shipped_by' => $this->shipped_by ?: null,
                'received_by' => $this->received_by ?: null,
                'status' => $this->status,
            ], $this->items, $existing, auth()->user());

            session()->flash('success', "PKB {$saved->pkb_number} berhasil disimpan.");
            $this->redirectRoute('admin.work-orders.show', $saved);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $vehicles = Vehicle::query()
            ->when($this->customer_id !== '', fn ($q) => $q->where('customer_id', $this->customer_id))
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get(['id', 'customer_id', 'plate_number', 'brand', 'model', 'last_odometer']);

        $catalogItems = CatalogItem::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $advisors = ServiceAdvisor::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.admin.work-orders.work-order-form', [
            'customers' => $customers,
            'vehicles' => $vehicles,
            'catalogItems' => $catalogItems,
            'advisors' => $advisors,
        ]);
    }
}
