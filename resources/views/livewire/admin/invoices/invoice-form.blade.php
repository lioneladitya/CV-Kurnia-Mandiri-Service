@use('App\Helpers\Terbilang')
<form wire:submit="save" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $salesInvoiceId ? 'Edit Sales Invoice' : 'Buat Sales Invoice Baru' }}</h1>
            <p class="text-sm text-slate-500">Nomor Invoice: <span class="font-mono font-bold text-indigo-700">{{ $invoice_number }}</span> • Mata Uang: IDR</p>
        </div>
        <a href="{{ route('admin.invoices.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke Daftar</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">Informasi Header Sales Invoice</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Invoice No. (Auto / Manual)</label>
                <input type="text" wire:model="invoice_number" {{ $salesInvoiceId ? 'readonly' : '' }} class="w-full rounded-lg border {{ $salesInvoiceId ? 'border-slate-200 bg-slate-50' : 'border-slate-300 bg-white' }} px-3 py-2 text-sm font-mono font-bold text-slate-700">
                @error('invoice_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Invoice Date *</label>
                <input type="date" wire:model="invoice_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Terms</label>
                <input type="text" wire:model="terms" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">PO / WO No.</label>
                <input type="text" wire:model="po_wo_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Pelanggan *</label>
                <x-searchable-select
                    wire-model="customer_id"
                    :live="true"
                    placeholder="-- Pilih Pelanggan --"
                    search-placeholder="Cari nama pelanggan..."
                    empty-label="-- Pilih Pelanggan --"
                    :options="$customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kendaraan / Plat Nomor *</label>
                <x-searchable-select
                    wire-model="vehicle_id"
                    :live="true"
                    placeholder="-- Pilih Unit --"
                    search-placeholder="Cari no. polisi / merk..."
                    empty-label="-- Pilih Unit --"
                    :options="$vehicles->map(fn ($v) => ['value' => $v->id, 'label' => $v->plate_number . ' - ' . trim($v->brand . ' ' . $v->model)])->values()->all()"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ODO / KM *</label>
                <input type="number" wire:model="odometer" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">FOB</label>
                <input type="text" wire:model="fob" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship Via</label>
                <input type="text" wire:model="ship_via" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship Date</label>
                <input type="date" wire:model="ship_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Service Advisor</label>
                <x-searchable-select
                    wire-model="service_advisor_id"
                    placeholder="-- Pilih SA --"
                    search-placeholder="Cari service advisor..."
                    empty-label="-- Pilih SA --"
                    :options="$advisors->map(fn ($sa) => ['value' => $sa->id, 'label' => $sa->name])->values()->all()"
                />
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bill To</label>
                <textarea wire:model="bill_to" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship To</label>
                <textarea wire:model="ship_to" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
        </div>
    </div>

    {{-- Detail Item Invoice --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Detail Item &amp; Serial Number</h2>
            <button type="button" wire:click="addItem" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">+ Tambah Baris</button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-2 py-2.5 text-left min-w-48">Katalog</th>
                        <th class="px-2 py-2.5 text-left min-w-36">Tipe</th>
                        <th class="px-2 py-2.5 text-left min-w-28">Item *</th>
                        <th class="px-2 py-2.5 text-left min-w-44">Item Description *</th>
                        <th class="px-2 py-2.5 text-right w-20">Qty</th>
                        <th class="px-2 py-2.5 text-right min-w-28">Unit Price</th>
                        <th class="px-2 py-2.5 text-left min-w-32">Disc</th>
                        <th class="px-2 py-2.5 text-right w-16">Tax %</th>
                        <th class="px-2 py-2.5 text-left min-w-36">Serial Number</th>
                        <th class="px-2 py-2.5 text-right min-w-28">Amount</th>
                        <th class="px-2 py-2.5 w-8"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $index => $row)
                        @php $calcLine = $totals['items'][$index] ?? ['amount' => 0]; @endphp
                        <tr wire:key="inv-item-{{ $index }}">
                            <td class="px-2 py-2">
                                <x-searchable-select
                                    :wire-model="'items.' . $index . '.catalog_item_id'"
                                    :live="true"
                                    :compact="true"
                                    :dropdown-min-width="360"
                                    placeholder="-- Custom --"
                                    search-placeholder="Cari kode / nama item..."
                                    empty-label="-- Custom --"
                                    :options="$catalogItems->map(fn ($cat) => [
                                        'value' => $cat->id,
                                        'label' => '[' . $cat->code . '] ' . $cat->name,
                                        'sub' => $cat->category->label() . ' - Rp ' . number_format((float) $cat->default_price, 0, ',', '.'),
                                    ])->values()->all()"
                                />
                            </td>
                            <td class="px-2 py-2">
                                <select wire:model="items.{{ $index }}.item_type" class="w-full rounded border border-slate-300 px-1.5 py-1.5 text-xs">
                                    <option value="sparepart">Sparepart</option>
                                    <option value="sparepart_external">Sparepart External</option>
                                    <option value="jasa">Jasa</option>
                                </select>
                            </td>
                            <td class="px-2 py-2"><input type="text" wire:model="items.{{ $index }}.item_code" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono"></td>
                            <td class="px-2 py-2"><input type="text" wire:model="items.{{ $index }}.item_description" class="w-full rounded border border-slate-300 px-2 py-1.5"></td>
                            <td class="px-2 py-2">
                                <input type="number" step="1" min="1" inputmode="numeric" pattern="[0-9]*" onkeydown="if(['.', ',', 'e', 'E', '+', '-'].includes(event.key)) event.preventDefault();" wire:model.live="items.{{ $index }}.qty" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                                @error('items.' . $index . '.qty') <div class="text-[11px] text-rose-600 mt-0.5 text-left">{{ $message }}</div> @enderror
                            </td>
                            <td class="px-2 py-2"><input type="number" step="0.01" min="0" wire:model.live="items.{{ $index }}.unit_price" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                            <td class="px-2 py-2">
                                <div class="flex gap-1">
                                    <select wire:model.live="items.{{ $index }}.discount_type" class="rounded border border-slate-300 px-1 py-1.5">
                                        <option value="nominal">Rp</option>
                                        <option value="percent">%</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" wire:model.live="items.{{ $index }}.discount_value" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right">
                                </div>
                            </td>
                            <td class="px-2 py-2"><input type="number" step="0.01" min="0" max="100" wire:model.live="items.{{ $index }}.tax_percent" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                            <td class="px-2 py-2"><input type="text" wire:model="items.{{ $index }}.serial_number" placeholder="S/N" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono"></td>
                            <td class="px-2 py-2 text-right font-semibold tabular-nums">{{ number_format($calcLine['amount'], 0, ',', '.') }}</td>
                            <td class="px-2 py-2 text-center">
                                @if (count($items) > 1)
                                    <button type="button" wire:click="removeItem({{ $index }})" class="text-rose-600 font-bold cursor-pointer">&times;</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Footer --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="rounded-lg bg-indigo-50 border border-indigo-200 px-4 py-3">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Terbilang Otomatis (Say:)</div>
                <div class="text-sm font-semibold text-indigo-950 italic mt-0.5">{{ $totals['terbilang'] }}</div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Prepared By</label><input type="text" wire:model="prepared_by" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Approved By</label><input type="text" wire:model="approved_by" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Shipped By</label><input type="text" wire:model="shipped_by" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs"></div>
                <div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Received By</label><input type="text" wire:model="received_by" class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs"></div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Faktur</label>
                <textarea wire:model="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3 text-sm">
            <div class="flex justify-between"><span class="text-slate-600">Sub Total</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($totals['subtotal']) }}</span></div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-600">Discount</span>
                <div class="flex gap-1.5">
                    <select wire:model.live="discount_type" class="rounded border border-slate-300 px-2 py-1 text-xs"><option value="nominal">Rp</option><option value="percent">%</option></select>
                    <input type="number" step="0.01" min="0" wire:model.live="discount_rate" class="w-28 rounded border border-slate-300 px-2 py-1 text-right text-xs">
                </div>
            </div>
            <div class="flex justify-between"><span class="text-slate-600">Tax / PPN</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($totals['tax_total']) }}</span></div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-600">Freight</span>
                <input type="number" step="0.01" min="0" wire:model.live="freight" class="w-36 rounded border border-slate-300 px-2 py-1 text-right text-xs">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-between font-bold text-base text-slate-900">
                <span>Total Invoice (IDR)</span>
                <span class="text-indigo-700 tabular-nums">{{ Terbilang::formatCurrency($totals['total']) }}</span>
            </div>
            <div class="pt-4 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                    Simpan Sales Invoice
                </button>
            </div>
        </div>
    </div>
</form>
