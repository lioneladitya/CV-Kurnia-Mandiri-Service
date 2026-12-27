<?php

namespace App\Livewire\Admin\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Perintah Kerja Bengkel (PKB)')]
class WorkOrderShow extends Component
{
    public WorkOrder $workOrder;
    public bool $withSignature = false;

    public function mount(WorkOrder $workOrder): void
    {
        $this->workOrder = $workOrder;
    }

    public function changeStatus(string $status, DocumentWorkflowService $workflow): void
    {
        try {
            $enum = WorkOrderStatus::from($status);
            $this->workOrder = $workflow->updateWorkOrderStatus($this->workOrder, $enum);
            session()->flash('success', "Status PKB {$this->workOrder->pkb_number} diperbarui menjadi {$enum->label()}.");
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToInvoice(DocumentWorkflowService $workflow): void
    {
        try {
            $invoice = $workflow->convertWorkOrderToInvoice($this->workOrder, auth()->user());
            session()->flash('success', "Berhasil konversi PKB ke Sales Invoice {$invoice->invoice_number}. Harga dan Serial Number otomatis tersalin.");
            $this->redirectRoute('admin.invoices.show', $invoice);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deletePkb(DocumentWorkflowService $workflow): void
    {
        try {
            $pkbNumber = $this->workOrder->pkb_number;
            $workflow->deleteWorkOrder($this->workOrder);
            session()->flash('success', "PKB {$pkbNumber} berhasil dihapus.");
            $this->redirectRoute('admin.work-orders.index');
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->workOrder->load([
            'salesOrder',
            'customer',
            'vehicle',
            'serviceAdvisor',
            'items.catalogItem',
            'salesInvoice',
        ]);

        return view('livewire.admin.work-orders.work-order-show');
    }
}
