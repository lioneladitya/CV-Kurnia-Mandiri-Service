<?php

namespace App\Livewire\Admin\JobWorkOrders;

use App\Enums\JobWorkOrderStatus;
use App\Models\JobWorkOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Work Order (WO)')]
class JobWorkOrderShow extends Component
{
    public JobWorkOrder $jobWorkOrder;

    public function mount(JobWorkOrder $jobWorkOrder): void
    {
        $this->jobWorkOrder = $jobWorkOrder;
    }

    public function changeStatus(string $status, DocumentWorkflowService $workflow): void
    {
        try {
            $enum = JobWorkOrderStatus::from($status);
            $this->jobWorkOrder = $workflow->updateJobWorkOrderStatus(
                $this->jobWorkOrder,
                $enum,
                auth()->user()?->name
            );
            session()->flash('success', "Status Work Order {$this->jobWorkOrder->wo_number} diubah menjadi {$enum->label()}.");
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToSalesOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $so = $workflow->convertJobWorkOrderToSalesOrder($this->jobWorkOrder, auth()->user());
            session()->flash('success', "Berhasil konversi Work Order ke Estimasi & SO {$so->so_number}.");
            $this->redirectRoute('admin.sales-orders.show', $so);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToWorkOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $pkb = $workflow->convertJobWorkOrderToWorkOrder($this->jobWorkOrder, auth()->user());
            session()->flash('success', "Berhasil konversi Work Order ke PKB {$pkb->pkb_number}.");
            $this->redirectRoute('admin.work-orders.show', $pkb);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToInvoice(DocumentWorkflowService $workflow): void
    {
        try {
            $invoice = $workflow->convertJobWorkOrderToInvoice($this->jobWorkOrder, auth()->user());
            session()->flash('success', "Berhasil konversi Work Order ke Sales Invoice {$invoice->invoice_number}.");
            $this->redirectRoute('admin.invoices.show', $invoice);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteWorkOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $woNumber = $this->jobWorkOrder->wo_number;
            $workflow->deleteJobWorkOrder($this->jobWorkOrder);
            session()->flash('success', "Work Order {$woNumber} berhasil dihapus.");
            $this->redirectRoute('admin.wo.index');
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->jobWorkOrder->load([
            'salesOrder',
            'customer',
            'vehicle',
            'serviceAdvisor',
            'items',
            'activeWorkOrder.salesInvoice',
            'salesInvoices',
        ]);

        $linkedPkb = $this->jobWorkOrder->activeWorkOrder;
        $linkedInvoice = $linkedPkb?->salesInvoice ?? $this->jobWorkOrder->salesInvoices->first();

        return view('livewire.admin.job-work-orders.job-work-order-show', [
            'linkedPkb' => $linkedPkb,
            'linkedInvoice' => $linkedInvoice,
        ]);
    }
}
