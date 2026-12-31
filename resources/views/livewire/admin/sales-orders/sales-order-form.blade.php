@use('App\Helpers\Terbilang')
<form wire:submit="save" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $salesOrderId ? 'Edit Estimasi / Sales Order' : 'Buat Estimasi & Sales Order Baru' }}</h1>
            <p class="text-sm text-slate-500">Nomor SO otomatis: <span class="font-mono font-bold text-indigo-700">{{ $so_number }}</span></p>
        </div>
        <a href="{{ route('admin.sales-orders.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke Daftar</a>
    </div>

    @if (! $salesOrderId)
        <div class="bg-indigo-50/70 border border-indigo-200 rounded-xl p-4 space-y-2.5">
            <div class="text-xs font-bold text-indigo-950">Import Cepat dari PDF Work Order (Opsional)</div>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="file" wire:model="woPdfFile" accept="application/pdf" class="flex-1 text-xs bg-white border border-indigo-200 rounded-lg px-3 py-1.5">
                <button type="button" wire:click="importFromWoPdf" class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                    Isi Otomatis dari PDF WO
                </button>
            </div>
            @error('woPdfFile') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
            @if ($importFeedback)
                <div class="text-xs px-3 py-2 rounded-lg border {{ $importWarning ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-emerald-50 border-emerald-300 text-emerald-800' }}">
                    {{ $importFeedback }}
                </div>
            @endif
        </div>
    @endif

    {{-- Header Dokumen --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">Informasi Header Sales Order</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SO (Auto / Manual)</label>
                <input type="text" wire:model="so_number" {{ $salesOrderId ? 'readonly' : '' }} class="w-full rounded-lg border {{ $salesOrderId ? 'border-slate-200 bg-slate-50' : 'border-slate-300 bg-white' }} px-3 py-2 text-sm font-mono font-bold text-slate-700">
                @error('so_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal SO *</label>
                <input type="date" wire:model="so_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('so_date') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor PO / WO Klien</label>
                <input type="text" wire:model="po_wo_number" placeholder="WO 2026/89938" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Dokumen</label>
                <select wire:model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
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
                @error('customer_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kendaraan / No. Polisi *</label>
                <x-searchable-select
                    wire-model="vehicle_id"
                    :live="true"
                    placeholder="-- Pilih Unit --"
                    search-placeholder="Cari no. polisi / merk..."
                    empty-label="-- Pilih Unit --"
                    :options="$vehicles->map(fn ($v) => ['value' => $v->id, 'label' => $v->plate_number . ' - ' . trim($v->brand . ' ' . $v->model)])->values()->all()"
                />
                @error('vehicle_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ODO / KM Kendaraan *</label>
                <input type="number" wire:model="odometer" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Service Advisor (SA)</label>
                <x-searchable-select
                    wire-model="service_advisor_id"
                    placeholder="-- Pilih SA --"
                    search-placeholder="Cari service advisor..."
                    empty-label="-- Pilih SA --"
                    :options="$advisors->map(fn ($sa) => ['value' => $sa->id, 'label' => $sa->name])->values()->all()"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Terms</label>
                <input type="text" wire:model="terms" placeholder="1/30 n/30" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">FOB</label>
                <input type="text" wire:model="fob" placeholder="Workshop / Franco" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship Via</label>
                <input type="text" wire:model="ship_via" placeholder="Ambil Sendiri / Kurir" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship Date</label>
                <input type="date" wire:model="ship_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Order By (PIC Klien)</label>
                <input type="text" wire:model="order_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship To (Alamat Pengiriman)</label>
                <input type="text" wire:model="ship_to" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Detail Item Jasa & Sparepart --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Detail Item Jasa &amp; Sparepart</h2>
            <button type="button" wire:click="addItem" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                + Tambah Baris
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-2 py-2.5 text-left min-w-52">Pilih dari Katalog</th>
                        <th class="px-2 py-2.5 text-left min-w-36">Tipe</th>
                        <th class="px-2 py-2.5 text-left min-w-28">Kode Item *</th>
                        <th class="px-2 py-2.5 text-left min-w-48">Deskripsi Item *</th>
                        <th class="px-2 py-2.5 text-right w-20">Qty *</th>
                        <th class="px-2 py-2.5 text-left w-20">Sat</th>
                        <th class="px-2 py-2.5 text-right min-w-32">Unit Price (Rp)</th>
                        <th class="px-2 py-2.5 text-left min-w-36">Diskon</th>
                        <th class="px-2 py-2.5 text-right w-20">Tax %</th>
                        <th class="px-2 py-2.5 text-right min-w-32">Amount (Rp)</th>
                        <th class="px-2 py-2.5 text-center w-10"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $index => $row)
                        @php
                            $calcLine = $totals['items'][$index] ?? ['amount' => 0];
                        @endphp
                        <tr wire:key="so-item-{{ $index }}">
                            <td class="px-2 py-2">
                                <x-searchable-select
                                    :wire-model="'items.' . $index . '.catalog_item_id'"
                                    :live="true"
                                    :compact="true"
                                    :dropdown-min-width="360"
                                    placeholder="-- Custom / Manual --"
                                    search-placeholder="Cari kode / nama item..."
                                    empty-label="-- Custom / Manual --"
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
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.item_code" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono text-xs">
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.item_description" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="1" min="1" inputmode="numeric" pattern="[0-9]*" onkeydown="if(['.', ',', 'e', 'E', '+', '-'].includes(event.key)) event.preventDefault();" wire:model.live="items.{{ $index }}.qty" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                                @error('items.' . $index . '.qty') <div class="text-[11px] text-rose-600 mt-0.5 text-left">{{ $message }}</div> @enderror
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.unit" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs uppercase">
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="0.01" min="0" wire:model.live="items.{{ $index }}.unit_price" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                            </td>
                            <td class="px-2 py-2">
                                <div class="flex gap-1">
                                    <select wire:model.live="items.{{ $index }}.discount_type" class="rounded border border-slate-300 px-1 py-1.5 text-xs">
                                        <option value="nominal">Rp</option>
                                        <option value="percent">%</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" wire:model.live="items.{{ $index }}.discount_value" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                                </div>
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="0.01" min="0" max="100" wire:model.live="items.{{ $index }}.tax_percent" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                            </td>
                            <td class="px-2 py-2 text-right font-semibold tabular-nums text-slate-900">
                                {{ number_format($calcLine['amount'], 0, ',', '.') }}
                            </td>
                            <td class="px-2 py-2 text-center">
                                @if (count($items) > 1)
                                    <button type="button" wire:click="removeItem({{ $index }})" class="text-rose-600 hover:text-rose-800 font-bold cursor-pointer">&times;</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Footer & Total --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="rounded-lg bg-indigo-50 border border-indigo-200 px-4 py-3">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Terbilang Otomatis (Say:)</div>
                <div class="text-sm font-semibold text-indigo-950 italic mt-0.5">{{ $totals['terbilang'] }}</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Prepared By</label>
                    <input type="text" wire:model="prepared_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Approved By</label>
                    <input type="text" wire:model="approved_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                <textarea wire:model="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3 text-sm">
            <div class="flex justify-between">
                <span class="text-slate-600">Sub Total</span>
                <span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($totals['subtotal']) }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-600">Discount</span>
                <div class="flex items-center gap-1.5">
                    <select wire:model.live="discount_type" class="rounded border border-slate-300 px-2 py-1 text-xs">
                        <option value="nominal">Rp</option>
                        <option value="percent">%</option>
                    </select>
                    <input type="number" step="0.01" min="0" wire:model.live="discount_rate" class="w-28 rounded border border-slate-300 px-2 py-1 text-right text-xs tabular-nums">
                </div>
            </div>
            <div class="flex justify-between text-xs text-slate-500">
                <span>Potongan Diskon</span>
                <span class="tabular-nums">- {{ Terbilang::formatCurrency($totals['discount_amount']) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-600">Tax / PPN</span>
                <span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($totals['tax_total']) }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-600">Estimated Freight</span>
                <input type="number" step="0.01" min="0" wire:model.live="estimated_freight" class="w-36 rounded border border-slate-300 px-2 py-1 text-right text-xs tabular-nums">
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-between items-center text-base font-bold text-slate-900">
                <span>Total Order (IDR)</span>
                <span class="text-indigo-700 tabular-nums">{{ Terbilang::formatCurrency($totals['total']) }}</span>
            </div>

            <div class="pt-4 flex flex-wrap justify-end gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                    Simpan ({{ \App\Enums\SalesOrderStatus::from($status)->label() }})
                </button>
                <button type="button" wire:click="save('approved')" class="px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                    Simpan &amp; Approve (SO)
                </button>
            </div>
        </div>
    </div>
</form>
