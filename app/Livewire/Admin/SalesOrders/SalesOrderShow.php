<?php

namespace App\Livewire\Admin\SalesOrders;

use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Estimasi & Sales Order')]
class SalesOrderShow extends Component
{
    public SalesOrder $salesOrder;

    public function mount(SalesOrder $salesOrder): void
    {
        $this->salesOrder = $salesOrder;
    }

    public function changeStatus(string $status, DocumentWorkflowService $workflow): void
    {
        try {
            $enum = SalesOrderStatus::from($status);
            $this->salesOrder = $workflow->updateSalesOrderStatus(
                $this->salesOrder,
                $enum,
                auth()->user()?->name
            );
            session()->flash('success', "Status SO {$this->salesOrder->so_number} diubah menjadi {$enum->label()}.");
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToJobWorkOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $wo = $workflow->convertSalesOrderToJobWorkOrder($this->salesOrder, auth()->user());
            session()->flash('success', "Berhasil konversi ke Work Order {$wo->wo_number}.");
            $this->redirectRoute('admin.wo.show', $wo);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToWorkOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $pkb = $workflow->convertSalesOrderToWorkOrder($this->salesOrder, auth()->user());
            session()->flash('success', "Berhasil konversi ke PKB {$pkb->pkb_number}. Silakan lengkapi Serial Number sparepart bila ada.");
            $this->redirectRoute('admin.work-orders.show', $pkb);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function convertToInvoice(DocumentWorkflowService $workflow): void
    {
        try {
            $invoice = $workflow->convertSalesOrderToInvoice($this->salesOrder, auth()->user());
            session()->flash('success', "Berhasil konversi ke Sales Invoice {$invoice->invoice_number}.");
            $this->redirectRoute('admin.invoices.show', $invoice);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function deleteSalesOrder(DocumentWorkflowService $workflow): void
    {
        try {
            $soNumber = $this->salesOrder->so_number;
            $workflow->deleteSalesOrder($this->salesOrder);
            session()->flash('success', "Estimasi / Sales Order {$soNumber} berhasil dihapus.");
            $this->redirectRoute('admin.sales-orders.index');
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->salesOrder->load([
            'customer',
            'vehicle',
            'serviceAdvisor',
            'items',
            'activeJobWorkOrder.activeWorkOrder.salesInvoice',
            'activeWorkOrder.salesInvoice',
            'salesInvoices',
        ]);

        $linkedWo = $this->salesOrder->activeJobWorkOrder;
        $linkedPkb = $this->salesOrder->activeWorkOrder ?? $linkedWo?->activeWorkOrder;
        $linkedInvoice = $linkedPkb?->salesInvoice ?? $this->salesOrder->salesInvoices->first();

        return view('livewire.admin.sales-orders.sales-order-show', [
            'linkedWo' => $linkedWo,
            'linkedPkb' => $linkedPkb,
            'linkedInvoice' => $linkedInvoice,
        ]);
    }
}
