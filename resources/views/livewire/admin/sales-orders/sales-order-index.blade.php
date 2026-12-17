@use('App\Helpers\Terbilang')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">1. Estimasi &amp; Sales Order (SO)</h1>
            <p class="text-sm text-slate-500">Tahap awal administrasi: buat estimasi biaya, setujui SO, lalu konversi otomatis ke PKB.</p>
        </div>
        <a href="{{ route('admin.sales-orders.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition">
            + Buat Estimasi / SO Baru
        </a>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. SO, No. PO/WO, Nomor Polisi, atau Nama Pelanggan..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">No. SO &amp; Tgl</th>
                        <th class="px-4 py-3 text-left">Pelanggan</th>
                        <th class="px-4 py-3 text-left">Unit / ODO</th>
                        <th class="px-4 py-3 text-left">No. PO / WO</th>
                        <th class="px-4 py-3 text-right">Total Order</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $so)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.sales-orders.show', $so) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $so->so_number }}</a>
                                <div class="text-xs text-slate-400">{{ $so->so_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $so->customer?->name }}</div>
                                <div class="text-xs text-slate-500">SA: {{ $so->serviceAdvisor?->name ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $so->vehicle_plate_snapshot }}</div>
                                <div class="text-xs text-slate-500">{{ number_format($so->odometer, 0, ',', '.') }} km</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $so->po_wo_number ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($so->total_order) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $so->status->badgeClass() }}">{{ $so->status->label() }}</span>
                                @if ($so->activeWorkOrder)
                                    <div class="mt-1">
                                        <a href="{{ route('admin.work-orders.show', $so->activeWorkOrder) }}" class="text-[11px] font-mono text-emerald-700 hover:underline">{{ $so->activeWorkOrder->pkb_number }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.sales-orders.show', $so) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.sales-orders.pdf', $so) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                @if ($so->canConvertToWorkOrder())
                                    <button type="button" wire:click="approveAndConvertToPkb({{ $so->id }})" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 cursor-pointer">&rarr; PKB</button>
                                @endif
                                @if ($so->job_work_orders_count === 0 && $so->work_orders_count === 0 && $so->sales_invoices_count === 0)
                                    <button type="button" wire:click="delete({{ $so->id }})" wire:confirm="Hapus Estimasi / Sales Order {{ $so->so_number }}? Data akan dipindahkan ke arsip terhapus." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                                @else
                                    <button type="button" disabled title="Tidak dapat dihapus karena sudah memiliki WO, PKB, atau Invoice turunan" class="text-xs font-medium text-slate-300 cursor-not-allowed">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada Estimasi / Sales Order.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $orders->links() }}</div>
    </div>
</div>
