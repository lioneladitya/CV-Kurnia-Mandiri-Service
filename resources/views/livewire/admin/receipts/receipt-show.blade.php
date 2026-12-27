@use('App\Helpers\Terbilang')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $customerReceipt->form_number }}</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $customerReceipt->payment_status->badgeClass() }}">
                    {{ $customerReceipt->payment_status->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Customer Receipt (Kuitansi Pembayaran) • Tanggal {{ $customerReceipt->payment_date->format('d/m/Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($customerReceipt->isPending())
                <button type="button" wire:click="markAsPaid"
                    class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    Tandai Terbayar Lunas
                </button>
            @else
                <button type="button" wire:click="markAsPending" wire:confirm="Kembalikan kwitansi ini ke status Proses Pembayaran? Saldo faktur terkait akan kembali menjadi belum lunas."
                    class="px-3.5 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold cursor-pointer">
                    Kembalikan ke Proses
                </button>
            @endif
            <button type="button" wire:click="cancelReceipt" wire:confirm="Batalkan kuitansi ini? Saldo tagihan pada faktur terkait akan dikembalikan."
                class="px-3.5 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                Batalkan / Hapus Kuitansi
            </button>
            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" wire:model.live="withSignature" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Sertakan TTD &amp; Cap</span>
            </label>
            <a href="{{ route('admin.receipts.pdf', ['customerReceipt' => $customerReceipt, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Cetak PDF
            </a>
            <a href="{{ route('admin.receipts.pdf', ['customerReceipt' => $customerReceipt, 'download' => 1, 'with_signature' => $withSignature ? 1 : null]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Download PDF
            </a>
        </div>
    </div>

    <x-workflow-stepper
        current="receipt"
        :sales-order="$firstInvoice?->salesOrder"
        :work-order="$firstInvoice?->workOrder"
        :sales-invoice="$firstInvoice"
        :receipt="$customerReceipt"
    />

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs border-b border-slate-100 pb-5">
            <div>
                <div class="text-slate-400 font-semibold uppercase">Received From</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $customerReceipt->received_from }}</div>
                <div class="text-slate-500">{{ $customerReceipt->customer->address ?: '-' }}</div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">Payment Date:</span> <strong>{{ $customerReceipt->payment_date->format('d/m/Y') }}</strong></div>
                <div><span class="text-slate-400">Cheque Date:</span> <strong>{{ $customerReceipt->cheque_date?->format('d/m/Y') ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Cheque No.:</span> <strong>{{ $customerReceipt->cheque_number ?: '-' }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">Bank Penerima:</span> <strong>{{ $customerReceipt->bankAccount?->display_label }}</strong></div>
                <div><span class="text-slate-400">Currency / Rate:</span> <strong>{{ $customerReceipt->currency }} / {{ number_format($customerReceipt->rate, 0) }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">Cheque Amount:</span> <strong class="text-emerald-700">{{ Terbilang::formatCurrency($customerReceipt->cheque_amount) }}</strong></div>
                <div><span class="text-slate-400">Memo (Nopol):</span> <strong class="font-mono">{{ $customerReceipt->memo ?: '-' }}</strong></div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Invoice No.</th>
                        <th class="px-3 py-2.5 text-left">Date</th>
                        <th class="px-3 py-2.5 text-right">Amount</th>
                        <th class="px-3 py-2.5 text-right">Owing Sebelum</th>
                        <th class="px-3 py-2.5 text-right">Payment Amount</th>
                        <th class="px-3 py-2.5 text-right">Total Disc</th>
                        <th class="px-3 py-2.5 text-right">Owing (Sisa Akhir)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($customerReceipt->items as $item)
                        <tr>
                            <td class="px-3 py-2.5 font-mono text-xs font-bold">
                                <a href="{{ route('admin.invoices.show', $item->sales_invoice_id) }}" class="text-indigo-600 hover:underline">{{ $item->invoice_number_snapshot }}</a>
                            </td>
                            <td class="px-3 py-2.5 text-xs">{{ $item->invoice_date_snapshot->format('d/m/Y') }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Terbilang::formatCurrency($item->invoice_amount) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Terbilang::formatCurrency($item->owing_before) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-emerald-700 tabular-nums">{{ Terbilang::formatCurrency($item->payment_amount) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Terbilang::formatCurrency($item->discount_amount) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->owing_after) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-4 border-t border-slate-100">
            <div class="lg:col-span-7 space-y-4">
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs">
                    <span class="font-bold text-emerald-700">Say:</span>
                    <span class="italic font-semibold text-emerald-950 ml-1">{{ $customerReceipt->terbilang_rupiah }}</span>
                </div>
                <div class="border border-slate-200 rounded-lg p-4 w-56 text-center text-xs">
                    <div class="text-slate-400">Regards,</div>
                    <div class="font-bold text-slate-900 mt-8">{{ $customerReceipt->regards_name ?: 'CV. KURNIA MANDIRI SERVICE' }}</div>
                </div>
            </div>
            <div class="lg:col-span-5 bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Total Owing</span><span class="tabular-nums">{{ Terbilang::formatCurrency($customerReceipt->total_owing) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Total Discount</span><span class="tabular-nums">{{ Terbilang::formatCurrency($customerReceipt->total_discount) }}</span></div>
                <div class="flex justify-between font-bold text-base text-emerald-700"><span>Total Payment</span><span class="tabular-nums">{{ Terbilang::formatCurrency($customerReceipt->total_payment) }}</span></div>
                <div class="flex justify-between text-xs text-slate-500"><span>Overpay</span><span class="tabular-nums">{{ Terbilang::formatCurrency($customerReceipt->overpay) }}</span></div>
            </div>
        </div>
    </div>
</div>
