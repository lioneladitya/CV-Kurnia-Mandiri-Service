@use('App\Enums\JobWorkOrderStatus')
@use('App\Helpers\Terbilang')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 font-mono">{{ $jobWorkOrder->wo_number }}</h1>
                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $jobWorkOrder->status->badgeClass() }}">
                    {{ $jobWorkOrder->status->label() }}
                </span>
                <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-slate-100 text-slate-700">{{ $jobWorkOrder->wo_category }}</span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">
                Work Order • Request Date: {{ $jobWorkOrder->request_date->format('d/m/Y') }}
                @if ($jobWorkOrder->estimated_completion_date)
                    • Est. Selesai: {{ $jobWorkOrder->estimated_completion_date->format('d/m/Y') }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($jobWorkOrder->canEdit())
                <a href="{{ route('admin.wo.edit', $jobWorkOrder) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Edit WO</a>
            @endif

            @if ($jobWorkOrder->status === JobWorkOrderStatus::Draft)
                <button type="button" wire:click="changeStatus('approved')" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                    Approve (WO)
                </button>
            @endif

            @if ($jobWorkOrder->canConvertToSalesOrder())
                <button type="button" wire:click="convertToSalesOrder" class="px-3.5 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold cursor-pointer">
                    Konversi ke Estimasi &amp; SO &rarr;
                </button>
            @endif

            @if ($jobWorkOrder->canConvertToWorkOrder())
                <button type="button" wire:click="convertToWorkOrder" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                    Konversi ke Tahap Berikutnya (PKB) &rarr;
                </button>
            @endif

            @if ($jobWorkOrder->canConvertToInvoice() && ! $linkedPkb)
                <button type="button" wire:click="convertToInvoice" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Konversi Langsung ke Invoice &rarr;
                </button>
            @endif

            <a href="{{ route('admin.wo.pdf', $jobWorkOrder) }}" target="_blank" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Cetak PDF WO
            </a>
            <a href="{{ route('admin.wo.pdf', ['jobWorkOrder' => $jobWorkOrder, 'download' => 1]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-semibold">
                Download PDF WO
            </a>

            @if ($jobWorkOrder->canDelete())
                <button type="button" wire:click="deleteWorkOrder" wire:confirm="Hapus Work Order {{ $jobWorkOrder->wo_number }}? Data akan dipindahkan ke arsip terhapus."
                    class="px-3.5 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                    Hapus WO
                </button>
            @endif
        </div>
    </div>

    <x-workflow-stepper
        current="wo"
        :sales-order="$jobWorkOrder->salesOrder"
        :job-work-order="$jobWorkOrder"
        :work-order="$linkedPkb"
        :sales-invoice="$linkedInvoice"
    />

    {{-- Detail Work Order --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-6 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 text-xs border-b border-slate-100 pb-5">
            <div class="space-y-1">
                <div class="text-slate-400 font-semibold uppercase">Pelanggan &amp; End User</div>
                <div class="text-sm font-bold text-slate-900">{{ $jobWorkOrder->customer->name }}</div>
                @if ($jobWorkOrder->vehicle->end_user_client)
                    <div><span class="text-slate-400">Client:</span> <strong>{{ $jobWorkOrder->vehicle->end_user_client }}</strong></div>
                @endif
                @if ($jobWorkOrder->vehicle->driver_name)
                    <div><span class="text-slate-400">Driver:</span> {{ $jobWorkOrder->vehicle->driver_name }} ({{ $jobWorkOrder->vehicle->driver_phone ?: '-' }})</div>
                @endif
            </div>

            <div class="space-y-1">
                <div class="text-slate-400 font-semibold uppercase">Identitas Kendaraan</div>
                <div class="font-mono text-sm font-bold text-indigo-700">{{ $jobWorkOrder->vehicle_plate_snapshot }}</div>
                <div class="text-slate-700">{{ $jobWorkOrder->vehicle->brand }} {{ $jobWorkOrder->vehicle->model }} ({{ $jobWorkOrder->vehicle->year ?: '-' }} / {{ $jobWorkOrder->vehicle->color ?: '-' }})</div>
                <div class="font-mono text-slate-600">Chassis: {{ $jobWorkOrder->vehicle->chassis_number ?: '-' }}</div>
                <div class="font-mono text-slate-600">Machine: {{ $jobWorkOrder->vehicle->engine_number ?: '-' }}</div>
                <div class="font-semibold text-slate-800">Settled Km: {{ number_format($jobWorkOrder->settled_km, 0, ',', '.') }} km</div>
            </div>

            <div class="space-y-1">
                <div class="text-slate-400 font-semibold uppercase">Vendor Pelaksana</div>
                <div class="font-bold text-slate-900">{{ $jobWorkOrder->vendor_name }}</div>
                <div>CP: {{ $jobWorkOrder->vendor_cp_name }} ({{ $jobWorkOrder->vendor_cp_phone }})</div>
                <div class="text-slate-600">{{ $jobWorkOrder->vendor_address }}</div>
                <div class="pt-1"><span class="text-slate-400">Remark:</span> {{ $jobWorkOrder->remark ?: '-' }}</div>
            </div>
        </div>

        {{-- Service Table --}}
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Service / Jasa</h3>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left w-10">No</th>
                        <th class="px-3 py-2 text-left">Service / Pekerjaan</th>
                        <th class="px-3 py-2 text-right">Cost</th>
                        <th class="px-3 py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jobWorkOrder->items->where('item_type', 'jasa')->values() as $idx => $item)
                        <tr>
                            <td class="px-3 py-2 text-xs text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2 text-slate-900">[{{ $item->item_code }}] {{ $item->item_description }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ Terbilang::formatCurrency($item->unit_price) }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-3 text-xs text-slate-400 text-center">Tidak ada item jasa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Sparepart Table --}}
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Sparepart</h3>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left w-10">No</th>
                        <th class="px-3 py-2 text-left">Sparepart</th>
                        <th class="px-3 py-2 text-center">Supplied By</th>
                        <th class="px-3 py-2 text-right">Qty</th>
                        <th class="px-3 py-2 text-right">Cost</th>
                        <th class="px-3 py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jobWorkOrder->items->where('item_type', '!=', 'jasa')->values() as $idx => $item)
                        <tr>
                            <td class="px-3 py-2 text-xs text-slate-500">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2 text-slate-900">
                                <span>{{ $item->item_description }}</span>
                                @if ($item->item_type === 'sparepart_external')
                                    <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border bg-orange-100 text-orange-800 border-orange-200">Sparepart External</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-center text-xs font-semibold">{{ $item->supplied_by }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ Terbilang::formatCurrency($item->unit_price) }}</td>
                            <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-3 text-xs text-slate-400 text-center">Tidak ada item sparepart.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-3 border-t border-slate-100">
            <div class="lg:col-span-7 text-xs text-slate-600 whitespace-pre-line bg-slate-50 border border-slate-200 rounded-lg p-3">
                <strong>Notes:</strong>
                {{ "\n" . $jobWorkOrder->notes }}
            </div>
            <div class="lg:col-span-5 bg-slate-50 rounded-xl p-4 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Total Service</span><span class="tabular-nums">{{ Terbilang::formatCurrency($jobWorkOrder->service_total) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Total Sparepart</span><span class="tabular-nums">{{ Terbilang::formatCurrency($jobWorkOrder->sparepart_total) }}</span></div>
                <div class="pt-2 border-t border-slate-200 flex justify-between font-bold text-base text-slate-900">
                    <span>Grand Total WO</span>
                    <span class="text-indigo-700 tabular-nums">{{ Terbilang::formatCurrency($jobWorkOrder->grand_total) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Arsip Lampiran, Checklist Kelengkapan Tagihan & Surat Pernyataan Rekening --}}
    <livewire:admin.billing-dossier-panel :job-work-order-id="$jobWorkOrder->id" />
</div>
