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

    <div class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari Form No., Pelanggan, No. Cek, Memo/Nopol..." class="sm:col-span-2 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        <select wire:model.live="bankFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Bank Penerima</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}">{{ $bank->bank_name }} ({{ $bank->account_number }})</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <input type="date" wire:model.live="dateFrom" class="w-1/2 rounded-lg border border-slate-300 px-2 py-2 text-xs">
            <input type="date" wire:model.live="dateTo" class="w-1/2 rounded-lg border border-slate-300 px-2 py-2 text-xs">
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
                            <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums">{{ Terbilang::formatCurrency($cr->total_payment) }}</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('admin.receipts.show', $cr) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Lihat</a>
                                <a href="{{ route('admin.receipts.pdf', $cr) }}" target="_blank" class="text-xs font-semibold text-slate-600 hover:text-slate-900">PDF</a>
                                <button type="button" wire:click="delete({{ $cr->id }})" wire:confirm="Batalkan dan hapus kuitansi {{ $cr->form_number }}? Saldo tagihan pada faktur terkait akan dikembalikan." class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada Customer Receipt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $receipts->links() }}</div>
    </div>
</div>
