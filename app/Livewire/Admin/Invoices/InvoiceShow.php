<?php

namespace App\Livewire\Admin\Invoices;

use App\Models\SalesInvoice;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Sales Invoice')]
class InvoiceShow extends Component
{
    public SalesInvoice $salesInvoice;
    public bool $withSignature = false;

    public function mount(SalesInvoice $salesInvoice): void
    {
        $this->salesInvoice = $salesInvoice;
    }

    public function deleteInvoice(DocumentWorkflowService $workflow): void
    {
        try {
            $invoiceNumber = $this->salesInvoice->invoice_number;
            $workflow->deleteSalesInvoice($this->salesInvoice);
            session()->flash('success', "Sales Invoice {$invoiceNumber} berhasil dihapus.");
            $this->redirectRoute('admin.invoices.index');
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->salesInvoice->load([
            'salesOrder',
            'workOrder',
            'customer',
            'vehicle',
            'serviceAdvisor',
            'items',
            'receiptItems' => fn ($q) => $q->whereHas('customerReceipt', fn ($rq) => $rq->whereNull('deleted_at')),
            'receiptItems.customerReceipt.bankAccount',
        ]);

        return view('livewire.admin.invoices.invoice-show');
    }
}
