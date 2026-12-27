<?php

namespace App\Livewire\Admin\Invoices;

use App\Enums\InvoicePaymentStatus;
use App\Models\SalesInvoice;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Sales Invoice (Faktur Penjualan)')]
class InvoiceIndex extends Component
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

    public function delete(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $invoice = SalesInvoice::query()->findOrFail($id);

        try {
            $invoiceNumber = $invoice->invoice_number;
            $workflow->deleteSalesInvoice($invoice);
            $this->feedbackSuccess = "Sales Invoice {$invoiceNumber} berhasil dihapus.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $invoices = SalesInvoice::query()
            ->with(['customer', 'vehicle', 'workOrder', 'salesOrder'])
            ->withCount([
                'receiptItems as active_receipts_count' => fn (Builder $q) => $q->whereHas('customerReceipt', fn (Builder $rq) => $rq->whereNull('deleted_at')),
            ])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('payment_status', $this->statusFilter))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.admin.invoices.invoice-index', [
            'invoices' => $invoices,
            'statuses' => InvoicePaymentStatus::cases(),
        ]);
    }
}
