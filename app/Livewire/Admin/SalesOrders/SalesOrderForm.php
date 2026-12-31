<?php

namespace App\Livewire\Admin\SalesOrders;

use App\Enums\SalesOrderStatus;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\ServiceAdvisor;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentCalculationService;
use App\Services\DocumentNumberService;
use App\Services\DocumentWorkflowService;
use App\Services\WorkOrderPdfParserService;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Form Estimasi & Sales Order')]
class SalesOrderForm extends Component
{
    use WithFileUploads;

    public ?int $salesOrderId = null;

    public $woPdfFile = null;
    public ?string $importFeedback = null;
    public bool $importWarning = false;

    public string $so_number = '';
    public string $so_date = '';
    public string $customer_id = '';
    public string $vehicle_id = '';
    public string $service_advisor_id = '';
    public string $po_wo_number = '';
    public string $terms = '1/30 n/30';
    public string $fob = '';
    public string $ship_via = '';
    public string $ship_date = '';
    public string $order_by = '';
    public string $ship_to = '';
    public int $odometer = 0;
    public string $discount_type = 'nominal';
    public string $discount_rate = '0';
    public string $estimated_freight = '0';
    public string $notes = '';
    public string $prepared_by = '';
    public string $approved_by = '';
    public string $status = 'draft';

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public function mount(?SalesOrder $salesOrder = null): void
    {
        $setting = WorkshopSetting::current();

        if ($salesOrder && $salesOrder->exists) {
            if (! $salesOrder->canEdit()) {
                session()->flash('error', 'Sales Order ini sudah diproses dan tidak dapat diubah.');
                $this->redirectRoute('admin.sales-orders.show', $salesOrder);

                return;
            }

            $salesOrder->load('items');
            $this->salesOrderId = $salesOrder->id;
            $this->so_number = $salesOrder->so_number;
            $this->so_date = $salesOrder->so_date->toDateString();
            $this->customer_id = (string) $salesOrder->customer_id;
            $this->vehicle_id = (string) $salesOrder->vehicle_id;
            $this->service_advisor_id = (string) ($salesOrder->service_advisor_id ?? '');
            $this->po_wo_number = (string) $salesOrder->po_wo_number;
            $this->terms = (string) $salesOrder->terms;
            $this->fob = (string) $salesOrder->fob;
            $this->ship_via = (string) $salesOrder->ship_via;
            $this->ship_date = $salesOrder->ship_date?->toDateString() ?? '';
            $this->order_by = (string) $salesOrder->order_by;
            $this->ship_to = (string) $salesOrder->ship_to;
            $this->odometer = (int) $salesOrder->odometer;
            $this->discount_type = $salesOrder->discount_type;
            $this->discount_rate = (string) $salesOrder->discount_rate;
            $this->estimated_freight = (string) $salesOrder->estimated_freight;
            $this->notes = (string) $salesOrder->notes;
            $this->prepared_by = (string) $salesOrder->prepared_by;
            $this->approved_by = (string) $salesOrder->approved_by;
            $this->status = $salesOrder->status->value;

            $this->items = $salesOrder->items->map(fn ($item) => [
                'catalog_item_id' => $item->catalog_item_id ? (string) $item->catalog_item_id : '',
                'item_type' => $item->item_type ?: 'sparepart',
                'supplied_by' => $item->supplied_by ?: 'WORKSHOP',
                'item_code' => $item->item_code,
                'item_description' => $item->item_description,
                'qty' => (string) max(1, (int) round((float) $item->qty)),
                'unit' => $item->unit,
                'unit_price' => (string) $item->unit_price,
                'discount_type' => $item->discount_type,
                'discount_value' => (string) $item->discount_value,
                'tax_percent' => (string) $item->tax_percent,
            ])->all();
        } else {
            $this->so_number = app(DocumentNumberService::class)->previewNextSalesOrderNumber();
            $this->so_date = now()->toDateString();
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
        $this->order_by = $customer->pic_name ?: $customer->name;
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
            if ($this->customer_id === '') {
                $this->customer_id = (string) $vehicle->customer_id;
                $this->updatedCustomerId($this->customer_id);
            }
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

    public function importFromWoPdf(WorkOrderPdfParserService $parser): void
    {
        $this->validate([
            'woPdfFile' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'woPdfFile.required' => 'Pilih file PDF Work Order terlebih dahulu.',
            'woPdfFile.mimes' => 'File harus berformat PDF.',
        ]);

        $path = $this->woPdfFile->store('wo-attachments', 'public');
        $this->woPdfFile = null;

        $parsed = $parser->parsePdfFile(Storage::disk('public')->path($path));
        if (! empty($parsed['is_scanned'])) {
            $this->importWarning = true;
            $this->importFeedback = 'PDF tampak berupa gambar hasil scan sehingga teks tidak dapat diekstrak otomatis. Silakan isi manual.';

            return;
        }

        $this->importWarning = false;
        if (! empty($parsed['wo_number'])) {
            $this->po_wo_number = $parsed['wo_number'];
        }
        if (! empty($parsed['request_date'])) {
            $this->so_date = $parsed['request_date'];
        }
        if (! empty($parsed['estimated_completion_date'])) {
            $this->ship_date = $parsed['estimated_completion_date'];
        }
        if (! empty($parsed['odometer'])) {
            $this->odometer = (int) $parsed['odometer'];
        }
        if (! empty($parsed['remark'])) {
            $this->notes = $parsed['remark'];
        }

        $customer = null;
        if (! empty($parsed['customer_name'])) {
            $nameLike = mb_strtolower(trim($parsed['customer_name']));
            $customer = Customer::query()->whereRaw('LOWER(name) = ?', [$nameLike])->first()
                ?? Customer::query()->whereRaw('LOWER(name) LIKE ?', ['%' . $nameLike . '%'])->first();
            if (! $customer) {
                $nextNum = Customer::withTrashed()->count() + 1;
                $customer = Customer::query()->create([
                    'code' => 'CUST-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT),
                    'name' => strtoupper(trim($parsed['customer_name'])),
                    'customer_type' => 'company',
                    'address' => 'Di Tempat',
                    'default_terms' => '1/30 n/30',
                ]);
            }
            $this->customer_id = (string) $customer->id;
            $this->order_by = $parsed['approved_by_client'] ?: ($customer->pic_name ?: $customer->name);
            $this->ship_to = $customer->name . ' ' . ($customer->address ?: 'Di Tempat');
        }

        if (! empty($parsed['plate_number']) && $customer) {
            $plate = strtoupper(trim($parsed['plate_number']));
            $vehicle = Vehicle::query()->whereRaw('LOWER(plate_number) = ?', [mb_strtolower($plate)])->first();
            if (! $vehicle) {
                $vehicle = Vehicle::query()->create([
                    'customer_id' => $customer->id,
                    'end_user_client' => $parsed['end_user_client'] ?? null,
                    'plate_number' => $plate,
                    'brand' => $parsed['brand'] ?? 'Kendaraan',
                    'model' => $parsed['model'] ?? 'Unit',
                    'year' => $parsed['year'] ?? null,
                    'color' => $parsed['color'] ?? null,
                    'chassis_number' => $parsed['chassis_number'] ?? null,
                    'engine_number' => $parsed['engine_number'] ?? null,
                    'last_odometer' => $this->odometer,
                    'driver_name' => $parsed['driver_name'] ?? null,
                    'driver_phone' => $parsed['driver_phone'] ?? null,
                ]);
            }
            $this->vehicle_id = (string) $vehicle->id;
        }

        if (! empty($parsed['items'])) {
            $this->items = collect($parsed['items'])->map(fn ($item) => [
                'catalog_item_id' => '',
                'item_type' => $item['item_type'] ?? 'sparepart',
                'supplied_by' => $item['supplied_by'] ?? 'WORKSHOP',
                'item_code' => $item['item_code'],
                'item_description' => $item['item_description'],
                'qty' => (string) max(1, (int) round((float) $item['qty'])),
                'unit' => $item['unit'] ?? 'PCS',
                'unit_price' => (string) $item['unit_price'],
                'discount_type' => 'nominal',
                'discount_value' => '0',
                'tax_percent' => '0',
            ])->all();
        }

        $this->importFeedback = 'Berhasil mengisi form Estimasi / SO dari PDF Work Order (' . count($this->items) . ' item).';
    }

    public function addItem(): void
    {
        $this->items[] = [
            'catalog_item_id' => '',
            'item_type' => 'sparepart',
            'supplied_by' => 'WORKSHOP',
            'item_code' => '',
            'item_description' => '',
            'qty' => '1',
            'unit' => 'PCS',
            'unit_price' => '0',
            'discount_type' => 'nominal',
            'discount_value' => '0',
            'tax_percent' => '0',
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

    public function save(DocumentWorkflowService $workflow, string $targetStatus = ''): void
    {
        if ($targetStatus !== '') {
            $this->status = $targetStatus;
        }

        $this->validate([
            'so_number' => ['required', 'string', 'max:50', Rule::unique('sales_orders', 'so_number')->ignore($this->salesOrderId)],
            'so_date' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_advisor_id' => ['nullable', 'exists:service_advisors,id'],
            'po_wo_number' => ['nullable', 'string', 'max:100'],
            'terms' => ['nullable', 'string', 'max:50'],
            'odometer' => ['required', 'integer', 'min:0'],
            'discount_type' => ['required', Rule::in(['nominal', 'percent'])],
            'discount_rate' => ['required', 'numeric', 'min:0'],
            'estimated_freight' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(array_column(SalesOrderStatus::cases(), 'value'))],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['nullable', Rule::in(['sparepart', 'sparepart_external', 'jasa'])],
            'items.*.item_code' => ['required', 'string', 'max:50'],
            'items.*.item_description' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'vehicle_id.required' => 'Kendaraan wajib dipilih.',
            'items.*.item_code.required' => 'Kode item wajib diisi.',
            'items.*.item_description.required' => 'Deskripsi item wajib diisi.',
            'items.*.qty.integer' => 'Qty harus berupa angka bulat (1, 2, 3, ...).',
            'items.*.qty.min' => 'Qty minimal 1.',
        ]);

        try {
            $existing = $this->salesOrderId ? SalesOrder::query()->findOrFail($this->salesOrderId) : null;

            $saved = $workflow->saveSalesOrder([
                'so_number' => $this->so_number,
                'so_date' => $this->so_date,
                'customer_id' => $this->customer_id,
                'vehicle_id' => $this->vehicle_id,
                'service_advisor_id' => $this->service_advisor_id ?: null,
                'po_wo_number' => $this->po_wo_number ?: null,
                'terms' => $this->terms,
                'fob' => $this->fob ?: null,
                'ship_via' => $this->ship_via ?: null,
                'ship_date' => $this->ship_date ?: null,
                'order_by' => $this->order_by,
                'ship_to' => $this->ship_to,
                'odometer' => $this->odometer,
                'discount_type' => $this->discount_type,
                'discount_rate' => $this->discount_rate,
                'estimated_freight' => $this->estimated_freight,
                'notes' => $this->notes ?: null,
                'prepared_by' => $this->prepared_by,
                'approved_by' => $this->approved_by ?: null,
                'status' => $this->status,
            ], $this->items, $existing, auth()->user());

            session()->flash('success', "Estimasi / Sales Order {$saved->so_number} berhasil disimpan.");
            $this->redirectRoute('admin.sales-orders.show', $saved);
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
            $this->estimated_freight
        );

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $vehicles = Vehicle::query()
            ->when($this->customer_id !== '', fn ($q) => $q->where('customer_id', $this->customer_id))
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get(['id', 'customer_id', 'plate_number', 'brand', 'model', 'last_odometer']);

        $catalogItems = CatalogItem::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $advisors = ServiceAdvisor::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.admin.sales-orders.sales-order-form', [
            'totals' => $totals,
            'customers' => $customers,
            'vehicles' => $vehicles,
            'catalogItems' => $catalogItems,
            'advisors' => $advisors,
            'statuses' => SalesOrderStatus::cases(),
        ]);
    }
}
