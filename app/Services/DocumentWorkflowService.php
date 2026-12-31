<?php

namespace App\Services;

use App\Enums\InvoicePaymentStatus;
use App\Enums\ReceiptPaymentStatus;
use App\Enums\SalesOrderStatus;
use App\Enums\WorkOrderStatus;
use App\Helpers\Terbilang;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\CustomerReceipt;
use App\Models\CustomerReceiptItem;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleOdometerLog;
use App\Models\WorkOrder;
use App\Models\WorkshopSetting;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DocumentWorkflowService
{
    public function __construct(
        private readonly DocumentCalculationService $calculator,
        private readonly DocumentNumberService $numberService,
    ) {}

    public function saveSalesOrder(array $header, array $items, ?SalesOrder $existing = null, ?User $actor = null): SalesOrder
    {
        if (empty($items)) {
            throw new DomainException('Minimal harus ada 1 item jasa atau sparepart.');
        }

        return DB::transaction(function () use ($header, $items, $existing, $actor): SalesOrder {
            if ($existing && ! $existing->canEdit()) {
                throw new DomainException('Sales Order yang sudah diproses ke PKB/Invoice atau dibatalkan tidak dapat diubah.');
            }

            $customer = Customer::query()->findOrFail($header['customer_id']);
            $vehicle = Vehicle::query()->findOrFail($header['vehicle_id']);

            $totals = $this->calculator->calculateDocumentTotals(
                $items,
                $header['discount_type'] ?? 'nominal',
                $header['discount_rate'] ?? 0,
                $header['estimated_freight'] ?? 0,
            );

            $soNumber = $existing?->so_number;
            if (! $soNumber) {
                $requestedSo = trim((string) ($header['so_number'] ?? ''));
                $soNumber = ($requestedSo === '' || $requestedSo === $this->numberService->previewNextSalesOrderNumber())
                    ? $this->numberService->nextSalesOrderNumber()
                    : $requestedSo;
            }

            $statusValue = $header['status'] ?? ($existing?->status?->value ?? SalesOrderStatus::Draft->value);
            $status = $statusValue instanceof SalesOrderStatus ? $statusValue : SalesOrderStatus::from($statusValue);

            $odometer = max(0, (int) ($header['odometer'] ?? $vehicle->last_odometer ?? 0));

            $payload = [
                'so_number' => $soNumber,
                'so_date' => $header['so_date'],
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'service_advisor_id' => ! empty($header['service_advisor_id']) ? $header['service_advisor_id'] : null,
                'created_by' => $existing?->created_by ?? $actor?->id,
                'po_wo_number' => $header['po_wo_number'] ?? null,
                'terms' => ($header['terms'] ?? null) ?: $customer->default_terms,
                'fob' => $header['fob'] ?? null,
                'ship_via' => $header['ship_via'] ?? null,
                'ship_date' => ! empty($header['ship_date']) ? $header['ship_date'] : null,
                'order_by' => ($header['order_by'] ?? null) ?: ($customer->pic_name ?: $customer->name),
                'ship_to' => ($header['ship_to'] ?? null) ?: $customer->address,
                'currency' => $header['currency'] ?? 'IDR',
                'vehicle_plate_snapshot' => $vehicle->plate_number,
                'vehicle_description_snapshot' => trim("{$vehicle->brand} {$vehicle->model} " . ($vehicle->year ?? '')),
                'odometer' => $odometer,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $totals['discount_type'],
                'discount_rate' => $totals['discount_rate'],
                'discount_amount' => $totals['discount_amount'],
                'tax_total' => $totals['tax_total'],
                'estimated_freight' => $totals['freight'],
                'total_order' => $totals['total'],
                'terbilang' => $totals['terbilang'],
                'notes' => $header['notes'] ?? null,
                'prepared_by' => $header['prepared_by'] ?? ($actor?->name),
                'approved_by' => $header['approved_by'] ?? null,
                'approved_at' => $status === SalesOrderStatus::Approved
                    ? ($existing?->approved_at ?? now())
                    : $existing?->approved_at,
                'status' => $status,
            ];

            if ($existing) {
                $existing->update($payload);
                $salesOrder = $existing;
                $salesOrder->items()->delete();
            } else {
                $salesOrder = SalesOrder::query()->create($payload);
            }

            foreach (array_values($totals['items']) as $index => $line) {
                $catalogId = ! empty($line['catalog_item_id']) ? (int) $line['catalog_item_id'] : null;
                $salesOrder->items()->create([
                    'catalog_item_id' => $catalogId,
                    'item_type' => $this->resolveItemType($line, $catalogId),
                    'supplied_by' => strtoupper((string) ($line['supplied_by'] ?? 'WORKSHOP')) ?: 'WORKSHOP',
                    'sort_order' => $index + 1,
                    'item_code' => $line['item_code'],
                    'item_description' => $line['item_description'],
                    'qty' => $line['qty'],
                    'unit' => $line['unit'] ?? 'PCS',
                    'unit_price' => $line['unit_price'],
                    'discount_type' => $line['discount_type'],
                    'discount_value' => $line['discount_value'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_percent' => $line['tax_percent'],
                    'tax_amount' => $line['tax_amount'],
                    'amount' => $line['amount'],
                ]);
            }

            $this->syncVehicleOdometer(
                $vehicle,
                $odometer,
                'sales_order',
                $salesOrder->id,
                (string) $header['so_date'],
                "Dari SO {$salesOrder->so_number}"
            );

            return $salesOrder->fresh(['customer', 'vehicle', 'serviceAdvisor', 'items']);
        });
    }

    public function updateSalesOrderStatus(SalesOrder $salesOrder, SalesOrderStatus $status, ?string $approvedBy = null): SalesOrder
    {
        return DB::transaction(function () use ($salesOrder, $status, $approvedBy): SalesOrder {
            $locked = SalesOrder::query()->lockForUpdate()->findOrFail($salesOrder->id);

            $updates = ['status' => $status];

            if ($status === SalesOrderStatus::Approved) {
                $updates['approved_at'] = now();
                if ($approvedBy) {
                    $updates['approved_by'] = $approvedBy;
                } elseif (! $locked->approved_by) {
                    $updates['approved_by'] = WorkshopSetting::current()->default_approved_by ?: 'Kepala Bengkel';
                }
            }

            $locked->update($updates);

            return $locked->fresh();
        });
    }

    public function convertSalesOrderToWorkOrder(SalesOrder $salesOrder, ?User $actor = null): WorkOrder
    {
        return DB::transaction(function () use ($salesOrder, $actor): WorkOrder {
            $lockedSo = SalesOrder::query()
                ->with(['customer', 'vehicle', 'items'])
                ->lockForUpdate()
                ->findOrFail($salesOrder->id);

            if ($lockedSo->status !== SalesOrderStatus::Approved) {
                throw new DomainException('Hanya Sales Order berstatus Approved (SO) yang dapat dikonversi menjadi PKB.');
            }

            $hasActivePkb = $lockedSo->workOrders()
                ->where('status', '!=', WorkOrderStatus::Cancelled->value)
                ->exists();

            if ($hasActivePkb) {
                throw new DomainException('Sales Order ini sudah memiliki PKB aktif.');
            }

            $jobDate = now();
            $pkbNumber = $this->numberService->nextWorkOrderNumber($jobDate);
            $setting = WorkshopSetting::current();

            $customerBillTo = trim($lockedSo->customer->name . ($lockedSo->customer->address ? "\n" . $lockedSo->customer->address : ''));

            $workOrder = WorkOrder::query()->create([
                'pkb_number' => $pkbNumber,
                'job_date' => $jobDate->toDateString(),
                'sales_order_id' => $lockedSo->id,
                'customer_id' => $lockedSo->customer_id,
                'vehicle_id' => $lockedSo->vehicle_id,
                'service_advisor_id' => $lockedSo->service_advisor_id,
                'created_by' => $actor?->id,
                'po_wo_number' => $lockedSo->po_wo_number,
                'bill_to' => $customerBillTo,
                'ship_to' => $lockedSo->ship_to ?: $lockedSo->customer->address,
                'ship_via' => $lockedSo->ship_via,
                'vehicle_plate_snapshot' => $lockedSo->vehicle_plate_snapshot,
                'vehicle_description_snapshot' => $lockedSo->vehicle_description_snapshot,
                'odometer' => $lockedSo->odometer,
                'mechanic_notes' => $lockedSo->notes,
                'prepared_by' => $lockedSo->prepared_by ?: ($actor?->name ?? $setting->default_prepared_by),
                'approved_by' => $lockedSo->approved_by ?: $setting->default_approved_by,
                'status' => WorkOrderStatus::Open,
            ]);

            foreach ($lockedSo->items as $index => $soItem) {
                $workOrder->items()->create([
                    'sales_order_item_id' => $soItem->id,
                    'catalog_item_id' => $soItem->catalog_item_id,
                    'sort_order' => $index + 1,
                    'item_code' => $soItem->item_code,
                    'item_description' => $soItem->item_description,
                    'qty' => max(1, (int) round((float) $soItem->qty)),
                    'unit' => $soItem->unit,
                    'serial_number' => null,
                    'notes' => null,
                ]);
            }

            return $workOrder->fresh(['salesOrder', 'customer', 'vehicle', 'items']);
        });
    }

    public function saveWorkOrder(array $header, array $items, ?WorkOrder $existing = null, ?User $actor = null): WorkOrder
    {
        if (empty($items)) {
            throw new DomainException('Minimal harus ada 1 item pekerjaan/sparepart pada PKB.');
        }

        return DB::transaction(function () use ($header, $items, $existing, $actor): WorkOrder {
            if ($existing && ! $existing->canEdit()) {
                throw new DomainException('PKB yang sudah difaktur atau dibatalkan tidak dapat diubah.');
            }

            $customer = Customer::query()->findOrFail($header['customer_id']);
            $vehicle = Vehicle::query()->findOrFail($header['vehicle_id']);

            $jobDate = Carbon::parse($header['job_date']);
            $pkbNumber = $existing?->pkb_number;
            if (! $pkbNumber) {
                $requestedPkb = trim((string) ($header['pkb_number'] ?? ''));
                $pkbNumber = ($requestedPkb === '' || $requestedPkb === $this->numberService->previewNextWorkOrderNumber($jobDate))
                    ? $this->numberService->nextWorkOrderNumber($jobDate)
                    : $requestedPkb;
            }

            $statusValue = $header['status'] ?? ($existing?->status?->value ?? WorkOrderStatus::InProgress->value);
            $status = $statusValue instanceof WorkOrderStatus ? $statusValue : WorkOrderStatus::from($statusValue);

            $odometer = max(0, (int) ($header['odometer'] ?? $vehicle->last_odometer ?? 0));

            $payload = [
                'pkb_number' => $pkbNumber,
                'job_date' => $jobDate->toDateString(),
                'sales_order_id' => $existing?->sales_order_id ?? ($header['sales_order_id'] ?? null),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'service_advisor_id' => ! empty($header['service_advisor_id']) ? $header['service_advisor_id'] : null,
                'created_by' => $existing?->created_by ?? $actor?->id,
                'po_wo_number' => $header['po_wo_number'] ?? null,
                'bill_to' => ($header['bill_to'] ?? null) ?: trim($customer->name . ($customer->address ? "\n" . $customer->address : '')),
                'ship_to' => ($header['ship_to'] ?? null) ?: $customer->address,
                'ship_via' => $header['ship_via'] ?? null,
                'vehicle_plate_snapshot' => $vehicle->plate_number,
                'vehicle_description_snapshot' => trim("{$vehicle->brand} {$vehicle->model} " . ($vehicle->year ?? '')),
                'odometer' => $odometer,
                'mechanic_notes' => $header['mechanic_notes'] ?? null,
                'prepared_by' => $header['prepared_by'] ?? ($actor?->name),
                'approved_by' => $header['approved_by'] ?? null,
                'shipped_by' => $header['shipped_by'] ?? null,
                'received_by' => $header['received_by'] ?? null,
                'status' => $status,
                'completed_at' => $status === WorkOrderStatus::Completed
                    ? ($existing?->completed_at ?? now())
                    : $existing?->completed_at,
            ];

            if ($existing) {
                $existing->update($payload);
                $workOrder = $existing;
                $workOrder->items()->delete();
            } else {
                $workOrder = WorkOrder::query()->create($payload);
            }

            foreach (array_values($items) as $index => $line) {
                $workOrder->items()->create([
                    'sales_order_item_id' => ! empty($line['sales_order_item_id']) ? (int) $line['sales_order_item_id'] : null,
                    'catalog_item_id' => ! empty($line['catalog_item_id']) ? (int) $line['catalog_item_id'] : null,
                    'sort_order' => $index + 1,
                    'item_code' => $line['item_code'],
                    'item_description' => $line['item_description'],
                    'qty' => max(1, (int) round((float) ($line['qty'] ?? 1))),
                    'unit' => $line['unit'] ?? 'PCS',
                    'serial_number' => ! empty($line['serial_number']) ? trim((string) $line['serial_number']) : null,
                    'notes' => $line['notes'] ?? null,
                ]);
            }

            $this->syncVehicleOdometer(
                $vehicle,
                $odometer,
                'work_order',
                $workOrder->id,
                $jobDate->toDateString(),
                "Dari PKB {$workOrder->pkb_number}"
            );

            return $workOrder->fresh(['salesOrder', 'customer', 'vehicle', 'items']);
        });
    }

    public function updateWorkOrderStatus(WorkOrder $workOrder, WorkOrderStatus $status): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $status): WorkOrder {
            $locked = WorkOrder::query()->lockForUpdate()->findOrFail($workOrder->id);

            $updates = ['status' => $status];
            if ($status === WorkOrderStatus::Completed) {
                $updates['completed_at'] = now();
            }

            $locked->update($updates);

            return $locked->fresh();
        });
    }

    public function convertWorkOrderToInvoice(WorkOrder $workOrder, ?User $actor = null): SalesInvoice
    {
        return DB::transaction(function () use ($workOrder, $actor): SalesInvoice {
            $lockedPkb = WorkOrder::query()
                ->with(['salesOrder', 'customer', 'vehicle', 'items.salesOrderItem', 'items.catalogItem'])
                ->lockForUpdate()
                ->findOrFail($workOrder->id);

            if (! $lockedPkb->canConvertToInvoice()) {
                throw new DomainException('PKB ini tidak dapat difaktur (sudah difaktur atau dibatalkan).');
            }

            $so = $lockedPkb->salesOrder;
            $setting = WorkshopSetting::current();
            $invoiceDate = now();
            $invoiceNumber = $this->numberService->nextSalesInvoiceNumber($invoiceDate);
            $terms = $so?->terms ?: ($lockedPkb->customer->default_terms ?: $setting->default_terms);
            $dueDate = $invoiceDate->copy()->addDays($this->calculator->parseTermsDays($terms));

            $rawItems = [];
            foreach ($lockedPkb->items as $pkbItem) {
                $soItem = $pkbItem->salesOrderItem;
                $catalogItem = $pkbItem->catalogItem;

                $unitPrice = $soItem
                    ? (float) $soItem->unit_price
                    : (float) ($catalogItem?->default_price ?? 0);

                $itemType = $soItem?->item_type
                    ?: ($catalogItem?->category?->value ?? 'sparepart');

                $rawItems[] = [
                    'sales_order_item_id' => $soItem?->id,
                    'work_order_item_id' => $pkbItem->id,
                    'catalog_item_id' => $pkbItem->catalog_item_id,
                    'item_type' => $itemType,
                    'supplied_by' => $soItem?->supplied_by ?: 'WORKSHOP',
                    'item_code' => $pkbItem->item_code,
                    'item_description' => $pkbItem->item_description,
                    'qty' => max(1, (int) round((float) $pkbItem->qty)),
                    'unit' => $pkbItem->unit,
                    'unit_price' => $unitPrice,
                    'discount_type' => $soItem ? $soItem->discount_type : 'nominal',
                    'discount_value' => $soItem ? (float) $soItem->discount_value : 0,
                    'tax_percent' => $soItem ? (float) $soItem->tax_percent : 0,
                    'serial_number' => $pkbItem->serial_number,
                ];
            }

            $totals = $this->calculator->calculateDocumentTotals(
                $rawItems,
                $so?->discount_type ?? 'nominal',
                $so?->discount_rate ?? 0,
                $so?->estimated_freight ?? 0,
            );

            $invoice = SalesInvoice::query()->create([
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'sales_order_id' => $so?->id,
                'work_order_id' => $lockedPkb->id,
                'customer_id' => $lockedPkb->customer_id,
                'vehicle_id' => $lockedPkb->vehicle_id,
                'service_advisor_id' => $lockedPkb->service_advisor_id,
                'created_by' => $actor?->id,
                'po_wo_number' => $lockedPkb->po_wo_number ?: $so?->po_wo_number,
                'terms' => $terms,
                'fob' => $so?->fob,
                'ship_via' => $lockedPkb->ship_via ?: $so?->ship_via,
                'ship_date' => $so?->ship_date,
                'bill_to' => $lockedPkb->bill_to,
                'ship_to' => $lockedPkb->ship_to ?: $so?->ship_to,
                'currency' => $so?->currency ?? 'IDR',
                'vehicle_plate_snapshot' => $lockedPkb->vehicle_plate_snapshot,
                'vehicle_description_snapshot' => $lockedPkb->vehicle_description_snapshot,
                'odometer' => $lockedPkb->odometer,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $totals['discount_type'],
                'discount_rate' => $totals['discount_rate'],
                'discount_amount' => $totals['discount_amount'],
                'tax_total' => $totals['tax_total'],
                'freight' => $totals['freight'],
                'total_invoice' => $totals['total'],
                'paid_amount' => 0,
                'discount_settled' => 0,
                'owing_amount' => $totals['total'],
                'terbilang' => $totals['terbilang'],
                'notes' => $so?->notes ?: $lockedPkb->mechanic_notes,
                'prepared_by' => $lockedPkb->prepared_by ?: ($actor?->name ?? $setting->default_prepared_by),
                'approved_by' => $lockedPkb->approved_by ?: $setting->default_approved_by,
                'shipped_by' => $lockedPkb->shipped_by,
                'received_by' => $lockedPkb->received_by,
                'payment_status' => InvoicePaymentStatus::Unpaid,
            ]);

            foreach (array_values($totals['items']) as $index => $line) {
                $invoice->items()->create([
                    'sales_order_item_id' => $line['sales_order_item_id'],
                    'work_order_item_id' => $line['work_order_item_id'],
                    'catalog_item_id' => $line['catalog_item_id'],
                    'item_type' => $line['item_type'],
                    'supplied_by' => $line['supplied_by'],
                    'sort_order' => $index + 1,
                    'item_code' => $line['item_code'],
                    'item_description' => $line['item_description'],
                    'qty' => $line['qty'],
                    'unit' => $line['unit'],
                    'unit_price' => $line['unit_price'],
                    'discount_type' => $line['discount_type'],
                    'discount_value' => $line['discount_value'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_percent' => $line['tax_percent'],
                    'tax_amount' => $line['tax_amount'],
                    'amount' => $line['amount'],
                    'serial_number' => $line['serial_number'],
                ]);
            }

            $lockedPkb->update([
                'status' => WorkOrderStatus::Invoiced,
                'completed_at' => $lockedPkb->completed_at ?? now(),
            ]);

            return $invoice->fresh(['salesOrder', 'workOrder', 'customer', 'vehicle', 'items']);
        });
    }

    public function convertSalesOrderToInvoice(SalesOrder $salesOrder, ?User $actor = null): SalesInvoice
    {
        return DB::transaction(function () use ($salesOrder, $actor): SalesInvoice {
            $lockedSo = SalesOrder::query()
                ->with(['customer', 'vehicle', 'items'])
                ->lockForUpdate()
                ->findOrFail($salesOrder->id);

            if (! $lockedSo->canConvertToInvoice()) {
                throw new DomainException('Sales Order belum disetujui atau sudah pernah difakturkan.');
            }

            $setting = WorkshopSetting::current();
            $invoiceDate = now();
            $invoiceNumber = $this->numberService->nextSalesInvoiceNumber($invoiceDate);
            $terms = $lockedSo->terms ?: ($lockedSo->customer->default_terms ?: $setting->default_terms);
            $dueDate = $invoiceDate->copy()->addDays($this->calculator->parseTermsDays($terms));

            $rawItems = $lockedSo->items->map(fn ($item) => [
                'sales_order_item_id' => $item->id,
                'work_order_item_id' => null,
                'catalog_item_id' => $item->catalog_item_id,
                'item_type' => $item->item_type ?: 'sparepart',
                'supplied_by' => $item->supplied_by ?: 'WORKSHOP',
                'item_code' => $item->item_code,
                'item_description' => $item->item_description,
                'qty' => max(1, (int) round((float) $item->qty)),
                'unit' => $item->unit,
                'unit_price' => (float) $item->unit_price,
                'discount_type' => $item->discount_type,
                'discount_value' => (float) $item->discount_value,
                'tax_percent' => (float) $item->tax_percent,
                'serial_number' => null,
            ])->all();

            $totals = $this->calculator->calculateDocumentTotals(
                $rawItems,
                $lockedSo->discount_type,
                $lockedSo->discount_rate,
                $lockedSo->estimated_freight,
            );

            $billTo = trim($lockedSo->customer->name . ($lockedSo->customer->address ? "\n" . $lockedSo->customer->address : ''));

            $invoice = SalesInvoice::query()->create([
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'sales_order_id' => $lockedSo->id,
                'work_order_id' => null,
                'customer_id' => $lockedSo->customer_id,
                'vehicle_id' => $lockedSo->vehicle_id,
                'service_advisor_id' => $lockedSo->service_advisor_id,
                'created_by' => $actor?->id,
                'po_wo_number' => $lockedSo->po_wo_number,
                'terms' => $terms,
                'fob' => $lockedSo->fob,
                'ship_via' => $lockedSo->ship_via,
                'ship_date' => $lockedSo->ship_date,
                'bill_to' => $billTo,
                'ship_to' => $lockedSo->ship_to ?: $lockedSo->customer->address,
                'currency' => $lockedSo->currency,
                'vehicle_plate_snapshot' => $lockedSo->vehicle_plate_snapshot,
                'vehicle_description_snapshot' => $lockedSo->vehicle_description_snapshot,
                'odometer' => $lockedSo->odometer,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $totals['discount_type'],
                'discount_rate' => $totals['discount_rate'],
                'discount_amount' => $totals['discount_amount'],
                'tax_total' => $totals['tax_total'],
                'freight' => $totals['freight'],
                'total_invoice' => $totals['total'],
                'paid_amount' => 0,
                'discount_settled' => 0,
                'owing_amount' => $totals['total'],
                'terbilang' => $totals['terbilang'],
                'notes' => $lockedSo->notes,
                'prepared_by' => $lockedSo->prepared_by ?: ($actor?->name ?? $setting->default_prepared_by),
                'approved_by' => $lockedSo->approved_by ?: $setting->default_approved_by,
                'payment_status' => InvoicePaymentStatus::Unpaid,
            ]);

            foreach (array_values($totals['items']) as $index => $line) {
                $invoice->items()->create([
                    'sales_order_item_id' => $line['sales_order_item_id'],
                    'work_order_item_id' => null,
                    'catalog_item_id' => $line['catalog_item_id'],
                    'item_type' => $line['item_type'],
                    'supplied_by' => $line['supplied_by'],
                    'sort_order' => $index + 1,
                    'item_code' => $line['item_code'],
                    'item_description' => $line['item_description'],
                    'qty' => $line['qty'],
                    'unit' => $line['unit'],
                    'unit_price' => $line['unit_price'],
                    'discount_type' => $line['discount_type'],
                    'discount_value' => $line['discount_value'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_percent' => $line['tax_percent'],
                    'tax_amount' => $line['tax_amount'],
                    'amount' => $line['amount'],
                    'serial_number' => null,
                ]);
            }

            return $invoice->fresh(['salesOrder', 'customer', 'vehicle', 'items']);
        });
    }

    public function saveSalesInvoice(array $header, array $items, ?SalesInvoice $existing = null, ?User $actor = null): SalesInvoice
    {
        if (empty($items)) {
            throw new DomainException('Minimal harus ada 1 item pada Sales Invoice.');
        }

        return DB::transaction(function () use ($header, $items, $existing, $actor): SalesInvoice {
            if ($existing && ! $existing->canEdit()) {
                throw new DomainException('Invoice yang sudah memiliki pembayaran tidak dapat diedit.');
            }

            $customer = Customer::query()->findOrFail($header['customer_id']);
            $vehicle = Vehicle::query()->findOrFail($header['vehicle_id']);

            $totals = $this->calculator->calculateDocumentTotals(
                $items,
                $header['discount_type'] ?? 'nominal',
                $header['discount_rate'] ?? 0,
                $header['freight'] ?? 0,
            );

            $invoiceDate = Carbon::parse($header['invoice_date']);
            $invoiceNumber = $existing?->invoice_number;
            if (! $invoiceNumber) {
                $requestedInv = trim((string) ($header['invoice_number'] ?? ''));
                $invoiceNumber = ($requestedInv === '' || $requestedInv === $this->numberService->previewNextSalesInvoiceNumber($invoiceDate))
                    ? $this->numberService->nextSalesInvoiceNumber($invoiceDate)
                    : $requestedInv;
            }

            $terms = $header['terms'] ?? $customer->default_terms;
            $dueDate = ! empty($header['due_date'])
                ? Carbon::parse($header['due_date'])
                : $invoiceDate->copy()->addDays($this->calculator->parseTermsDays($terms));

            $odometer = max(0, (int) ($header['odometer'] ?? $vehicle->last_odometer ?? 0));

            $payload = [
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $invoiceDate->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'sales_order_id' => $existing?->sales_order_id ?? ($header['sales_order_id'] ?? null),
                'work_order_id' => $existing?->work_order_id ?? ($header['work_order_id'] ?? null),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'service_advisor_id' => ! empty($header['service_advisor_id']) ? $header['service_advisor_id'] : null,
                'created_by' => $existing?->created_by ?? $actor?->id,
                'po_wo_number' => $header['po_wo_number'] ?? null,
                'terms' => $terms,
                'fob' => $header['fob'] ?? null,
                'ship_via' => $header['ship_via'] ?? null,
                'ship_date' => ! empty($header['ship_date']) ? $header['ship_date'] : null,
                'bill_to' => ($header['bill_to'] ?? null) ?: trim($customer->name . ($customer->address ? "\n" . $customer->address : '')),
                'ship_to' => ($header['ship_to'] ?? null) ?: $customer->address,
                'currency' => $header['currency'] ?? 'IDR',
                'vehicle_plate_snapshot' => $vehicle->plate_number,
                'vehicle_description_snapshot' => trim("{$vehicle->brand} {$vehicle->model} " . ($vehicle->year ?? '')),
                'odometer' => $odometer,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $totals['discount_type'],
                'discount_rate' => $totals['discount_rate'],
                'discount_amount' => $totals['discount_amount'],
                'tax_total' => $totals['tax_total'],
                'freight' => $totals['freight'],
                'total_invoice' => $totals['total'],
                'paid_amount' => 0,
                'discount_settled' => 0,
                'owing_amount' => $totals['total'],
                'terbilang' => $totals['terbilang'],
                'notes' => $header['notes'] ?? null,
                'prepared_by' => $header['prepared_by'] ?? ($actor?->name),
                'approved_by' => $header['approved_by'] ?? null,
                'shipped_by' => $header['shipped_by'] ?? null,
                'received_by' => $header['received_by'] ?? null,
                'payment_status' => InvoicePaymentStatus::Unpaid,
            ];

            if ($existing) {
                $existing->update($payload);
                $invoice = $existing;
                $invoice->items()->delete();
            } else {
                $invoice = SalesInvoice::query()->create($payload);
            }

            foreach (array_values($totals['items']) as $index => $line) {
                $catalogId = ! empty($line['catalog_item_id']) ? (int) $line['catalog_item_id'] : null;
                $invoice->items()->create([
                    'sales_order_item_id' => ! empty($line['sales_order_item_id']) ? (int) $line['sales_order_item_id'] : null,
                    'work_order_item_id' => ! empty($line['work_order_item_id']) ? (int) $line['work_order_item_id'] : null,
                    'catalog_item_id' => $catalogId,
                    'item_type' => $this->resolveItemType($line, $catalogId),
                    'supplied_by' => strtoupper((string) ($line['supplied_by'] ?? 'WORKSHOP')) ?: 'WORKSHOP',
                    'sort_order' => $index + 1,
                    'item_code' => $line['item_code'],
                    'item_description' => $line['item_description'],
                    'qty' => $line['qty'],
                    'unit' => $line['unit'] ?? 'PCS',
                    'unit_price' => $line['unit_price'],
                    'discount_type' => $line['discount_type'],
                    'discount_value' => $line['discount_value'],
                    'discount_amount' => $line['discount_amount'],
                    'tax_percent' => $line['tax_percent'],
                    'tax_amount' => $line['tax_amount'],
                    'amount' => $line['amount'],
                    'serial_number' => ! empty($line['serial_number']) ? trim((string) $line['serial_number']) : null,
                ]);
            }

            $this->syncVehicleOdometer(
                $vehicle,
                $odometer,
                'sales_invoice',
                $invoice->id,
                $invoiceDate->toDateString(),
                "Dari Invoice {$invoice->invoice_number}"
            );

            return $invoice->fresh(['customer', 'vehicle', 'items']);
        });
    }

    /**
     * @param  array<int, array{sales_invoice_id: int, payment_amount: float|int|string, discount_amount?: float|int|string}>  $allocations
     */
    public function createCustomerReceipt(array $header, array $allocations, ?User $actor = null): CustomerReceipt
    {
        if (empty($allocations)) {
            throw new DomainException('Pilih minimal 1 faktur yang akan dibayar.');
        }

        return DB::transaction(function () use ($header, $allocations, $actor): CustomerReceipt {
            $customer = Customer::query()->findOrFail($header['customer_id']);
            $paymentDate = Carbon::parse($header['payment_date']);
            $requestedForm = trim((string) ($header['form_number'] ?? ''));
            $formNumber = ($requestedForm === '' || $requestedForm === $this->numberService->previewNextCustomerReceiptNumber($paymentDate))
                ? $this->numberService->nextCustomerReceiptNumber($paymentDate)
                : $requestedForm;

            $invoiceIds = collect($allocations)->pluck('sales_invoice_id')->map(fn ($id) => (int) $id)->unique()->values();
            $invoices = SalesInvoice::query()
                ->whereIn('id', $invoiceIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalOwing = 0.0;
            $totalDiscount = 0.0;
            $totalPayment = 0.0;
            $plates = [];
            $preparedRows = [];

            foreach ($allocations as $row) {
                $invoiceId = (int) $row['sales_invoice_id'];
                /** @var SalesInvoice|null $invoice */
                $invoice = $invoices->get($invoiceId);

                if (! $invoice || (int) $invoice->customer_id !== (int) $customer->id) {
                    throw new DomainException('Faktur tidak valid atau bukan milik pelanggan yang dipilih.');
                }

                $owingBefore = round((float) $invoice->owing_amount, 2);
                if ($owingBefore <= 0) {
                    throw new DomainException("Faktur {$invoice->invoice_number} sudah lunas.");
                }

                $pendingAgg = CustomerReceiptItem::query()
                    ->where('sales_invoice_id', $invoice->id)
                    ->whereHas('customerReceipt', fn (Builder $q) => $q
                        ->whereNull('deleted_at')
                        ->where('payment_status', ReceiptPaymentStatus::Pending->value))
                    ->selectRaw('COALESCE(SUM(payment_amount + discount_amount), 0) as pending_settled')
                    ->first();

                $pendingSettled = round((float) ($pendingAgg->pending_settled ?? 0), 2);
                $availableOwing = max(0, round($owingBefore - $pendingSettled, 2));

                if ($availableOwing <= 0.009) {
                    throw new DomainException("Faktur {$invoice->invoice_number} sudah memiliki kwitansi dalam proses pembayaran. Tandai lunas atau hapus kwitansi tersebut terlebih dahulu.");
                }

                $pay = max(0, round((float) ($row['payment_amount'] ?? 0), 2));
                $disc = max(0, round((float) ($row['discount_amount'] ?? 0), 2));
                $settled = round($pay + $disc, 2);

                if ($settled <= 0) {
                    throw new DomainException("Nominal bayar/diskon untuk faktur {$invoice->invoice_number} harus lebih dari 0.");
                }

                if ($settled > $availableOwing + 0.01) {
                    throw new DomainException("Total bayar + diskon untuk faktur {$invoice->invoice_number} melebihi sisa tagihan yang belum dibuatkan kwitansi.");
                }

                $owingAfter = max(0, round($availableOwing - $settled, 2));

                $totalOwing += $owingBefore;
                $totalDiscount += $disc;
                $totalPayment += $pay;
                if ($invoice->vehicle_plate_snapshot) {
                    $plates[] = $invoice->vehicle_plate_snapshot;
                }

                $preparedRows[] = [
                    'invoice' => $invoice,
                    'invoice_number_snapshot' => $invoice->invoice_number,
                    'invoice_date_snapshot' => $invoice->invoice_date->toDateString(),
                    'invoice_amount' => (float) $invoice->total_invoice,
                    'owing_before' => $owingBefore,
                    'payment_amount' => $pay,
                    'discount_amount' => $disc,
                    'owing_after' => $owingAfter,
                ];
            }

            $totalOwing = round($totalOwing, 2);
            $totalDiscount = round($totalDiscount, 2);
            $totalPayment = round($totalPayment, 2);

            $chequeAmount = isset($header['cheque_amount']) && $header['cheque_amount'] !== '' && $header['cheque_amount'] !== null
                ? round((float) $header['cheque_amount'], 2)
                : $totalPayment;

            if ($chequeAmount + 0.01 < $totalPayment) {
                throw new DomainException('Cheque/Nominal Diterima tidak boleh lebih kecil dari Total Payment.');
            }

            $overpay = max(0, round($chequeAmount - $totalPayment, 2));
            $memo = trim((string) ($header['memo'] ?? ''));
            if ($memo === '' && ! empty($plates)) {
                $memo = implode(', ', array_unique($plates));
            }

            $statusInput = $header['payment_status'] ?? ReceiptPaymentStatus::Paid->value;
            $paymentStatus = $statusInput instanceof ReceiptPaymentStatus
                ? $statusInput
                : ReceiptPaymentStatus::from((string) $statusInput);

            $receipt = CustomerReceipt::query()->create([
                'form_number' => $formNumber,
                'customer_id' => $customer->id,
                'received_from' => trim((string) ($header['received_from'] ?: $customer->name)),
                'bank_account_id' => (int) $header['bank_account_id'],
                'created_by' => $actor?->id,
                'payment_date' => $paymentDate->toDateString(),
                'cheque_date' => ! empty($header['cheque_date']) ? $header['cheque_date'] : null,
                'cheque_number' => $header['cheque_number'] ?? null,
                'cheque_amount' => $chequeAmount,
                'currency' => $header['currency'] ?? 'IDR',
                'rate' => (float) ($header['rate'] ?? 1),
                'total_owing' => $totalOwing,
                'total_discount' => $totalDiscount,
                'total_payment' => $totalPayment,
                'overpay' => $overpay,
                'terbilang' => Terbilang::convert($chequeAmount > 0 ? $chequeAmount : $totalPayment),
                'memo' => $memo ?: null,
                'regards_name' => $header['regards_name'] ?? (WorkshopSetting::current()->default_approved_by ?: 'Ari Kurnia'),
                'payment_status' => $paymentStatus,
                'paid_at' => $paymentStatus === ReceiptPaymentStatus::Paid ? now() : null,
            ]);

            foreach ($preparedRows as $prepared) {
                /** @var SalesInvoice $invoice */
                $invoice = $prepared['invoice'];

                $receipt->items()->create([
                    'sales_invoice_id' => $invoice->id,
                    'invoice_number_snapshot' => $prepared['invoice_number_snapshot'],
                    'invoice_date_snapshot' => $prepared['invoice_date_snapshot'],
                    'invoice_amount' => $prepared['invoice_amount'],
                    'owing_before' => $prepared['owing_before'],
                    'payment_amount' => $prepared['payment_amount'],
                    'discount_amount' => $prepared['discount_amount'],
                    'owing_after' => $prepared['owing_after'],
                ]);

                $this->recalculateInvoicePaymentState($invoice);
            }

            return $receipt->fresh(['customer', 'bankAccount', 'items.salesInvoice']);
        });
    }

    public function deleteSalesOrder(SalesOrder $salesOrder): void
    {
        DB::transaction(function () use ($salesOrder): void {
            $lockedSo = SalesOrder::query()
                ->lockForUpdate()
                ->findOrFail($salesOrder->id);

            if ($lockedSo->workOrders()->exists()) {
                throw new DomainException('Estimasi / SO ini sudah memiliki turunan PKB Bengkel. Hapus PKB terkait terlebih dahulu.');
            }

            if ($lockedSo->salesInvoices()->exists()) {
                throw new DomainException('Estimasi / SO ini sudah memiliki turunan Sales Invoice. Hapus Sales Invoice terkait terlebih dahulu.');
            }

            $lockedSo->delete();
        });
    }

    public function deleteWorkOrder(WorkOrder $workOrder): void
    {
        DB::transaction(function () use ($workOrder): void {
            $lockedPkb = WorkOrder::query()
                ->lockForUpdate()
                ->findOrFail($workOrder->id);

            if ($lockedPkb->salesInvoice()->exists()) {
                throw new DomainException('PKB ini sudah dikonversi menjadi Sales Invoice. Hapus Sales Invoice terkait terlebih dahulu.');
            }

            $lockedPkb->delete();
        });
    }

    public function deleteSalesInvoice(SalesInvoice $salesInvoice): void
    {
        DB::transaction(function () use ($salesInvoice): void {
            $lockedInvoice = SalesInvoice::query()
                ->lockForUpdate()
                ->findOrFail($salesInvoice->id);

            $hasActiveReceipts = $lockedInvoice->receiptItems()
                ->whereHas('customerReceipt', fn (Builder $q) => $q->whereNull('deleted_at'))
                ->exists();

            if ($hasActiveReceipts) {
                throw new DomainException('Sales Invoice ini sudah memiliki Kuitansi Pembayaran (Customer Receipt). Batalkan atau hapus kuitansi terkait terlebih dahulu.');
            }

            $workOrderId = $lockedInvoice->work_order_id;
            $lockedInvoice->delete();

            if ($workOrderId !== null) {
                $linkedPkb = WorkOrder::query()
                    ->lockForUpdate()
                    ->find($workOrderId);

                if (
                    $linkedPkb
                    && $linkedPkb->status === WorkOrderStatus::Invoiced
                    && ! SalesInvoice::query()->where('work_order_id', $linkedPkb->id)->exists()
                ) {
                    $linkedPkb->update([
                        'status' => $linkedPkb->completed_at ? WorkOrderStatus::Completed : WorkOrderStatus::InProgress,
                    ]);
                }
            }
        });
    }

    public function deleteCustomerReceipt(CustomerReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt): void {
            $lockedReceipt = CustomerReceipt::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($receipt->id);

            $invoiceIds = $lockedReceipt->items->pluck('sales_invoice_id')->unique()->values();

            $lockedReceipt->delete();

            $invoices = SalesInvoice::query()
                ->whereIn('id', $invoiceIds)
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                $this->recalculateInvoicePaymentState($invoice);
            }
        });
    }

    public function updateCustomerReceiptPaymentStatus(CustomerReceipt $receipt, ReceiptPaymentStatus $status): CustomerReceipt
    {
        return DB::transaction(function () use ($receipt, $status): CustomerReceipt {
            $lockedReceipt = CustomerReceipt::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($receipt->id);

            $lockedReceipt->update([
                'payment_status' => $status,
                'paid_at' => $status === ReceiptPaymentStatus::Paid ? now() : null,
            ]);

            $invoiceIds = $lockedReceipt->items->pluck('sales_invoice_id')->unique()->values();
            $invoices = SalesInvoice::query()
                ->whereIn('id', $invoiceIds)
                ->lockForUpdate()
                ->get();

            foreach ($invoices as $invoice) {
                $this->recalculateInvoicePaymentState($invoice);
            }

            return $lockedReceipt->fresh(['customer', 'bankAccount', 'items.salesInvoice']);
        });
    }

    public function recalculateInvoicePaymentState(SalesInvoice $invoice): SalesInvoice
    {
        $aggregates = CustomerReceiptItem::query()
            ->where('sales_invoice_id', $invoice->id)
            ->whereHas('customerReceipt', fn (Builder $q) => $q
                ->whereNull('deleted_at')
                ->where('payment_status', ReceiptPaymentStatus::Paid->value))
            ->selectRaw('COALESCE(SUM(payment_amount), 0) as total_paid, COALESCE(SUM(discount_amount), 0) as total_disc')
            ->first();

        $paid = round((float) ($aggregates->total_paid ?? 0), 2);
        $discount = round((float) ($aggregates->total_disc ?? 0), 2);
        $totalInvoice = round((float) $invoice->total_invoice, 2);
        $owing = max(0, round($totalInvoice - $paid - $discount, 2));

        if ($owing <= 0.009) {
            $owing = 0.0;
            $status = InvoicePaymentStatus::Paid;
        } elseif ($paid + $discount > 0) {
            $status = InvoicePaymentStatus::Partial;
        } else {
            $status = InvoicePaymentStatus::Unpaid;
        }

        $invoice->update([
            'paid_amount' => $paid,
            'discount_settled' => $discount,
            'owing_amount' => $owing,
            'payment_status' => $status,
        ]);

        return $invoice->fresh();
    }

    public function syncVehicleOdometer(
        Vehicle $vehicle,
        int $odometer,
        string $sourceType,
        int $sourceId,
        string $recordedAt,
        ?string $notes = null
    ): void {
        if ($odometer <= 0) {
            return;
        }

        if ($odometer >= (int) $vehicle->last_odometer) {
            $vehicle->update(['last_odometer' => $odometer]);
        }

        $exists = VehicleOdometerLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('odometer', $odometer)
            ->exists();

        if (! $exists) {
            VehicleOdometerLog::query()->create([
                'vehicle_id' => $vehicle->id,
                'odometer' => $odometer,
                'recorded_at' => $recordedAt,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'notes' => $notes,
            ]);
        }
    }

    private function resolveItemType(array $line, ?int $catalogId): string
    {
        $type = strtolower(trim((string) ($line['item_type'] ?? '')));
        if (in_array($type, ['jasa', 'sparepart', 'sparepart_external'], true)) {
            return $type;
        }

        if ($catalogId) {
            $catalog = CatalogItem::query()->find($catalogId);
            if ($catalog?->category) {
                return $catalog->category->value;
            }
        }

        return 'sparepart';
    }
}
