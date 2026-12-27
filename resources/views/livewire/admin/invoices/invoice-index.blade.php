@use('App\Helpers\Terbilang')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">3. Sales Invoice (Faktur Penjualan)</h1>
            <p class="text-sm text-slate-500">Faktur penagihan resmi membawa harga dari SO dan Serial Number dari PKB.</p>
        </div>
        <a href="{{ route('admin.invoices.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition">
            + Buat Invoice Baru
        </a>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. Invoice, No. PO/WO, Nomor Polisi, atau Pelanggan..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status Pembayaran</option>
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
                        <th class="px-4 py-3 text-left">No. Invoice &amp; Tgl</th>
                        <th class="px-4 py-3 text-left">Pelanggan</th>
                        <th class="px-4 py-3 text-left">Unit / PO-WO</th>
                        <th class="px-4 py-3 text-right">Total Faktur</th>
                        <th class="px-4 py-3 text-right">Sisa (Owing)</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.invoices.show', $inv) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $inv->invoice_number }}</a>
                                <div class="text-xs text-slate-400">{{ $inv->invoice_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $inv->customer?->name }}</div>
                                <div class="text-xs text-slate-500">Jatuh Tempo: {{ $inv->due_date?->format('d/m/Y') ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $inv->vehicle_plate_snapshot }}</div>
                                <div class="text-xs text-slate-500">{{ $inv->po_wo_number ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($inv->total_invoice) }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums {{ (float) $inv->owing_amount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ Terbilang::formatCurrency($inv->owing_amount) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $inv->payment_status->badgeClass() }}">{{ $inv->payment_status->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.invoices.show', $inv) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.invoices.pdf', ['salesInvoice' => $inv, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                @if ((float) $inv->owing_amount > 0)
                                    <a href="{{ route('admin.receipts.create', ['invoice_id' => $inv->id]) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800">Bayar &rarr;</a>
                                @endif
                                @if ($inv->active_receipts_count === 0)
                                    <button type="button" wire:click="delete({{ $inv->id }})" wire:confirm="Hapus Sales Invoice {{ $inv->invoice_number }}? Data akan dipindahkan ke arsip terhapus." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                                @else
                                    <button type="button" disabled title="Tidak dapat dihapus karena sudah memiliki Kuitansi Pembayaran" class="text-xs font-medium text-slate-300 cursor-not-allowed">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada Sales Invoice.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $invoices->links() }}</div>
    </div>
</div>
