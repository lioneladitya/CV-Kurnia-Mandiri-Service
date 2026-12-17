<?php

namespace App\Livewire\Admin\Receipts;

use App\Models\BankAccount;
use App\Models\CustomerReceipt;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Customer Receipt (Kuitansi Pembayaran)')]
class ReceiptIndex extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';
    public string $bankFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?string $feedbackSuccess = null;
    public ?string $feedbackError = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBankFilter(): void
    {
        $this->resetPage();
    }

    public function delete(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $receipt = CustomerReceipt::query()->findOrFail($id);

        try {
            $formNo = $receipt->form_number;
            $workflow->deleteCustomerReceipt($receipt);
            $this->feedbackSuccess = "Kuitansi {$formNo} dibatalkan dan saldo tagihan faktur telah dikembalikan.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $receipts = CustomerReceipt::query()
            ->with(['customer', 'bankAccount', 'items'])
            ->search($this->search)
            ->when($this->bankFilter !== '', fn ($q) => $q->where('bank_account_id', $this->bankFilter))
            ->when($this->dateFrom !== '', fn ($q) => $q->where('payment_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->where('payment_date', '<=', $this->dateTo))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(12);

        $banks = BankAccount::query()->orderBy('bank_name')->get();

        return view('livewire.admin.receipts.receipt-index', [
            'receipts' => $receipts,
            'banks' => $banks,
        ]);
    }
}
