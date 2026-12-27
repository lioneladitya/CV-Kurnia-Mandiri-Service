<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">2. Perintah Kerja Bengkel (PKB)</h1>
            <p class="text-sm text-slate-500">Dokumen kerja mekanik tanpa nominal harga, lengkap dengan pencatatan Serial Number sparepart/ban/aki.</p>
        </div>
        <a href="{{ route('admin.work-orders.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition">
            + Buat PKB Manual
        </a>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. PKB, No. PO/WO, Nomor Polisi, atau Nama Pelanggan..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-slate-50/70 hover:bg-slate-100 text-xs font-semibold text-slate-700 whitespace-nowrap cursor-pointer select-none">
            <input type="checkbox" wire:model.live="withSignature" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <span>PDF dgn TTD &amp; Cap</span>
        </label>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">No. PKB &amp; Tgl</th>
                        <th class="px-4 py-3 text-left">Sumber SO</th>
                        <th class="px-4 py-3 text-left">Pelanggan</th>
                        <th class="px-4 py-3 text-left">Unit / ODO</th>
                        <th class="px-4 py-3 text-left">No. PO / WO</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($workOrders as $pkb)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.work-orders.show', $pkb) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $pkb->pkb_number }}</a>
                                <div class="text-xs text-slate-400">{{ $pkb->job_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono">
                                @if ($pkb->salesOrder)
                                    <a href="{{ route('admin.sales-orders.show', $pkb->salesOrder) }}" class="text-slate-700 hover:underline">{{ $pkb->salesOrder->so_number }}</a>
                                @else
                                    <span class="text-slate-400">Manual</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $pkb->customer?->name }}</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $pkb->vehicle_plate_snapshot }}</div>
                                <div class="text-xs text-slate-500">{{ number_format($pkb->odometer, 0, ',', '.') }} km</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $pkb->po_wo_number ?: '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $pkb->status->badgeClass() }}">{{ $pkb->status->label() }}</span>
                                @if ($pkb->salesInvoice)
                                    <div class="mt-1">
                                        <a href="{{ route('admin.invoices.show', $pkb->salesInvoice) }}" class="text-[11px] font-mono text-indigo-600 hover:underline">{{ $pkb->salesInvoice->invoice_number }}</a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.work-orders.show', $pkb) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.work-orders.pdf', ['workOrder' => $pkb, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                @if ($pkb->canConvertToInvoice())
                                    <button type="button" wire:click="convertToInvoice({{ $pkb->id }})" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 cursor-pointer">&rarr; Invoice</button>
                                @endif
                                @if ($pkb->salesInvoice === null)
                                    <button type="button" wire:click="delete({{ $pkb->id }})" wire:confirm="Hapus PKB {{ $pkb->pkb_number }}? Data akan dipindahkan ke arsip terhapus." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                                @else
                                    <button type="button" disabled title="Tidak dapat dihapus karena sudah dikonversi menjadi Sales Invoice" class="text-xs font-medium text-slate-300 cursor-not-allowed">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada Perintah Kerja Bengkel (PKB).</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $workOrders->links() }}</div>
    </div>
</div>
