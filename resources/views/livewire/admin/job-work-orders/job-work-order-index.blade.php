@use('App\Helpers\Terbilang')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">2. Work Order (WO)</h1>
            <p class="text-sm text-slate-500">Buat atau import PDF Work Order, kelola Service &amp; Sparepart, arsip lampiran berstempel, dan checklist penagihan.</p>
        </div>
        <a href="{{ route('admin.wo.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition">
            + Buat / Import Work Order
        </a>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. WO, Nomor Polisi, Keluhan/Remark, atau Pelanggan..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="billingFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Kelengkapan Berkas</option>
            <option value="ready">Berkas Siap Tagih</option>
            <option value="incomplete">Berkas Belum Lengkap</option>
        </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">WO Number &amp; Tgl</th>
                        <th class="px-4 py-3 text-left">Pelanggan &amp; Unit</th>
                        <th class="px-4 py-3 text-left">Remark / Keluhan</th>
                        <th class="px-4 py-3 text-right">Total WO</th>
                        <th class="px-4 py-3 text-center">Checklist Berkas</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($workOrders as $wo)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.wo.show', $wo) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $wo->wo_number }}</a>
                                <div class="text-xs text-slate-400">{{ $wo->request_date->format('d/m/Y') }} • {{ $wo->wo_category }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $wo->customer?->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $wo->vehicle_plate_snapshot }} • {{ number_format($wo->settled_km, 0, ',', '.') }} km</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-xs truncate">{{ $wo->remark ?: '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($wo->grand_total) }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($wo->isBillingReady())
                                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Siap Tagih ({{ $wo->checklistCompletedCount() }}/5)
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $wo->checklistCompletedCount() }}/5 Berkas
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $wo->status->badgeClass() }}">{{ $wo->status->label() }}</span>
                                @if ($wo->activeWorkOrder)
                                    <div class="mt-1">
                                        <a href="{{ route('admin.work-orders.show', $wo->activeWorkOrder) }}" class="text-[11px] font-mono text-emerald-700 hover:underline">{{ $wo->activeWorkOrder->pkb_number }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.wo.show', $wo) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.wo.pdf', $wo) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                @if ($wo->canConvertToWorkOrder())
                                    <button type="button" wire:click="approveAndConvertToPkb({{ $wo->id }})" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 cursor-pointer">&rarr; PKB</button>
                                @endif
                                @if ($wo->work_orders_count === 0 && $wo->sales_invoices_count === 0)
                                    <button type="button" wire:click="delete({{ $wo->id }})" wire:confirm="Hapus Work Order {{ $wo->wo_number }}? Data akan dipindahkan ke arsip terhapus." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                                @else
                                    <button type="button" disabled title="Tidak dapat dihapus karena sudah memiliki PKB atau Invoice turunan" class="text-xs font-medium text-slate-300 cursor-not-allowed">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada Work Order (WO).</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $workOrders->links() }}</div>
    </div>
</div>
