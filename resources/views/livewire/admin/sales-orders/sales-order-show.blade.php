@use('App\Enums\SalesOrderStatus')
@use('App\Helpers\Terbilang')
<div class="space-y-6">
    {{-- Top Actions --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $salesOrder->so_number }}</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $salesOrder->status->badgeClass() }}">
                    {{ $salesOrder->status->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Estimasi &amp; Sales Order • Tanggal {{ $salesOrder->so_date->format('d/m/Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($salesOrder->canEdit())
                <a href="{{ route('admin.sales-orders.edit', $salesOrder) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Edit SO</a>
            @endif

            @if ($salesOrder->status === SalesOrderStatus::Draft)
                <button type="button" wire:click="changeStatus('pending_approval')" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold cursor-pointer">
                    Ajukan Persetujuan
                </button>
            @endif

            @if (in_array($salesOrder->status, [SalesOrderStatus::Draft, SalesOrderStatus::PendingApproval], true))
                <button type="button" wire:click="changeStatus('approved')" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                    Approve (SO)
                </button>
            @endif

            @if ($salesOrder->canConvertToJobWorkOrder())
                <button type="button" wire:click="convertToJobWorkOrder" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    Konversi ke Work Order (WO) &rarr;
                </button>
            @endif

            @if ($salesOrder->canConvertToWorkOrder())
                <button type="button" wire:click="convertToWorkOrder" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold shadow-xs cursor-pointer">
                    Konversi ke PKB &rarr;
                </button>
            @endif

            @if ($salesOrder->canConvertToInvoice() && ! $linkedPkb)
                <button type="button" wire:click="convertToInvoice" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Konversi Langsung ke Invoice &rarr;
                </button>
            @endif

            <a href="{{ route('admin.sales-orders.pdf', $salesOrder) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Cetak PDF
            </a>
            <a href="{{ route('admin.sales-orders.pdf', ['salesOrder' => $salesOrder, 'download' => 1]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Download PDF
            </a>

            @if ($salesOrder->canDelete())
                <button type="button" wire:click="deleteSalesOrder" wire:confirm="Hapus Estimasi / Sales Order {{ $salesOrder->so_number }}? Data akan dipindahkan ke arsip terhapus."
                    class="px-3.5 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                    Hapus SO
                </button>
            @endif
        </div>
    </div>

    <x-workflow-stepper
        current="so"
        :sales-order="$salesOrder"
        :job-work-order="$linkedWo"
        :work-order="$linkedPkb"
        :sales-invoice="$linkedInvoice"
    />

    {{-- Document Body --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs border-b border-slate-100 pb-5">
            <div>
                <div class="text-slate-400 font-semibold uppercase">Pelanggan</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $salesOrder->customer->name }}</div>
                <div class="text-slate-600 mt-0.5">{{ $salesOrder->customer->address ?: '-' }}</div>
            </div>
            <div>
                <div class="text-slate-400 font-semibold uppercase">Kendaraan &amp; ODO</div>
                <div class="font-mono text-sm font-bold text-indigo-700 mt-0.5">{{ $salesOrder->vehicle_plate_snapshot }}</div>
                <div class="text-slate-600">{{ $salesOrder->vehicle_description_snapshot }} • {{ number_format($salesOrder->odometer, 0, ',', '.') }} km</div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">PO / WO:</span> <strong class="text-slate-800">{{ $salesOrder->po_wo_number ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Terms:</span> <strong class="text-slate-800">{{ $salesOrder->terms ?: '-' }}</strong></div>
                <div><span class="text-slate-400">FOB / Ship Via:</span> <strong class="text-slate-800">{{ $salesOrder->fob ?: '-' }} / {{ $salesOrder->ship_via ?: '-' }}</strong></div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">Service Advisor:</span> <strong class="text-slate-800">{{ $salesOrder->serviceAdvisor?->name ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Order By:</span> <strong class="text-slate-800">{{ $salesOrder->order_by ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Ship Date:</span> <strong class="text-slate-800">{{ $salesOrder->ship_date?->format('d/m/Y') ?: '-' }}</strong></div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Kode</th>
                        <th class="px-3 py-2.5 text-left">Deskripsi Item</th>
                        <th class="px-3 py-2.5 text-right">Qty</th>
                        <th class="px-3 py-2.5 text-right">Unit Price</th>
                        <th class="px-3 py-2.5 text-right">Disc</th>
                        <th class="px-3 py-2.5 text-right">Tax</th>
                        <th class="px-3 py-2.5 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($salesOrder->items as $item)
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
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-4 border-t border-slate-100">
            <div class="lg:col-span-7 space-y-3">
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3 text-xs">
                    <span class="font-bold text-slate-600">Say:</span>
                    <span class="italic font-semibold text-slate-900 ml-1">{{ $salesOrder->terbilang }}</span>
                </div>
                @if ($salesOrder->notes)
                    <div class="text-xs text-slate-600"><strong>Catatan:</strong> {{ $salesOrder->notes }}</div>
                @endif
                <div class="grid grid-cols-2 gap-4 pt-4 text-xs text-center">
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="text-slate-400">Prepared By</div>
                        <div class="font-semibold text-slate-800 mt-6">{{ $salesOrder->prepared_by ?: '-' }}</div>
                    </div>
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="text-slate-400">Approved By</div>
                        <div class="font-semibold text-slate-800 mt-6">{{ $salesOrder->approved_by ?: '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Sub Total</span><span class="tabular-nums font-medium">{{ Terbilang::formatCurrency($salesOrder->subtotal) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Discount</span><span class="tabular-nums">- {{ Terbilang::formatCurrency($salesOrder->discount_amount) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Tax</span><span class="tabular-nums">{{ Terbilang::formatCurrency($salesOrder->tax_total) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Estimated Freight</span><span class="tabular-nums">{{ Terbilang::formatCurrency($salesOrder->estimated_freight) }}</span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-base text-slate-900">
                    <span>Total Order ({{ $salesOrder->currency }})</span>
                    <span class="text-indigo-700 tabular-nums">{{ Terbilang::formatCurrency($salesOrder->total_order) }}</span>
                </div>
            </div>
        </div>
    </div>

    <livewire:admin.billing-dossier-panel :sales-order-id="$salesOrder->id" />
</div>
