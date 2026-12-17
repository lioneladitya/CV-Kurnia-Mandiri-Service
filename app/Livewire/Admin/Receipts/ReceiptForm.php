<?php

namespace App\Livewire\Admin\Receipts;

use App\Enums\InvoicePaymentStatus;
use App\Helpers\Terbilang;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\SalesInvoice;
use App\Models\WorkshopSetting;
use App\Services\DocumentNumberService;
use App\Services\DocumentWorkflowService;
use DomainException;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Buat Customer Receipt (Kuitansi Pembayaran)')]
class ReceiptForm extends Component
{
    public string $form_number = '';
    public string $customer_id = '';
    public string $received_from = '';
    public string $payment_date = '';
    public string $cheque_date = '';
    public string $bank_account_id = '';
    public string $cheque_number = '';
    public string $cheque_amount = '0';
    public string $currency = 'IDR';
    public string $rate = '1';
    public string $memo = '';
    public string $regards_name = '';

    public bool $chequeEdited = false;
    public bool $memoEdited = false;

    /** @var array<int, array<string, mixed>> */
    public array $invoiceRows = [];

    public function mount(): void
    {
        $setting = WorkshopSetting::current();
        $this->form_number = app(DocumentNumberService::class)->previewNextCustomerReceiptNumber();
        $this->payment_date = now()->toDateString();
        $this->regards_name = (string) ($setting->name ?: 'CV. KURNIA MANDIRI SERVICE');

        $defaultBank = BankAccount::query()->where('is_active', true)->orderByDesc('is_default')->first();
        if ($defaultBank) {
            $this->bank_account_id = (string) $defaultBank->id;
        }

        $preselectedInvoiceId = request()->integer('invoice_id');
        if ($preselectedInvoiceId > 0) {
            $invoice = SalesInvoice::query()->with('customer')->find($preselectedInvoiceId);
            if ($invoice && (float) $invoice->owing_amount > 0) {
                $this->customer_id = (string) $invoice->customer_id;
                $this->received_from = (string) $invoice->customer->name;
                $this->loadCustomerInvoices($invoice->id);
            }
        }
    }

    public function updatedCustomerId(string $value): void
    {
        $this->chequeEdited = false;
        $this->memoEdited = false;

        if ($value === '') {
            $this->received_from = '';
            $this->invoiceRows = [];
            $this->cheque_amount = '0';
            $this->memo = '';

            return;
        }

        $customer = Customer::query()->find($value);
        if ($customer) {
            $this->received_from = $customer->name;
            $this->loadCustomerInvoices();
        }
    }

    public function updatedChequeAmount(): void
    {
        $this->chequeEdited = true;
    }

    public function updatedMemo(): void
    {
        $this->memoEdited = true;
    }

    public function updatedInvoiceRows(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        $index = (int) ($parts[0] ?? -1);
        $field = $parts[1] ?? '';

        if (! isset($this->invoiceRows[$index])) {
            return;
        }

        if ($field === 'selected') {
            if ((bool) $value) {
                if ((float) $this->invoiceRows[$index]['payment_amount'] <= 0) {
                    $this->invoiceRows[$index]['payment_amount'] = (string) $this->invoiceRows[$index]['owing_amount'];
                }
            } else {
                $this->invoiceRows[$index]['payment_amount'] = '0';
                $this->invoiceRows[$index]['discount_amount'] = '0';
            }
        }

        $this->syncAutoFields();
    }

    public function payFullRow(int $index): void
    {
        if (! isset($this->invoiceRows[$index])) {
            return;
        }

        $owing = (float) $this->invoiceRows[$index]['owing_amount'];
        $disc = max(0, (float) ($this->invoiceRows[$index]['discount_amount'] ?? 0));
        $this->invoiceRows[$index]['selected'] = true;
        $this->invoiceRows[$index]['payment_amount'] = (string) max(0, round($owing - $disc, 2));
        $this->syncAutoFields();
    }

    public function syncChequeToTotalPayment(): void
    {
        $this->chequeEdited = false;
        $this->syncAutoFields();
    }

    public function matchInvoiceNumber(): void
    {
        $firstSelected = collect($this->invoiceRows)->first(fn ($row) => ! empty($row['selected']));
        if ($firstSelected && ! empty($firstSelected['invoice_number'])) {
            $this->form_number = (string) $firstSelected['invoice_number'];
        }
    }

    private function loadCustomerInvoices(?int $precheckInvoiceId = null): void
    {
        $invoices = SalesInvoice::query()
            ->where('customer_id', $this->customer_id)
            ->whereIn('payment_status', [InvoicePaymentStatus::Unpaid->value, InvoicePaymentStatus::Partial->value])
            ->where('owing_amount', '>', 0)
            ->orderBy('invoice_date')
            ->orderBy('id')
            ->get();

        $this->invoiceRows = $invoices->map(function (SalesInvoice $inv) use ($precheckInvoiceId): array {
            $shouldSelect = $precheckInvoiceId !== null && (int) $inv->id === $precheckInvoiceId;

            return [
                'sales_invoice_id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'invoice_date' => $inv->invoice_date->format('d/m/Y'),
                'plate_number' => $inv->vehicle_plate_snapshot,
                'total_invoice' => (float) $inv->total_invoice,
                'owing_amount' => (float) $inv->owing_amount,
                'selected' => $shouldSelect,
                'payment_amount' => $shouldSelect ? (string) $inv->owing_amount : '0',
                'discount_amount' => '0',
            ];
        })->all();

        $this->syncAutoFields();
    }

    private function syncAutoFields(): void
    {
        $summary = $this->computeSummary();

        if (! $this->chequeEdited) {
            $this->cheque_amount = (string) $summary['total_payment'];
        }

        if (! $this->memoEdited) {
            $plates = collect($this->invoiceRows)
                ->filter(fn ($row) => ! empty($row['selected']) && ! empty($row['plate_number']))
                ->pluck('plate_number')
                ->unique()
                ->values()
                ->all();

            $this->memo = implode(', ', $plates);
        }
    }

    /**
     * @return array{total_owing: float, total_discount: float, total_payment: float, overpay: float, terbilang: string}
     */
    private function computeSummary(): array
    {
        $totalOwing = 0.0;
        $totalDiscount = 0.0;
        $totalPayment = 0.0;

        foreach ($this->invoiceRows as $row) {
            if (empty($row['selected'])) {
                continue;
            }
            $totalOwing += (float) $row['owing_amount'];
            $totalDiscount += max(0, (float) ($row['discount_amount'] ?? 0));
            $totalPayment += max(0, (float) ($row['payment_amount'] ?? 0));
        }

        $totalOwing = round($totalOwing, 2);
        $totalDiscount = round($totalDiscount, 2);
        $totalPayment = round($totalPayment, 2);
        $cheque = round((float) ($this->cheque_amount ?: 0), 2);
        $overpay = max(0, round($cheque - $totalPayment, 2));

        return [
            'total_owing' => $totalOwing,
            'total_discount' => $totalDiscount,
            'total_payment' => $totalPayment,
            'overpay' => $overpay,
            'terbilang' => Terbilang::convert($cheque > 0 ? $cheque : $totalPayment),
        ];
    }

    public function save(DocumentWorkflowService $workflow): void
    {
        $this->validate([
            'form_number' => ['required', 'string', 'max:50', Rule::unique('customer_receipts', 'form_number')],
            'customer_id' => ['required', 'exists:customers,id'],
            'received_from' => ['required', 'string', 'max:200'],
            'payment_date' => ['required', 'date'],
            'cheque_date' => ['nullable', 'date'],
            'bank_account_id' => ['required', 'exists:bank_accounts,id'],
            'cheque_amount' => ['required', 'numeric', 'min:0'],
            'rate' => ['required', 'numeric', 'gt:0'],
        ], [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'bank_account_id.required' => 'Bank penerima wajib dipilih.',
        ]);

        $allocations = collect($this->invoiceRows)
            ->filter(fn ($row) => ! empty($row['selected']))
            ->map(fn ($row) => [
                'sales_invoice_id' => (int) $row['sales_invoice_id'],
                'payment_amount' => (float) ($row['payment_amount'] ?? 0),
                'discount_amount' => (float) ($row['discount_amount'] ?? 0),
            ])
            ->values()
            ->all();

        try {
            $receipt = $workflow->createCustomerReceipt([
                'form_number' => $this->form_number,
                'customer_id' => $this->customer_id,
                'received_from' => $this->received_from,
                'payment_date' => $this->payment_date,
                'cheque_date' => $this->cheque_date ?: null,
                'bank_account_id' => $this->bank_account_id,
                'cheque_number' => $this->cheque_number ?: null,
                'cheque_amount' => $this->cheque_amount,
                'currency' => $this->currency,
                'rate' => $this->rate,
                'memo' => $this->memo ?: null,
                'regards_name' => $this->regards_name ?: null,
            ], $allocations, auth()->user());

            session()->flash('success', "Customer Receipt {$receipt->form_number} berhasil dicatat.");
            $this->redirectRoute('admin.receipts.show', $receipt);
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $banks = BankAccount::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('bank_name')->get();
        $summary = $this->computeSummary();

        return view('livewire.admin.receipts.receipt-form', [
            'customers' => $customers,
            'banks' => $banks,
            'summary' => $summary,
        ]);
    }
}
