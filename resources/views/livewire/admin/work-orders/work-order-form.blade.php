<form wire:submit="save" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $workOrderId ? 'Edit PKB & Serial Number' : 'Buat Perintah Kerja Bengkel (PKB)' }}</h1>
            <p class="text-sm text-slate-500">Nomor PKB: <span class="font-mono font-bold text-indigo-700">{{ $pkb_number }}</span> • Dokumen teknis tanpa nominal harga.</p>
        </div>
        <a href="{{ route('admin.work-orders.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke Daftar</a>
    </div>

    {{-- Header PKB --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">Informasi Header PKB</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor PKB (Auto / Manual)</label>
                <input type="text" wire:model="pkb_number" {{ $workOrderId ? 'readonly' : '' }} class="w-full rounded-lg border {{ $workOrderId ? 'border-slate-200 bg-slate-50' : 'border-slate-300 bg-white' }} px-3 py-2 text-sm font-mono font-bold text-slate-700">
                @error('pkb_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Job Date *</label>
                <input type="date" wire:model="job_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor PO / WO</label>
                <input type="text" wire:model="po_wo_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Pengerjaan</label>
                <select wire:model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="open">Terbuka</option>
                    <option value="in_progress">Sedang Dikerjakan</option>
                    <option value="completed">Selesai</option>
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
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ODO / KM *</label>
                <input type="number" wire:model="odometer" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship Via</label>
                <input type="text" wire:model="ship_via" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bill To</label>
                <textarea wire:model="bill_to" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ship To</label>
                <textarea wire:model="ship_to" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
        </div>
    </div>

    {{-- Detail Item PKB (TANPA HARGA + Serial Number) --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <div>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Item Pekerjaan &amp; Pencatatan Serial Number (Tanpa Harga)</h2>
                <p class="text-xs text-slate-500">Catat nomor seri ban, aki, atau sparepart di kolom Serial Number sebelum konversi ke Invoice.</p>
            </div>
            <button type="button" wire:click="addItem" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">+ Tambah Baris</button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                    <tr>
                        <th class="px-2 py-2.5 text-left min-w-52">Katalog (Opsional)</th>
                        <th class="px-2 py-2.5 text-left min-w-28">Kode Item *</th>
                        <th class="px-2 py-2.5 text-left min-w-52">Deskripsi Item *</th>
                        <th class="px-2 py-2.5 text-right w-20">Qty *</th>
                        <th class="px-2 py-2.5 text-left w-20">Sat</th>
                        <th class="px-2 py-2.5 text-left min-w-52">Serial Number (Ban/Aki/Part)</th>
                        <th class="px-2 py-2.5 text-center w-10"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $index => $row)
                        <tr wire:key="pkb-item-{{ $index }}">
                            <td class="px-2 py-2">
                                <x-searchable-select
                                    :wire-model="'items.' . $index . '.catalog_item_id'"
                                    :live="true"
                                    :compact="true"
                                    :dropdown-min-width="360"
                                    placeholder="-- Custom / Dari SO --"
                                    search-placeholder="Cari kode / nama item..."
                                    empty-label="-- Custom / Dari SO --"
                                    :options="$catalogItems->map(fn ($cat) => [
                                        'value' => $cat->id,
                                        'label' => '[' . $cat->code . '] ' . $cat->name,
                                        'sub' => $cat->category->label(),
                                    ])->values()->all()"
                                />
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.item_code" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono text-xs">
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.item_description" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                            <td class="px-2 py-2">
                                <input type="number" step="1" min="1" inputmode="numeric" pattern="[0-9]*" onkeydown="if(['.', ',', 'e', 'E', '+', '-'].includes(event.key)) event.preventDefault();" wire:model="items.{{ $index }}.qty" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right tabular-nums">
                                @error('items.' . $index . '.qty') <div class="text-[11px] text-rose-600 mt-0.5 text-left">{{ $message }}</div> @enderror
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.unit" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs uppercase">
                            </td>
                            <td class="px-2 py-2">
                                <input type="text" wire:model="items.{{ $index }}.serial_number" placeholder="No. Seri Lama / Baru (Ban/Aki/Part)"
                                    class="w-full rounded px-2 py-1.5 font-mono text-xs {{ !empty($row['requires_sn']) ? 'border-2 border-indigo-400 bg-indigo-50/40' : 'border border-slate-300' }}">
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

    {{-- Footer & 4 Tanda Tangan --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Mekanik / Pengerjaan</label>
            <textarea wire:model="mechanic_notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Prepared By</label>
                <input type="text" wire:model="prepared_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Approved By</label>
                <input type="text" wire:model="approved_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Shipped By (Mekanik/Gudang)</label>
                <input type="text" wire:model="shipped_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Received By (Pelanggan/Driver)</label>
                <input type="text" wire:model="received_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="pt-3 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                Simpan PKB
            </button>
        </div>
    </div>
</form>
