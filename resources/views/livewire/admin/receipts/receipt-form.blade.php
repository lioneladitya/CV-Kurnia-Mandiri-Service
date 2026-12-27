@use('App\Helpers\Terbilang')
<form wire:submit="save" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Buat Customer Receipt (Kuitansi Pembayaran)</h1>
            <p class="text-sm text-slate-500">Form No.: <span class="font-mono font-bold text-indigo-700">{{ $form_number }}</span> • Currency: IDR (Rate 1)</p>
        </div>
        <a href="{{ route('admin.receipts.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke Daftar</a>
    </div>

    {{-- Header Receipt --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">Informasi Pembayaran</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-semibold text-slate-700">Form No. *</label>
                    <button type="button" wire:click="matchInvoiceNumber" class="text-[11px] font-semibold text-indigo-600 hover:underline cursor-pointer">Sama dgn No. Invoice</button>
                </div>
                <input type="text" wire:model="form_number" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono font-bold text-slate-700">
                @error('form_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pelanggan *</label>
                <x-searchable-select
                    wire-model="customer_id"
                    :live="true"
                    placeholder="-- Pilih Pelanggan --"
                    search-placeholder="Cari nama pelanggan..."
                    empty-label="-- Pilih Pelanggan --"
                    :options="$customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()"
                />
                @error('customer_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Received From *</label>
                <input type="text" wire:model="received_from" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Date *</label>
                <input type="date" wire:model="payment_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cheque Date</label>
                <input type="date" wire:model="cheque_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Penerima *</label>
                <x-searchable-select
                    wire-model="bank_account_id"
                    placeholder="-- Pilih Rekening Bank --"
                    search-placeholder="Cari bank / no. rekening..."
                    empty-label="-- Pilih Rekening Bank --"
                    :options="$banks->map(fn ($bank) => ['value' => $bank->id, 'label' => $bank->display_label])->values()->all()"
                />
                @error('bank_account_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cheque No. / Ref. Transfer</label>
                <input type="text" wire:model="cheque_number" placeholder="BG / TRF-001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-semibold text-slate-700">Cheque Amount (Rp) *</label>
                    <button type="button" wire:click="syncChequeToTotalPayment" class="text-[11px] font-semibold text-indigo-600 hover:underline cursor-pointer">Samakan</button>
                </div>
                <input type="number" step="0.01" min="0" wire:model.live="cheque_amount" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Currency</label>
                <input type="text" wire:model="currency" readonly class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rate</label>
                <input type="number" step="0.0001" wire:model="rate" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Pembayaran Kwitansi *</label>
                <select wire:model.live="payment_status" class="w-full sm:max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                    <option value="paid">Terbayar Lunas (Uang Sudah Masuk)</option>
                    <option value="pending">Proses Pembayaran / Lampiran Tagihan (Belum Lunas)</option>
                </select>
                @if ($payment_status === 'pending')
                    <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
                        Kwitansi ini akan tercatat sebagai <strong>Proses Pembayaran</strong>. Saldo tagihan faktur dan pemasukan dashboard belum berkurang/bertambah sampai Anda menandainya <strong>Terbayar Lunas</strong>.
                    </div>
                @endif
                @error('payment_status') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    {{-- Detail Pembayaran Multi-Faktur --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Alokasi Pembayaran Faktur Pelanggan</h2>
                <p class="text-xs text-slate-500">Centang satu atau beberapa faktur yang dibayar pada kuitansi ini.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-3 py-2.5 text-center w-12">Pilih</th>
                        <th class="px-3 py-2.5 text-left">Invoice No.</th>
                        <th class="px-3 py-2.5 text-left">Date</th>
                        <th class="px-3 py-2.5 text-left">No. Polisi</th>
                        <th class="px-3 py-2.5 text-right">Amount</th>
                        <th class="px-3 py-2.5 text-right">Owing (Sisa)</th>
                        <th class="px-3 py-2.5 text-right min-w-36">Payment Amount</th>
                        <th class="px-3 py-2.5 text-right min-w-28">Total Disc</th>
                        <th class="px-3 py-2.5 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoiceRows as $idx => $row)
                        <tr wire:key="cr-inv-{{ $row['sales_invoice_id'] }}" class="{{ !empty($row['selected']) ? 'bg-emerald-50/40' : '' }}">
                            <td class="px-3 py-2.5 text-center">
                                <input type="checkbox" wire:model.live="invoiceRows.{{ $idx }}.selected" class="rounded border-slate-300 text-emerald-600 cursor-pointer">
                            </td>
                            <td class="px-3 py-2.5 font-mono font-bold text-slate-900">{{ $row['invoice_number'] }}</td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $row['invoice_date'] }}</td>
                            <td class="px-3 py-2.5 font-mono text-indigo-700">{{ $row['plate_number'] }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ Terbilang::formatCurrency($row['total_invoice']) }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold text-rose-700 tabular-nums">{{ Terbilang::formatCurrency($row['owing_amount']) }}</td>
                            <td class="px-3 py-2.5">
                                <input type="number" step="0.01" min="0" wire:model.live="invoiceRows.{{ $idx }}.payment_amount"
                                    class="w-full rounded border border-slate-300 px-2 py-1 text-right font-semibold tabular-nums">
                            </td>
                            <td class="px-3 py-2.5">
                                <input type="number" step="0.01" min="0" wire:model.live="invoiceRows.{{ $idx }}.discount_amount"
                                    class="w-full rounded border border-slate-300 px-2 py-1 text-right tabular-nums">
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <button type="button" wire:click="payFullRow({{ $idx }})" class="text-[11px] font-semibold text-indigo-600 hover:underline cursor-pointer">Lunas Penuh</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">
                                {{ $customer_id ? 'Pelanggan ini tidak memiliki faktur yang belum lunas.' : 'Pilih pelanggan terlebih dahulu untuk memuat daftar faktur.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Footer --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Terbilang Otomatis (Say:)</div>
                <div class="text-sm font-semibold text-emerald-950 italic mt-0.5">{{ $summary['terbilang'] }}</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Memo (Nomor Polisi Kendaraan)</label>
                    <input type="text" wire:model="memo" placeholder="Otomatis dari Plat Nomor invoice..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Regards (Penandatangan / Stempel)</label>
                    <input type="text" wire:model="regards_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-2.5 text-sm">
            <div class="flex justify-between"><span class="text-slate-600">Total Owing (Faktur Terpilih)</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($summary['total_owing']) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-600">Total Discount</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($summary['total_discount']) }}</span></div>
            <div class="flex justify-between font-bold text-emerald-700 text-base">
                <span>Total Payment</span>
                <span class="tabular-nums">{{ Terbilang::formatCurrency($summary['total_payment']) }}</span>
            </div>
            <div class="flex justify-between text-xs text-slate-500">
                <span>Overpay (Kelebihan Bayar)</span>
                <span class="tabular-nums font-semibold">{{ Terbilang::formatCurrency($summary['overpay']) }}</span>
            </div>
            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer">
                    Simpan Customer Receipt
                </button>
            </div>
        </div>
    </div>
</form>
