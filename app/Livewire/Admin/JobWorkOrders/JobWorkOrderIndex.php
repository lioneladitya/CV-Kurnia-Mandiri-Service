<?php

namespace App\Livewire\Admin\JobWorkOrders;

use App\Enums\JobWorkOrderStatus;
use App\Models\JobWorkOrder;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Work Order (WO)')]
class JobWorkOrderIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public string $statusFilter = '';
    public string $billingFilter = '';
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

    public function updatedBillingFilter(): void
    {
        $this->resetPage();
    }

    public function approveAndConvertToPkb(int $id, DocumentWorkflowService $workflow): void
    {
        $wo = JobWorkOrder::query()->findOrFail($id);

        try {
            if ($wo->status === JobWorkOrderStatus::Draft) {
                $wo = $workflow->updateJobWorkOrderStatus($wo, JobWorkOrderStatus::Approved, auth()->user()?->name);
            }
            $pkb = $workflow->convertJobWorkOrderToWorkOrder($wo, auth()->user());
            session()->flash('success', "Berhasil konversi Work Order {$wo->wo_number} ke PKB {$pkb->pkb_number}.");
            $this->redirectRoute('admin.work-orders.show', $pkb);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function delete(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $wo = JobWorkOrder::query()->findOrFail($id);

        try {
            $woNumber = $wo->wo_number;
            $workflow->deleteJobWorkOrder($wo);
            $this->feedbackSuccess = "Work Order {$woNumber} berhasil dihapus.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $workOrders = JobWorkOrder::query()
            ->with(['customer', 'vehicle', 'serviceAdvisor', 'salesOrder', 'activeWorkOrder', 'salesInvoices'])
            ->withCount(['workOrders', 'salesInvoices'])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->billingFilter === 'ready', fn ($q) => $q
                ->where('checklist_wo_stamped', true)
                ->where('checklist_bank_statement', true)
                ->where('checklist_service_receipt', true)
                ->where('checklist_billing_name', true))
            ->when($this->billingFilter === 'incomplete', fn ($q) => $q->where(function ($sub) {
                $sub->where('checklist_wo_stamped', false)
                    ->orWhere('checklist_bank_statement', false)
                    ->orWhere('checklist_service_receipt', false)
                    ->orWhere('checklist_billing_name', false);
            }))
            ->orderByDesc('request_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.admin.job-work-orders.job-work-order-index', [
            'workOrders' => $workOrders,
            'statuses' => JobWorkOrderStatus::cases(),
        ]);
    }
}
