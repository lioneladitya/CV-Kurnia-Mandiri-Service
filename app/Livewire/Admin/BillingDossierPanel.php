<?php

namespace App\Livewire\Admin;

use App\Enums\JobWorkOrderStatus;
use App\Models\BankAccount;
use App\Models\JobWorkOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\WorkOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class BillingDossierPanel extends Component
{
    use WithFileUploads;

    public ?int $jobWorkOrderId = null;
    public ?int $salesOrderId = null;
    public ?int $workOrderId = null;
    public ?int $salesInvoiceId = null;

    public $woOriginalUpload = null;
    public $woStampedUpload = null;
    public $serviceReceiptUpload = null;

    public string $selectedBankId = '';

    public bool $checklist_wo_stamped = false;
    public bool $checklist_bank_statement = false;
    public bool $checklist_service_receipt = false;
    public bool $checklist_serial_numbers = false;
    public bool $checklist_billing_name = false;

    public function mount(
        ?int $jobWorkOrderId = null,
        ?int $salesOrderId = null,
        ?int $workOrderId = null,
        ?int $salesInvoiceId = null
    ): void {
        $this->jobWorkOrderId = $jobWorkOrderId;
        $this->salesOrderId = $salesOrderId;
        $this->workOrderId = $workOrderId;
        $this->salesInvoiceId = $salesInvoiceId;

        $defaultBank = BankAccount::query()->where('is_active', true)->orderByDesc('is_default')->first();
        if ($defaultBank) {
            $this->selectedBankId = (string) $defaultBank->id;
        }

        $this->syncChecklistFromModel();
    }

    private function resolveJobWorkOrder(): ?JobWorkOrder
    {
        if ($this->jobWorkOrderId) {
            return JobWorkOrder::query()->find($this->jobWorkOrderId);
        }

        if ($this->salesInvoiceId) {
            $inv = SalesInvoice::query()->find($this->salesInvoiceId);
            if ($inv?->job_work_order_id) {
                $this->jobWorkOrderId = $inv->job_work_order_id;

                return JobWorkOrder::query()->find($this->jobWorkOrderId);
            }
        }

        if ($this->workOrderId) {
            $pkb = WorkOrder::query()->find($this->workOrderId);
            if ($pkb?->job_work_order_id) {
                $this->jobWorkOrderId = $pkb->job_work_order_id;

                return JobWorkOrder::query()->find($this->jobWorkOrderId);
            }
        }

        if ($this->salesOrderId) {
            $so = SalesOrder::query()->with('activeJobWorkOrder')->find($this->salesOrderId);
            if ($so?->activeJobWorkOrder) {
                $this->jobWorkOrderId = $so->activeJobWorkOrder->id;

                return $so->activeJobWorkOrder;
            }
        }

        return null;
    }

    private function syncChecklistFromModel(): void
    {
        $wo = $this->resolveJobWorkOrder();
        if (! $wo) {
            return;
        }

        $this->checklist_wo_stamped = (bool) $wo->checklist_wo_stamped;
        $this->checklist_bank_statement = (bool) $wo->checklist_bank_statement;
        $this->checklist_service_receipt = (bool) $wo->checklist_service_receipt;
        $this->checklist_serial_numbers = (bool) $wo->checklist_serial_numbers;
        $this->checklist_billing_name = (bool) $wo->checklist_billing_name;
    }

    public function updated(string $propertyName): void
    {
        if (str_starts_with($propertyName, 'checklist_')) {
            $wo = $this->resolveJobWorkOrder();
            if ($wo) {
                $wo->update([
                    'checklist_wo_stamped' => $this->checklist_wo_stamped,
                    'checklist_bank_statement' => $this->checklist_bank_statement,
                    'checklist_service_receipt' => $this->checklist_service_receipt,
                    'checklist_serial_numbers' => $this->checklist_serial_numbers,
                    'checklist_billing_name' => $this->checklist_billing_name,
                ]);
            }
        }
    }

    public function uploadAttachment(string $slot): void
    {
        $wo = $this->resolveJobWorkOrder();
        if (! $wo) {
            return;
        }

        $fieldMap = [
            'wo_original' => ['prop' => 'woOriginalUpload', 'col' => 'wo_original_file_path', 'check' => null],
            'wo_stamped' => ['prop' => 'woStampedUpload', 'col' => 'wo_stamped_file_path', 'check' => 'checklist_wo_stamped'],
            'service_receipt' => ['prop' => 'serviceReceiptUpload', 'col' => 'service_receipt_file_path', 'check' => 'checklist_service_receipt'],
        ];

        if (! isset($fieldMap[$slot])) {
            return;
        }

        $meta = $fieldMap[$slot];
        $prop = $meta['prop'];

        $this->validate([
            $prop => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            "{$prop}.required" => 'Pilih file terlebih dahulu.',
            "{$prop}.mimes" => 'Format file harus PDF, JPG, atau PNG.',
        ]);

        if ($wo->{$meta['col']} && Storage::disk('public')->exists($wo->{$meta['col']})) {
            Storage::disk('public')->delete($wo->{$meta['col']});
        }

        $path = $this->{$prop}->store('wo-attachments', 'public');
        $this->{$prop} = null;

        $updates = [$meta['col'] => $path];
        if ($meta['check']) {
            $updates[$meta['check']] = true;
            $this->{$meta['check']} = true;
        }

        $wo->update($updates);
        session()->flash('success', 'Lampiran dokumen berhasil diunggah.');
    }

    public function createLinkedWorkOrder(DocumentWorkflowService $workflow): void
    {
        try {
            if ($this->salesOrderId) {
                $so = SalesOrder::query()->findOrFail($this->salesOrderId);
                if ($so->status !== \App\Enums\SalesOrderStatus::Approved) {
                    $so = $workflow->updateSalesOrderStatus($so, \App\Enums\SalesOrderStatus::Approved, auth()->user()?->name);
                }
                $wo = $workflow->convertSalesOrderToJobWorkOrder($so, auth()->user());
                $this->jobWorkOrderId = $wo->id;
                $this->syncChecklistFromModel();
                session()->flash('success', "Work Order {$wo->wo_number} berhasil dibuat dari SO.");

                return;
            }

            if ($this->workOrderId || $this->salesInvoiceId) {
                $source = $this->salesInvoiceId
                    ? SalesInvoice::query()->with('items')->findOrFail($this->salesInvoiceId)
                    : WorkOrder::query()->with(['items.catalogItem', 'salesOrder.items'])->findOrFail($this->workOrderId);

                $items = $source->items->map(function ($item) {
                    if ($item instanceof \App\Models\WorkOrderItem) {
                        $price = (float) ($item->salesOrderItem?->unit_price ?? $item->catalogItem?->default_price ?? 0);
                        $type = $item->salesOrderItem?->item_type ?: ($item->catalogItem?->category?->value ?? 'sparepart');
                    } else {
                        $price = (float) $item->unit_price;
                        $type = $item->item_type ?: 'sparepart';
                    }

                    return [
                        'sales_order_item_id' => $item->sales_order_item_id ?? null,
                        'catalog_item_id' => $item->catalog_item_id,
                        'item_type' => $type,
                        'supplied_by' => 'WORKSHOP',
                        'item_code' => $item->item_code,
                        'item_description' => $item->item_description,
                        'qty' => (float) $item->qty,
                        'unit' => $item->unit,
                        'unit_price' => $price,
                    ];
                })->all();

                $wo = $workflow->saveJobWorkOrder([
                    'wo_number' => $source->po_wo_number ?: null,
                    'wo_category' => 'NORMAL',
                    'request_date' => ($source instanceof SalesInvoice ? $source->invoice_date : $source->job_date)->toDateString(),
                    'sales_order_id' => $source->sales_order_id,
                    'customer_id' => $source->customer_id,
                    'vehicle_id' => $source->vehicle_id,
                    'service_advisor_id' => $source->service_advisor_id,
                    'settled_km' => $source->odometer,
                    'status' => JobWorkOrderStatus::Approved->value,
                ], $items, null, auth()->user());

                $source->update(['job_work_order_id' => $wo->id]);
                $this->jobWorkOrderId = $wo->id;
                $this->syncChecklistFromModel();
                session()->flash('success', "Work Order {$wo->wo_number} berhasil dibuat & ditautkan.");
            }
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $wo = $this->resolveJobWorkOrder();
        $banks = BankAccount::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get();

        return view('livewire.admin.billing-dossier-panel', [
            'wo' => $wo,
            'banks' => $banks,
        ]);
    }
}
