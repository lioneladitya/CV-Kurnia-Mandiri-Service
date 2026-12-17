<?php

namespace App\Livewire\Admin\Receipts;

use App\Models\CustomerReceipt;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Detail Customer Receipt')]
class ReceiptShow extends Component
{
    public CustomerReceipt $customerReceipt;

    public function mount(CustomerReceipt $customerReceipt): void
    {
        $this->customerReceipt = $customerReceipt;
    }

    public function cancelReceipt(DocumentWorkflowService $workflow): void
    {
        try {
            $formNo = $this->customerReceipt->form_number;
            $workflow->deleteCustomerReceipt($this->customerReceipt);
            session()->flash('success', "Kuitansi {$formNo} dibatalkan dan saldo tagihan faktur telah dikembalikan.");
            $this->redirectRoute('admin.receipts.index');
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->customerReceipt->load([
            'customer',
            'bankAccount',
            'items.salesInvoice.workOrder',
            'items.salesInvoice.jobWorkOrder',
            'items.salesInvoice.salesOrder',
        ]);

        $firstInvoice = $this->customerReceipt->items->first()?->salesInvoice;

        return view('livewire.admin.receipts.receipt-show', [
            'firstInvoice' => $firstInvoice,
        ]);
    }
}
