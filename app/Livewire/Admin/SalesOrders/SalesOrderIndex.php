<?php

namespace App\Livewire\Admin\SalesOrders;

use App\Enums\SalesOrderStatus;
use App\Models\SalesOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Estimasi & Sales Order')]
class SalesOrderIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $statusFilter = '';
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

    public function approveAndConvertToPkb(int $id, DocumentWorkflowService $workflow): void
    {
        $so = SalesOrder::query()->findOrFail($id);

        try {
            if ($so->status !== SalesOrderStatus::Approved) {
                $so = $workflow->updateSalesOrderStatus($so, SalesOrderStatus::Approved, auth()->user()?->name);
            }
            $pkb = $workflow->convertSalesOrderToWorkOrder($so, auth()->user());
            session()->flash('success', "Berhasil konversi ke PKB {$pkb->pkb_number}.");
            $this->redirectRoute('admin.work-orders.show', $pkb);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function delete(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $so = SalesOrder::query()->findOrFail($id);

        try {
            $soNumber = $so->so_number;
            $workflow->deleteSalesOrder($so);
            $this->feedbackSuccess = "Estimasi / Sales Order {$soNumber} berhasil dihapus.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $orders = SalesOrder::query()
            ->with(['customer', 'vehicle', 'serviceAdvisor', 'activeWorkOrder', 'salesInvoices'])
            ->withCount(['jobWorkOrders', 'workOrders', 'salesInvoices'])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('so_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.admin.sales-orders.sales-order-index', [
            'orders' => $orders,
            'statuses' => SalesOrderStatus::cases(),
        ]);
    }
}
