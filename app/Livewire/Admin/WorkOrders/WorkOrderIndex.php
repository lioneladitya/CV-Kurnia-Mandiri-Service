<?php

namespace App\Livewire\Admin\WorkOrders;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Perintah Kerja Bengkel (PKB)')]
class WorkOrderIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $statusFilter = '';
    public bool $withSignature = false;
    public ?string $feedbackSuccess = null;
    public ?string $feedbackError = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function convertToInvoice(int $id, DocumentWorkflowService $workflow): void
    {
        $pkb = WorkOrder::query()->findOrFail($id);

        try {
            $invoice = $workflow->convertWorkOrderToInvoice($pkb, auth()->user());
            session()->flash('success', "Berhasil konversi PKB {$pkb->pkb_number} ke Invoice {$invoice->invoice_number}.");
            $this->redirectRoute('admin.invoices.show', $invoice);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function delete(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $pkb = WorkOrder::query()->findOrFail($id);

        try {
            $pkbNumber = $pkb->pkb_number;
            $workflow->deleteWorkOrder($pkb);
            $this->feedbackSuccess = "PKB {$pkbNumber} berhasil dihapus.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $workOrders = WorkOrder::query()
            ->with(['customer', 'vehicle', 'salesOrder', 'salesInvoice', 'items'])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.admin.work-orders.work-order-index', [
            'workOrders' => $workOrders,
            'statuses' => WorkOrderStatus::cases(),
        ]);
    }
}
