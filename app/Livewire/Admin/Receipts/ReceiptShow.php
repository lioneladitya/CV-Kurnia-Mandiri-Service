<?php

namespace App\Livewire\Admin\Receipts;

use App\Enums\ReceiptPaymentStatus;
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
    public bool $withSignature = false;

    public function mount(CustomerReceipt $customerReceipt): void
    {
        $this->customerReceipt = $customerReceipt;
    }

    public function markAsPaid(DocumentWorkflowService $workflow): void
    {
        try {
            $this->customerReceipt = $workflow->updateCustomerReceiptPaymentStatus($this->customerReceipt, ReceiptPaymentStatus::Paid);
            session()->flash('success', "Kwitansi {$this->customerReceipt->form_number} ditandai Terbayar Lunas dan saldo faktur telah diperbarui.");
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function markAsPending(DocumentWorkflowService $workflow): void
    {
        try {
            $this->customerReceipt = $workflow->updateCustomerReceiptPaymentStatus($this->customerReceipt, ReceiptPaymentStatus::Pending);
            session()->flash('success', "Kwitansi {$this->customerReceipt->form_number} dikembalikan ke status Proses Pembayaran.");
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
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
            'items.salesInvoice.salesOrder',
        ]);

        $firstInvoice = $this->customerReceipt->items->first()?->salesInvoice;

        return view('livewire.admin.receipts.receipt-show', [
            'firstInvoice' => $firstInvoice,
        ]);
    }
}
