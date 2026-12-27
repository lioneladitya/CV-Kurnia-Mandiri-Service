@use('App\Helpers\Terbilang')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">4. Customer Receipt (Kuitansi Pembayaran)</h1>
            <p class="text-sm text-slate-500">Pencatatan pelunasan satu atau beberapa faktur penjualan pelanggan secara atomik.</p>
        </div>
        <a href="{{ route('admin.receipts.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-xs transition">
            + Buat Kuitansi Pembayaran
        </a>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" wire:click="$set('statusFilter', '')"
            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-semibold transition cursor-pointer {{ $statusFilter === '' ? 'bg-indigo-600 border-indigo-600 text-white' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
            <span>Semua</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $statusFilter === '' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $totalCount }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'pending')"
            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-semibold transition cursor-pointer {{ $statusFilter === 'pending' ? 'bg-amber-500 border-amber-500 text-white' : 'bg-white border-amber-300 text-amber-800 hover:bg-amber-50' }}">
            <span>Proses Pembayaran</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $pendingCount }}</span>
        </button>
        <button type="button" wire:click="$set('statusFilter', 'paid')"
            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border text-xs font-semibold transition cursor-pointer {{ $statusFilter === 'paid' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-emerald-300 text-emerald-800 hover:bg-emerald-50' }}">
            <span>Terbayar Lunas</span>
            <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'paid' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $paidCount }}</span>
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari Form No., Pelanggan, No. Cek, Memo/Nopol..." class="sm:col-span-2 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        <select wire:model.live="statusFilter" aria-label="Filter status pembayaran" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status</option>
            @foreach ($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="sortBy" aria-label="Sortir daftar kwitansi" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="latest">Urut: Terbaru</option>
            <option value="pending_first">Urut: Proses Pembayaran Dulu</option>
            <option value="paid_first">Urut: Terbayar Lunas Dulu</option>
            <option value="amount_desc">Urut: Nominal Terbesar</option>
        </select>
        <select wire:model.live="bankFilter" aria-label="Filter bank penerima" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Bank Penerima</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}">{{ $bank->bank_name }} ({{ $bank->account_number }})</option>
            @endforeach
        </select>
        <label class="inline-flex items-center justify-center gap-2 px-3 py-2 rounded-lg border border-slate-300 bg-slate-50/70 hover:bg-slate-100 text-xs font-semibold text-slate-700 whitespace-nowrap cursor-pointer select-none">
            <input type="checkbox" wire:model.live="withSignature" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <span>PDF dgn TTD &amp; Cap</span>
        </label>
        <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
            <input type="date" wire:model.live="dateFrom" aria-label="Dari tanggal" class="w-1/2 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            <input type="date" wire:model.live="dateTo" aria-label="Sampai tanggal" class="w-1/2 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Form No. &amp; Tgl</th>
                        <th class="px-4 py-3 text-left">Received From</th>
                        <th class="px-4 py-3 text-left">Bank Penerima</th>
                        <th class="px-4 py-3 text-left">Memo (Nopol)</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Total Payment</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($receipts as $cr)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.receipts.show', $cr) }}" class="font-mono text-xs font-bold text-indigo-600 hover:underline">{{ $cr->form_number }}</a>
                                <div class="text-xs text-slate-400">{{ $cr->payment_date->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $cr->received_from }}</div>
                                <div class="text-xs text-slate-500">{{ $cr->items->count() }} faktur dibayar</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $cr->bankAccount?->bank_name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $cr->memo ?: '-' }}</td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $cr->payment_status->badgeClass() }}">
                                    {{ $cr->payment_status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums">{{ Terbilang::formatCurrency($cr->total_payment) }}</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                @if ($cr->isPending())
                                    <button type="button" wire:click="markAsPaid({{ $cr->id }})" wire:confirm="Tandai kwitansi {{ $cr->form_number }} sebagai Terbayar Lunas? Saldo faktur terkait akan diperbarui." class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 cursor-pointer">Tandai Lunas</button>
                                @endif
                                <a href="{{ route('admin.receipts.show', $cr) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.receipts.pdf', ['customerReceipt' => $cr, 'with_signature' => $withSignature ? 1 : null]) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                <button type="button" wire:click="delete({{ $cr->id }})" wire:confirm="Batalkan dan hapus kuitansi {{ $cr->form_number }}? Saldo tagihan pada faktur terkait akan dikembalikan." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada Customer Receipt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $receipts->links() }}</div>
    </div>
</div>
