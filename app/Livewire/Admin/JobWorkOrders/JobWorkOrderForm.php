<?php

namespace App\Livewire\Admin\JobWorkOrders;

use App\Enums\ItemCategory;
use App\Enums\JobWorkOrderStatus;
use App\Helpers\Terbilang;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\JobWorkOrder;
use App\Models\ServiceAdvisor;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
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
#[Title('Form Work Order (WO)')]
class JobWorkOrderForm extends Component
{
    use WithFileUploads;

    public ?int $jobWorkOrderId = null;

    public $woPdfFile = null;
    public $customerLogoUpload = null;
    public ?string $importedWoFilePath = null;
    public ?string $importFeedback = null;
    public bool $importWarning = false;

    public string $wo_number = '';
    public string $wo_category = 'NORMAL';
    public string $request_date = '';
    public string $estimated_completion_date = '';
    public ?int $sales_order_id = null;
    public string $customer_id = '';
    public string $vehicle_id = '';
    public string $service_advisor_id = '';
    public int $settled_km = 0;
    public string $remark = '';
    public string $revised_remark = '';
    public string $approved_by_client = '';
    public string $executed_by_client = '';
    public string $executed_by_phone = '';
    public string $vendor_name = '';
    public string $vendor_cp_name = '';
    public string $vendor_cp_phone = '';
    public string $vendor_address = '';
    public string $notes = '';
    public string $status = 'draft';

    /** @var array<int, array<string, mixed>> */
    public array $serviceItems = [];

    /** @var array<int, array<string, mixed>> */
    public array $sparepartItems = [];

    public function mount(?JobWorkOrder $jobWorkOrder = null): void
    {
        $setting = WorkshopSetting::current();

        if ($jobWorkOrder && $jobWorkOrder->exists) {
            if (! $jobWorkOrder->canEdit()) {
                session()->flash('error', 'Work Order ini sudah diproses ke PKB/Invoice atau dibatalkan sehingga tidak dapat diedit.');
                $this->redirectRoute('admin.wo.show', $jobWorkOrder);

                return;
            }

            $jobWorkOrder->load('items');
            $this->jobWorkOrderId = $jobWorkOrder->id;
            $this->wo_number = $jobWorkOrder->wo_number;
            $this->wo_category = $jobWorkOrder->wo_category;
            $this->request_date = $jobWorkOrder->request_date->toDateString();
            $this->estimated_completion_date = $jobWorkOrder->estimated_completion_date?->toDateString() ?? '';
            $this->sales_order_id = $jobWorkOrder->sales_order_id;
            $this->customer_id = (string) $jobWorkOrder->customer_id;
            $this->vehicle_id = (string) $jobWorkOrder->vehicle_id;
            $this->service_advisor_id = (string) ($jobWorkOrder->service_advisor_id ?? '');
            $this->settled_km = (int) $jobWorkOrder->settled_km;
            $this->remark = (string) $jobWorkOrder->remark;
            $this->revised_remark = (string) $jobWorkOrder->revised_remark;
            $this->approved_by_client = (string) $jobWorkOrder->approved_by_client;
            $this->executed_by_client = (string) $jobWorkOrder->executed_by_client;
            $this->executed_by_phone = (string) $jobWorkOrder->executed_by_phone;
            $this->vendor_name = (string) ($jobWorkOrder->vendor_name ?: $setting->name);
            $this->vendor_cp_name = (string) ($jobWorkOrder->vendor_cp_name ?: $setting->default_approved_by);
            $this->vendor_cp_phone = (string) ($jobWorkOrder->vendor_cp_phone ?: $setting->phone);
            $this->vendor_address = (string) ($jobWorkOrder->vendor_address ?: trim($setting->address . ($setting->city ? ', ' . $setting->city : '')));
            $this->notes = (string) ($jobWorkOrder->notes ?: JobWorkOrder::defaultNotes());
            $this->importedWoFilePath = $jobWorkOrder->wo_original_file_path;
            $this->status = $jobWorkOrder->status->value;

            foreach ($jobWorkOrder->items as $item) {
                $row = [
                    'sales_order_item_id' => $item->sales_order_item_id,
                    'catalog_item_id' => $item->catalog_item_id ? (string) $item->catalog_item_id : '',
                    'item_type' => $item->item_type ?: 'sparepart',
                    'item_code' => $item->item_code,
                    'item_description' => $item->item_description,
                    'supplied_by' => $item->supplied_by ?: 'WORKSHOP',
                    'qty' => (string) $item->qty,
                    'unit' => $item->unit,
                    'unit_price' => (string) $item->unit_price,
                ];
                if ($item->item_type === 'jasa') {
                    $this->serviceItems[] = $row;
                } else {
                    $this->sparepartItems[] = $row;
                }
            }
        } else {
            $this->wo_number = app(DocumentNumberService::class)->previewNextJobWorkOrderNumber();
            $this->request_date = now()->toDateString();
            $this->estimated_completion_date = now()->addDay()->toDateString();
            $this->vendor_name = (string) $setting->name;
            $this->vendor_cp_name = (string) ($setting->default_approved_by ?: 'Ari Kurnia');
            $this->vendor_cp_phone = (string) $setting->phone;
            $this->vendor_address = trim($setting->address . ($setting->city ? ', ' . $setting->city : ''));
            $this->notes = JobWorkOrder::defaultNotes();
            $this->addServiceItem();
            $this->addSparepartItem();
        }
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
        $this->importedWoFilePath = $path;
        $this->woPdfFile = null;

        $parsed = $parser->parsePdfFile(Storage::disk('public')->path($path));

        if (! empty($parsed['is_scanned'])) {
            $this->importWarning = true;
            $this->importFeedback = 'PDF berhasil diarsipkan sebagai lampiran WO, namun dokumen tampak berupa gambar hasil scan sehingga item tidak dapat diekstrak otomatis. Silakan lengkapi kolom di bawah secara manual.';

            return;
        }

        $this->importWarning = false;

        if (! empty($parsed['wo_number'])) {
            $this->wo_number = $parsed['wo_number'];
        }
        if (! empty($parsed['wo_category'])) {
            $this->wo_category = $parsed['wo_category'];
        }
        if (! empty($parsed['request_date'])) {
            $this->request_date = $parsed['request_date'];
        }
        if (! empty($parsed['estimated_completion_date'])) {
            $this->estimated_completion_date = $parsed['estimated_completion_date'];
        }
        if (! empty($parsed['remark'])) {
            $this->remark = $parsed['remark'];
        }
        if (! empty($parsed['revised_remark'])) {
            $this->revised_remark = $parsed['revised_remark'];
        }
        if (! empty($parsed['odometer'])) {
            $this->settled_km = (int) $parsed['odometer'];
        }
        if (! empty($parsed['approved_by_client'])) {
            $this->approved_by_client = $parsed['approved_by_client'];
        }
        if (! empty($parsed['executed_by_client'])) {
            $this->executed_by_client = $parsed['executed_by_client'];
        }
        if (! empty($parsed['executed_by_phone'])) {
            $this->executed_by_phone = $parsed['executed_by_phone'];
        }

        // Auto-match or create Customer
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
        }

        // Auto-match or create Vehicle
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
                    'last_odometer' => $this->settled_km,
                    'driver_name' => $parsed['driver_name'] ?? null,
                    'driver_phone' => $parsed['driver_phone'] ?? null,
                ]);
            } else {
                $vehicle->update(array_filter([
                    'end_user_client' => $parsed['end_user_client'] ?? $vehicle->end_user_client,
                    'chassis_number' => $parsed['chassis_number'] ?? $vehicle->chassis_number,
                    'engine_number' => $parsed['engine_number'] ?? $vehicle->engine_number,
                    'year' => $parsed['year'] ?? $vehicle->year,
                    'color' => $parsed['color'] ?? $vehicle->color,
                    'driver_name' => $parsed['driver_name'] ?? $vehicle->driver_name,
                    'driver_phone' => $parsed['driver_phone'] ?? $vehicle->driver_phone,
                ], fn ($v) => $v !== null && $v !== ''));
            }

            $this->vehicle_id = (string) $vehicle->id;
        }

        // Populate extracted Service and Sparepart items
        if (! empty($parsed['items'])) {
            $newServices = [];
            $newSpareparts = [];
            foreach ($parsed['items'] as $item) {
                $row = [
                    'sales_order_item_id' => null,
                    'catalog_item_id' => '',
                    'item_code' => $item['item_code'],
                    'item_description' => $item['item_description'],
                    'supplied_by' => $item['supplied_by'] ?? 'WORKSHOP',
                    'qty' => (string) $item['qty'],
                    'unit' => $item['unit'] ?? 'PCS',
                    'unit_price' => (string) $item['unit_price'],
                ];
                if (($item['item_type'] ?? 'sparepart') === 'jasa') {
                    $newServices[] = $row;
                } else {
                    $newSpareparts[] = $row;
                }
            }
            $this->serviceItems = $newServices;
            $this->sparepartItems = $newSpareparts;
        }

        $countItems = count($this->serviceItems) + count($this->sparepartItems);
        $this->importFeedback = "Berhasil ekstrak PDF Work Order ({$this->wo_number}) beserta {$countItems} item jasa & sparepart. File PDF juga tersimpan sebagai lampiran.";
    }

    public function uploadCustomerLogo(): void
    {
        if ($this->customer_id === '') {
            $this->addError('customerLogoUpload', 'Pilih pelanggan terlebih dahulu.');

            return;
        }

        $this->validate([
            'customerLogoUpload' => ['required', 'image', 'max:2048'],
        ], [
            'customerLogoUpload.required' => 'Pilih file logo klien terlebih dahulu.',
            'customerLogoUpload.image' => 'Logo harus berupa gambar (PNG/JPG).',
        ]);

        $customer = Customer::query()->findOrFail($this->customer_id);
        if ($customer->logo_path && Storage::disk('public')->exists($customer->logo_path)) {
            Storage::disk('public')->delete($customer->logo_path);
        }

        $path = $this->customerLogoUpload->store('customer-logos', 'public');
        $customer->update(['logo_path' => $path]);
        $this->customerLogoUpload = null;

        session()->flash('success', "Logo kop surat untuk {$customer->name} berhasil diperbarui.");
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

        if ($customer->vehicles->count() === 1) {
            $v = $customer->vehicles->first();
            $this->vehicle_id = (string) $v->id;
            $this->settled_km = (int) $v->last_odometer;
        } elseif (! $customer->vehicles->contains('id', (int) $this->vehicle_id)) {
            $this->vehicle_id = '';
            $this->settled_km = 0;
        }
    }

    public function updatedVehicleId(string $value): void
    {
        if ($value === '') {
            $this->settled_km = 0;

            return;
        }

        $vehicle = Vehicle::query()->find($value);
        if ($vehicle) {
            $this->settled_km = (int) $vehicle->last_odometer;
            if ($this->customer_id === '') {
                $this->customer_id = (string) $vehicle->customer_id;
            }
        }
    }

    public function updatedServiceItems(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.catalog_item_id')) {
            $index = (int) explode('.', $key)[0];
            $this->applyCatalogToRow($this->serviceItems, $index, (string) $value);
        }
    }

    public function updatedSparepartItems(mixed $value, string $key): void
    {
        if (str_ends_with($key, '.catalog_item_id')) {
            $index = (int) explode('.', $key)[0];
            $this->applyCatalogToRow($this->sparepartItems, $index, (string) $value);
        }
    }

    private function applyCatalogToRow(array &$list, int $index, string $catalogId): void
    {
        if (! isset($list[$index]) || $catalogId === '') {
            return;
        }

        $catalog = CatalogItem::query()->find($catalogId);
        if (! $catalog) {
            return;
        }

        $list[$index]['catalog_item_id'] = (string) $catalog->id;
        $list[$index]['item_type'] = $catalog->category->value;
        $list[$index]['item_code'] = $catalog->code;
        $list[$index]['item_description'] = $catalog->name;
        $list[$index]['unit'] = $catalog->unit;
        $list[$index]['unit_price'] = (string) $catalog->default_price;
        if ($catalog->category === ItemCategory::SparepartExternal && ($list[$index]['supplied_by'] ?? 'WORKSHOP') === 'WORKSHOP') {
            $list[$index]['supplied_by'] = 'EXTERNAL';
        }
    }

    public function addServiceItem(): void
    {
        $this->serviceItems[] = [
            'sales_order_item_id' => null,
            'catalog_item_id' => '',
            'item_type' => 'jasa',
            'item_code' => '',
            'item_description' => '',
            'supplied_by' => 'WORKSHOP',
            'qty' => '1',
            'unit' => 'JASA',
            'unit_price' => '0',
        ];
    }

    public function removeServiceItem(int $index): void
    {
        unset($this->serviceItems[$index]);
        $this->serviceItems = array_values($this->serviceItems);
    }

    public function addSparepartItem(): void
    {
        $this->sparepartItems[] = [
            'sales_order_item_id' => null,
            'catalog_item_id' => '',
            'item_type' => 'sparepart',
            'item_code' => '',
            'item_description' => '',
            'supplied_by' => 'WORKSHOP',
            'qty' => '1',
            'unit' => 'PCS',
            'unit_price' => '0',
        ];
    }

    public function removeSparepartItem(int $index): void
    {
        unset($this->sparepartItems[$index]);
        $this->sparepartItems = array_values($this->sparepartItems);
    }

    public function save(DocumentWorkflowService $workflow, string $targetStatus = ''): void
    {
        if ($targetStatus !== '') {
            $this->status = $targetStatus;
        }

        $this->validate([
            'wo_number' => ['required', 'string', 'max:100', Rule::unique('job_work_orders', 'wo_number')->ignore($this->jobWorkOrderId)],
            'wo_category' => ['required', 'string', 'max:50'],
            'request_date' => ['required', 'date'],
            'estimated_completion_date' => ['nullable', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'settled_km' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::in(array_column(JobWorkOrderStatus::cases(), 'value'))],
            'serviceItems.*.item_code' => ['required_with:serviceItems.*.item_description', 'string', 'max:50'],
            'serviceItems.*.item_description' => ['required', 'string', 'max:255'],
            'serviceItems.*.qty' => ['required', 'numeric', 'gt:0'],
            'serviceItems.*.unit_price' => ['required', 'numeric', 'min:0'],
            'sparepartItems.*.item_code' => ['required_with:sparepartItems.*.item_description', 'string', 'max:50'],
            'sparepartItems.*.item_description' => ['required', 'string', 'max:255'],
            'sparepartItems.*.qty' => ['required', 'numeric', 'gt:0'],
            'sparepartItems.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'wo_number.required' => 'Nomor WO wajib diisi.',
            'wo_number.unique' => 'Nomor WO sudah terdaftar.',
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'vehicle_id.required' => 'Kendaraan wajib dipilih.',
        ]);

        $mergedItems = [];
        foreach ($this->serviceItems as $row) {
            if (trim((string) $row['item_description']) === '') {
                continue;
            }
            $row['item_type'] = 'jasa';
            $mergedItems[] = $row;
        }
        foreach ($this->sparepartItems as $row) {
            if (trim((string) $row['item_description']) === '') {
                continue;
            }
            $row['item_type'] = ($row['item_type'] ?? '') === 'sparepart_external' ? 'sparepart_external' : 'sparepart';
            $mergedItems[] = $row;
        }

        if (empty($mergedItems)) {
            $this->addError('serviceItems', 'Minimal harus ada 1 item Service atau Sparepart.');

            return;
        }

        try {
            $existing = $this->jobWorkOrderId ? JobWorkOrder::query()->findOrFail($this->jobWorkOrderId) : null;

            $saved = $workflow->saveJobWorkOrder([
                'wo_number' => $this->wo_number,
                'wo_category' => $this->wo_category,
                'request_date' => $this->request_date,
                'estimated_completion_date' => $this->estimated_completion_date ?: null,
                'sales_order_id' => $this->sales_order_id,
                'customer_id' => $this->customer_id,
                'vehicle_id' => $this->vehicle_id,
                'service_advisor_id' => $this->service_advisor_id ?: null,
                'settled_km' => $this->settled_km,
                'remark' => $this->remark ?: null,
                'revised_remark' => $this->revised_remark ?: null,
                'approved_by_client' => $this->approved_by_client ?: null,
                'executed_by_client' => $this->executed_by_client ?: null,
                'executed_by_phone' => $this->executed_by_phone ?: null,
                'vendor_name' => $this->vendor_name ?: null,
                'vendor_cp_name' => $this->vendor_cp_name ?: null,
                'vendor_cp_phone' => $this->vendor_cp_phone ?: null,
                'vendor_address' => $this->vendor_address ?: null,
                'notes' => $this->notes ?: null,
                'wo_original_file_path' => $this->importedWoFilePath,
                'status' => $this->status,
            ], $mergedItems, $existing, auth()->user());

            session()->flash('success', "Work Order {$saved->wo_number} berhasil disimpan.");
            $this->redirectRoute('admin.wo.show', $saved);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $serviceTotal = collect($this->serviceItems)->sum(fn ($r) => round((float) ($r['qty'] ?? 0) * (float) ($r['unit_price'] ?? 0), 2));
        $sparepartTotal = collect($this->sparepartItems)->sum(fn ($r) => round((float) ($r['qty'] ?? 0) * (float) ($r['unit_price'] ?? 0), 2));
        $grandTotal = round($serviceTotal + $sparepartTotal, 2);

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $vehicles = Vehicle::query()
            ->when($this->customer_id !== '', fn ($q) => $q->where('customer_id', $this->customer_id))
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get(['id', 'customer_id', 'plate_number', 'brand', 'model', 'last_odometer']);

        $catalogItems = CatalogItem::query()->where('is_active', true)->orderBy('name')->get();
        $serviceCatalogs = $catalogItems->where('category', ItemCategory::Jasa)->values();
        $sparepartCatalogs = $catalogItems->whereIn('category', [ItemCategory::Sparepart, ItemCategory::SparepartExternal])->values();
        $advisors = ServiceAdvisor::query()->where('is_active', true)->orderBy('name')->get();
        $selectedCustomer = $this->customer_id !== '' ? Customer::query()->find($this->customer_id) : null;

        return view('livewire.admin.job-work-orders.job-work-order-form', [
            'serviceTotal' => $serviceTotal,
            'sparepartTotal' => $sparepartTotal,
            'grandTotal' => $grandTotal,
            'terbilang' => Terbilang::convert($grandTotal),
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'vehicles' => $vehicles,
            'serviceCatalogs' => $serviceCatalogs,
            'sparepartCatalogs' => $sparepartCatalogs,
            'advisors' => $advisors,
            'statuses' => JobWorkOrderStatus::cases(),
        ]);
    }
}
