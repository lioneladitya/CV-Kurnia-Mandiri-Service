<?php

namespace App\Livewire\Admin\Receipts;

use App\Enums\ReceiptPaymentStatus;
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
    #[Url(except: '')]
    public string $statusFilter = '';
    #[Url(except: 'latest')]
    public string $sortBy = 'latest';
    public string $bankFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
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

    public function updatedSortBy(): void
    {
        $this->resetPage();
    }

    public function updatedBankFilter(): void
    {
        $this->resetPage();
    }

    public function markAsPaid(int $id, DocumentWorkflowService $workflow): void
    {
        $this->feedbackSuccess = null;
        $this->feedbackError = null;

        $receipt = CustomerReceipt::query()->findOrFail($id);

        try {
            $workflow->updateCustomerReceiptPaymentStatus($receipt, ReceiptPaymentStatus::Paid);
            $this->feedbackSuccess = "Kwitansi {$receipt->form_number} ditandai Terbayar Lunas dan saldo faktur telah diperbarui.";
        } catch (DomainException $e) {
            $this->feedbackError = $e->getMessage();
        }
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
        $query = CustomerReceipt::query()
            ->with(['customer', 'bankAccount', 'items'])
            ->search($this->search)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('payment_status', $this->statusFilter))
            ->when($this->bankFilter !== '', fn ($q) => $q->where('bank_account_id', $this->bankFilter))
            ->when($this->dateFrom !== '', fn ($q) => $q->where('payment_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->where('payment_date', '<=', $this->dateTo));

        match ($this->sortBy) {
            'pending_first' => $query->orderByRaw("CASE WHEN payment_status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('payment_date')
                ->orderByDesc('id'),
            'paid_first' => $query->orderByRaw("CASE WHEN payment_status = 'paid' THEN 0 ELSE 1 END")
                ->orderByDesc('payment_date')
                ->orderByDesc('id'),
            'amount_desc' => $query->orderByDesc('total_payment')->orderByDesc('id'),
            default => $query->orderByDesc('payment_date')->orderByDesc('id'),
        };

        $receipts = $query->paginate(12);
        $banks = BankAccount::query()->orderBy('bank_name')->get();
        $totalCount = CustomerReceipt::query()->count();
        $pendingCount = CustomerReceipt::query()->where('payment_status', ReceiptPaymentStatus::Pending->value)->count();
        $paidCount = CustomerReceipt::query()->where('payment_status', ReceiptPaymentStatus::Paid->value)->count();

        return view('livewire.admin.receipts.receipt-index', [
            'receipts' => $receipts,
            'banks' => $banks,
            'statuses' => ReceiptPaymentStatus::cases(),
            'totalCount' => $totalCount,
            'pendingCount' => $pendingCount,
            'paidCount' => $paidCount,
        ]);
    }
}
