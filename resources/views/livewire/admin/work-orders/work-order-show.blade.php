@use('App\Enums\WorkOrderStatus')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $workOrder->pkb_number }}</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $workOrder->status->badgeClass() }}">
                    {{ $workOrder->status->label() }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Perintah Kerja Bengkel (PKB) • Job Date: {{ $workOrder->job_date->format('d/m/Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($workOrder->canEdit())
                <a href="{{ route('admin.work-orders.edit', $workOrder) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                    Edit / Input Serial Number
                </a>
            @endif

            @if ($workOrder->status === WorkOrderStatus::Open)
                <button type="button" wire:click="changeStatus('in_progress')" class="px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold cursor-pointer">
                    Mulai Pengerjaan
                </button>
            @endif

            @if (in_array($workOrder->status, [WorkOrderStatus::Open, WorkOrderStatus::InProgress], true))
                <button type="button" wire:click="changeStatus('completed')" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                    Tandai Selesai
                </button>
            @endif

            @if ($workOrder->canConvertToInvoice())
                <button type="button" wire:click="convertToInvoice" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    Konversi ke Tahap Berikutnya (Sales Invoice) &rarr;
                </button>
            @endif

            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                <input type="checkbox" wire:model.live="withSignature" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Sertakan TTD &amp; Cap</span>
            </label>
            <a href="{{ route('admin.work-orders.pdf', ['workOrder' => $workOrder, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Cetak PDF
            </a>
            <a href="{{ route('admin.work-orders.pdf', ['workOrder' => $workOrder, 'download' => 1, 'with_signature' => $withSignature ? 1 : null]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Download PDF
            </a>

            @if ($workOrder->canDelete())
                <button type="button" wire:click="deletePkb" wire:confirm="Hapus PKB {{ $workOrder->pkb_number }}? Data akan dipindahkan ke arsip terhapus."
                    class="px-3.5 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                    Hapus PKB
                </button>
            @endif
        </div>
    </div>

    <x-workflow-stepper
        current="pkb"
        :sales-order="$workOrder->salesOrder"
        :work-order="$workOrder"
        :sales-invoice="$workOrder->salesInvoice"
    />

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs border-b border-slate-100 pb-5">
            <div>
                <div class="text-slate-400 font-semibold uppercase">Bill To</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $workOrder->customer->name }}</div>
                <div class="text-slate-600 whitespace-pre-line mt-0.5">{{ $workOrder->bill_to ?: '-' }}</div>
            </div>
            <div>
                <div class="text-slate-400 font-semibold uppercase">Ship To</div>
                <div class="text-slate-700 mt-0.5 whitespace-pre-line">{{ $workOrder->ship_to ?: '-' }}</div>
                <div class="mt-1"><span class="text-slate-400">Ship Via:</span> <strong>{{ $workOrder->ship_via ?: '-' }}</strong></div>
            </div>
            <div>
                <div class="text-slate-400 font-semibold uppercase">Kendaraan &amp; ODO</div>
                <div class="font-mono text-sm font-bold text-indigo-700 mt-0.5">{{ $workOrder->vehicle_plate_snapshot }}</div>
                <div class="text-slate-600">{{ $workOrder->vehicle_description_snapshot }}</div>
                <div class="text-slate-700 font-semibold">ODO: {{ number_format($workOrder->odometer, 0, ',', '.') }} km</div>
            </div>
            <div class="space-y-1">
                <div><span class="text-slate-400">No. PO / WO:</span> <strong class="text-slate-800">{{ $workOrder->po_wo_number ?: '-' }}</strong></div>
                <div><span class="text-slate-400">Sumber SO:</span> <strong class="font-mono text-slate-800">{{ $workOrder->salesOrder?->so_number ?: 'Manual' }}</strong></div>
                <div><span class="text-slate-400">Service Advisor:</span> <strong class="text-slate-800">{{ $workOrder->serviceAdvisor?->name ?: '-' }}</strong></div>
            </div>
        </div>

        {{-- Tabel Item TANPA HARGA --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 text-left w-12">No.</th>
                        <th class="px-3 py-2.5 text-left">Kode Item</th>
                        <th class="px-3 py-2.5 text-left">Deskripsi Pekerjaan / Sparepart</th>
                        <th class="px-3 py-2.5 text-right">Qty</th>
                        <th class="px-3 py-2.5 text-left">Serial Number</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($workOrder->items as $idx => $item)
                        <tr>
                            <td class="px-3 py-2.5 text-xs text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 font-mono text-xs font-semibold text-slate-700">{{ $item->item_code }}</td>
                            <td class="px-3 py-2.5 text-slate-900">{{ $item->item_description }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }} {{ $item->unit }}</td>
                            <td class="px-3 py-2.5">
                                @if ($item->serial_number)
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono text-xs font-semibold text-indigo-800">{{ $item->serial_number }}</span>
                                @elseif ($item->catalogItem?->requires_serial_number)
                                    <span class="text-xs text-amber-600 italic">Belum diinput</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($workOrder->mechanic_notes)
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3 text-xs text-slate-700">
                <strong>Catatan Mekanik:</strong> {{ $workOrder->mechanic_notes }}
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 pt-4 border-t border-slate-100 text-xs text-center">
            <div class="border border-slate-200 rounded-lg p-3">
                <div class="text-slate-400">Prepared By</div>
                <div class="font-semibold text-slate-800 mt-6">{{ $workOrder->prepared_by ?: '-' }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-3">
                <div class="text-slate-400">Approved By</div>
                <div class="font-semibold text-slate-800 mt-6">{{ $workOrder->approved_by ?: '-' }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-3">
                <div class="text-slate-400">Shipped By</div>
                <div class="font-semibold text-slate-800 mt-6">{{ $workOrder->shipped_by ?: '-' }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-3">
                <div class="text-slate-400">Received By</div>
                <div class="font-semibold text-slate-800 mt-6">{{ $workOrder->received_by ?: '-' }}</div>
            </div>
        </div>
    </div>
</div>
