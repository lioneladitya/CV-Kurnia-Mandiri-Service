@use('App\Helpers\Terbilang')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $salesInvoice->invoice_number }}</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $salesInvoice->payment_status->badgeClass() }}">
                    {{ $salesInvoice->payment_status->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Sales Invoice • Tanggal {{ $salesInvoice->invoice_date->format('d/m/Y') }}
                • Jatuh Tempo {{ $salesInvoice->due_date?->format('d/m/Y') ?: '-' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($salesInvoice->canEdit())
                <a href="{{ route('admin.invoices.edit', $salesInvoice) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Edit Invoice</a>
            @endif

            @if ((float) $salesInvoice->owing_amount > 0)
                <a href="{{ route('admin.receipts.create', ['invoice_id' => $salesInvoice->id]) }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs">
                    Konversi ke Tahap Berikutnya (Terima Pembayaran / Kuitansi) &rarr;
                </a>
            @endif

            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" wire:model.live="withSignature" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Sertakan TTD &amp; Cap</span>
            </label>
            <a href="{{ route('admin.invoices.pdf', ['salesInvoice' => $salesInvoice, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Cetak PDF
            </a>
            <a href="{{ route('admin.invoices.pdf', ['salesInvoice' => $salesInvoice, 'download' => 1, 'with_signature' => $withSignature ? 1 : null]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Download PDF
            </a>

            @if ($salesInvoice->canDelete())
                <button type="button" wire:click="deleteInvoice" wire:confirm="Hapus Sales Invoice {{ $salesInvoice->invoice_number }}? Data akan dipindahkan ke arsip terhapus."
                    class="px-3.5 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                    Hapus Invoice
                </button>
            @endif
        </div>
    </div>

    <x-workflow-stepper
        current="invoice"
        :sales-order="$salesInvoice->salesOrder"
        :work-order="$salesInvoice->workOrder"
        :sales-invoice="$salesInvoice"
        :receipt="$salesInvoice->receiptItems->first()?->customerReceipt"
    />

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs border-b border-slate-100 pb-5">
            <div>
                <div class="text-slate-400 font-semibold uppercase">Bill To</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $salesInvoice->customer->name }}</div>
                <div class="text-slate-600 whitespace-pre-line mt-0.5">{{ $salesInvoice->bill_to ?: '-' }}</div>
            </div>
            <div>
                <div class="text-slate-400 font-semibold uppercase">Kendaraan &amp; ODO</div>
                <div class="font-mono text-sm font-bold text-indigo-700 mt-0.5">{{ $salesInvoice->vehicle_plate_snapshot }}</div>
                <div class="text-slate-600">{{ $salesInvoice->vehicle_description_snapshot }}</div>
                <div class="font-semibold text-slate-700">ODO: {{ number_format($salesInvoice->odometer, 0, ',', '.') }} km</div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">PO / WO No.:</span> <strong>{{ $salesInvoice->po_wo_number ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Terms:</span> <strong>{{ $salesInvoice->terms ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Currency:</span> <strong>{{ $salesInvoice->currency }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">FOB / Ship Via:</span> <strong>{{ $salesInvoice->fob ?: '-' }} / {{ $salesInvoice->ship_via ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Ship Date:</span> <strong>{{ $salesInvoice->ship_date?->format('d/m/Y') ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Ref. PKB / SO:</span> <strong class="font-mono">{{ $salesInvoice->workOrder?->pkb_number ?: '-' }} / {{ $salesInvoice->salesOrder?->so_number ?: '-' }}</strong></div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Item</th>
                        <th class="px-3 py-2.5 text-left">Item Description</th>
                        <th class="px-3 py-2.5 text-right">Qty</th>
                        <th class="px-3 py-2.5 text-right">Unit Price</th>
                        <th class="px-3 py-2.5 text-right">Disc</th>
                        <th class="px-3 py-2.5 text-right">Tax</th>
                        <th class="px-3 py-2.5 text-left">Serial Number</th>
                        <th class="px-3 py-2.5 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($salesInvoice->items as $item)
                        <tr>
                            <td class="px-3 py-2.5 font-mono text-xs text-slate-700">{{ $item->item_code }}</td>
                            <td class="px-3 py-2.5 text-slate-900">
                                <span>{{ $item->item_description }}</span>
                                @if ($item->item_type === 'sparepart_external')
                                    <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-orange-100 text-orange-800 border-orange-200">Sparepart External</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Terbilang::formatCurrency($item->unit_price) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ Terbilang::formatCurrency($item->discount_amount) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ number_format($item->tax_percent, 0) }}%</td>
                            <td class="px-3 py-2.5 font-mono text-xs text-indigo-700">{{ $item->serial_number ?: '-' }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-4 border-t border-slate-100">
            <div class="lg:col-span-7 space-y-4">
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3 text-xs">
                    <span class="font-bold text-slate-600">Say:</span>
                    <span class="italic font-semibold text-slate-900 ml-1">{{ $salesInvoice->terbilang }}</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs text-center">
                    <div class="border border-slate-200 rounded-lg p-3"><div class="text-slate-400">Prepared By</div><div class="font-semibold mt-5">{{ $salesInvoice->prepared_by ?: '-' }}</div></div>
                    <div class="border border-slate-200 rounded-lg p-3"><div class="text-slate-400">Approved By</div><div class="font-semibold mt-5">{{ $salesInvoice->approved_by ?: '-' }}</div></div>
                    <div class="border border-slate-200 rounded-lg p-3"><div class="text-slate-400">Shipped By</div><div class="font-semibold mt-5">{{ $salesInvoice->shipped_by ?: '-' }}</div></div>
                    <div class="border border-slate-200 rounded-lg p-3"><div class="text-slate-400">Received By</div><div class="font-semibold mt-5">{{ $salesInvoice->received_by ?: '-' }}</div></div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Sub Total</span><span class="tabular-nums">{{ Terbilang::formatCurrency($salesInvoice->subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Discount</span><span class="tabular-nums">- {{ Terbilang::formatCurrency($salesInvoice->discount_amount) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Tax</span><span class="tabular-nums">{{ Terbilang::formatCurrency($salesInvoice->tax_total) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Freight</span><span class="tabular-nums">{{ Terbilang::formatCurrency($salesInvoice->freight) }}</span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-base text-slate-900">
                    <span>Total Invoice</span>
                    <span class="tabular-nums">{{ Terbilang::formatCurrency($salesInvoice->total_invoice) }}</span>
                </div>
                <div class="flex justify-between text-xs text-emerald-700 font-semibold">
                    <span>Telah Dibayar (+ Diskon Pelunasan)</span>
                    <span class="tabular-nums">{{ Terbilang::formatCurrency((float) $salesInvoice->paid_amount + (float) $salesInvoice->discount_settled) }}</span>
                </div>
                <div class="flex justify-between text-sm font-bold {{ (float) $salesInvoice->owing_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                    <span>Sisa Tagihan (Owing)</span>
                    <span class="tabular-nums">{{ Terbilang::formatCurrency($salesInvoice->owing_amount) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Kuitansi Pembayaran --}}
    @if ($salesInvoice->receiptItems->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Riwayat Pembayaran (Customer Receipt)</div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-2.5 text-left whitespace-nowrap">Form No.</th>
                            <th class="px-4 py-2.5 text-left whitespace-nowrap">Tgl Bayar</th>
                            <th class="px-4 py-2.5 text-left whitespace-nowrap">Bank Penerima</th>
                            <th class="px-4 py-2.5 text-center whitespace-nowrap">Status</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Pembayaran</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap">Diskon</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($salesInvoice->receiptItems as $ritem)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs font-bold whitespace-nowrap">
                                    <a href="{{ route('admin.receipts.show', $ritem->customerReceipt) }}" class="text-indigo-600 hover:underline">{{ $ritem->customerReceipt->form_number }}</a>
                                </td>
                                <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ $ritem->customerReceipt->payment_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ $ritem->customerReceipt->bankAccount?->bank_name }}</td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full border {{ $ritem->customerReceipt->payment_status->badgeClass() }}">
                                        {{ $ritem->customerReceipt->payment_status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-emerald-700 tabular-nums whitespace-nowrap">{{ Terbilang::formatCurrency($ritem->payment_amount) }}</td>
                                <td class="px-4 py-2.5 text-right text-slate-600 tabular-nums whitespace-nowrap">{{ Terbilang::formatCurrency($ritem->discount_amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
