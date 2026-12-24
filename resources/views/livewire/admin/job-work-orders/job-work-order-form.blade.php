@use('App\Helpers\Terbilang')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $jobWorkOrderId ? 'Edit Work Order (WO)' : 'Buat Work Order (WO) Baru' }}</h1>
            <p class="text-sm text-slate-500">Nomor WO: <span class="font-mono font-bold text-indigo-700">{{ $wo_number }}</span> • Mendukung Auto-Import dari PDF Work Order.</p>
        </div>
        <a href="{{ route('admin.wo.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Kembali ke Daftar WO</a>
    </div>

    {{-- Auto-Import PDF Work Order --}}
    @if (! $jobWorkOrderId)
        <div class="bg-indigo-50/70 border border-indigo-200 rounded-xl p-5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-indigo-950">Auto-Import dari File PDF Work Order</h2>
                    <p class="text-xs text-indigo-700">Unggah PDF Work Order (mis. format PT Batavia Prosperindo Trans Tbk) untuk mengisi otomatis Pelanggan, Kendaraan, ODO, dan seluruh item Jasa/Sparepart.</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input type="file" wire:model="woPdfFile" accept="application/pdf" class="flex-1 text-xs text-slate-700 bg-white border border-indigo-200 rounded-lg px-3 py-2">
                <button type="button" wire:click="importFromWoPdf" wire:loading.attr="disabled"
                    class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer shrink-0">
                    <span wire:loading.remove wire:target="importFromWoPdf">Ekstrak &amp; Isi Form Otomatis</span>
                    <span wire:loading wire:target="importFromWoPdf">Memproses PDF...</span>
                </button>
            </div>
            @error('woPdfFile') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
            @if ($importFeedback)
                <div class="rounded-lg px-3.5 py-2.5 text-xs border {{ $importWarning ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-emerald-50 border-emerald-300 text-emerald-800' }}">
                    {{ $importFeedback }}
                </div>
            @endif
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Header WO --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">Informasi Header Work Order</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WO Number *</label>
                    <input type="text" wire:model="wo_number" {{ $jobWorkOrderId ? 'readonly' : '' }} class="w-full rounded-lg border {{ $jobWorkOrderId ? 'border-slate-200 bg-slate-50' : 'border-slate-300 bg-white' }} px-3 py-2 text-sm font-mono font-bold text-slate-800">
                    @error('wo_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WO Category *</label>
                    <select wire:model="wo_category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="NORMAL">NORMAL</option>
                        <option value="URGENT">URGENT</option>
                        <option value="PERIODIC">PERIODIC</option>
                        <option value="REPAIR">REPAIR</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Request Date *</label>
                    <input type="date" wire:model="request_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Est. Completion Date</label>
                    <input type="date" wire:model="estimated_completion_date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pelanggan / Pemberi WO *</label>
                    <x-searchable-select
                        wire-model="customer_id"
                        :live="true"
                        placeholder="-- Pilih Pelanggan --"
                        search-placeholder="Cari nama pelanggan..."
                        empty-label="-- Pilih Pelanggan --"
                        :options="$customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()"
                    />
                    @error('customer_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror

                    @if ($selectedCustomer)
                        <div class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if ($selectedCustomer->logo_path)
                                    <img src="{{ route('admin.customers.logo', $selectedCustomer) }}?v={{ $selectedCustomer->updated_at?->timestamp }}" alt="{{ $selectedCustomer->name }}" class="h-10 w-auto rounded border border-slate-200 bg-white p-0.5 shrink-0">
                                @else
                                    <span class="px-2 py-1 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Belum ada logo klien</span>
                                @endif
                                <div class="text-[11px] text-slate-600 truncate">
                                    Logo Kop WO: <strong class="text-slate-800">{{ $selectedCustomer->name }}</strong>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <input type="file" wire:model="customerLogoUpload" accept="image/*" class="text-[11px] text-slate-600 max-w-44">
                                <button type="button" wire:click="uploadCustomerLogo" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-semibold cursor-pointer">
                                    Upload Logo Klien
                                </button>
                            </div>
                            @error('customerLogoUpload') <div class="w-full text-[11px] text-rose-600">{{ $message }}</div> @enderror
                        </div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kendaraan / License Plate *</label>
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Settled Km (ODO) *</label>
                    <input type="number" wire:model="settled_km" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Approved by (PIC Klien)</label>
                    <input type="text" wire:model="approved_by_client" placeholder="epriyanti" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Executed by (SA Klien)</label>
                    <input type="text" wire:model="executed_by_client" placeholder="egris.pratama" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status WO</label>
                    <select wire:model="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Remark / Keluhan</label>
                    <textarea wire:model="remark" rows="2" placeholder="km 249.472 - keluhan overhoul clutch + ganti kampas kopling" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Revise Remark</label>
                    <textarea wire:model="revised_remark" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>
        </div>

        {{-- Tabel 1: Service / Jasa --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">1. Service / Jasa</h2>
                <button type="button" wire:click="addServiceItem" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">+ Tambah Jasa</button>
            </div>
            @error('serviceItems') <div class="text-xs text-rose-600">{{ $message }}</div> @enderror
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-2 py-2 text-left min-w-52">Katalog Jasa</th>
                            <th class="px-2 py-2 text-left min-w-28">Kode *</th>
                            <th class="px-2 py-2 text-left min-w-56">Deskripsi Service *</th>
                            <th class="px-2 py-2 text-right w-20">Qty</th>
                            <th class="px-2 py-2 text-right min-w-32">Cost (Rp)</th>
                            <th class="px-2 py-2 text-right min-w-32">Total (Rp)</th>
                            <th class="px-2 py-2 w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($serviceItems as $idx => $row)
                            @php $lineTotal = round((float) ($row['qty'] ?? 0) * (float) ($row['unit_price'] ?? 0), 2); @endphp
                            <tr wire:key="wo-svc-{{ $idx }}">
                                <td class="px-2 py-2">
                                    <x-searchable-select
                                        :wire-model="'serviceItems.' . $idx . '.catalog_item_id'"
                                        :live="true"
                                        :compact="true"
                                        :dropdown-min-width="360"
                                        placeholder="-- Manual --"
                                        search-placeholder="Cari kode / nama jasa..."
                                        empty-label="-- Manual --"
                                        :options="$serviceCatalogs->map(fn ($cat) => [
                                            'value' => $cat->id,
                                            'label' => '[' . $cat->code . '] ' . $cat->name,
                                            'sub' => $cat->category->label() . ' - Rp ' . number_format((float) $cat->default_price, 0, ',', '.'),
                                        ])->values()->all()"
                                    />
                                </td>
                                <td class="px-2 py-2"><input type="text" wire:model="serviceItems.{{ $idx }}.item_code" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono"></td>
                                <td class="px-2 py-2"><input type="text" wire:model="serviceItems.{{ $idx }}.item_description" class="w-full rounded border border-slate-300 px-2 py-1.5"></td>
                                <td class="px-2 py-2"><input type="number" step="0.01" min="0.01" wire:model.live="serviceItems.{{ $idx }}.qty" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                                <td class="px-2 py-2"><input type="number" step="0.01" min="0" wire:model.live="serviceItems.{{ $idx }}.unit_price" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                                <td class="px-2 py-2 text-right font-semibold tabular-nums">{{ number_format($lineTotal, 0, ',', '.') }}</td>
                                <td class="px-2 py-2 text-center">
                                    <button type="button" wire:click="removeServiceItem({{ $idx }})" class="text-rose-600 font-bold cursor-pointer">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tabel 2: Sparepart --}}
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">2. Sparepart</h2>
                <button type="button" wire:click="addSparepartItem" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">+ Tambah Sparepart</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600 uppercase">
                        <tr>
                            <th class="px-2 py-2 text-left min-w-52">Katalog Sparepart</th>
                            <th class="px-2 py-2 text-left min-w-36">Tipe</th>
                            <th class="px-2 py-2 text-left min-w-28">Kode *</th>
                            <th class="px-2 py-2 text-left min-w-52">Deskripsi Sparepart *</th>
                            <th class="px-2 py-2 text-left w-28">Supplied By</th>
                            <th class="px-2 py-2 text-right w-20">Qty</th>
                            <th class="px-2 py-2 text-right min-w-32">Cost (Rp)</th>
                            <th class="px-2 py-2 text-right min-w-32">Total (Rp)</th>
                            <th class="px-2 py-2 w-8"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sparepartItems as $idx => $row)
                            @php $lineTotal = round((float) ($row['qty'] ?? 0) * (float) ($row['unit_price'] ?? 0), 2); @endphp
                            <tr wire:key="wo-part-{{ $idx }}">
                                <td class="px-2 py-2">
                                    <x-searchable-select
                                        :wire-model="'sparepartItems.' . $idx . '.catalog_item_id'"
                                        :live="true"
                                        :compact="true"
                                        :dropdown-min-width="360"
                                        placeholder="-- Manual --"
                                        search-placeholder="Cari kode / sparepart..."
                                        empty-label="-- Manual --"
                                        :options="$sparepartCatalogs->map(fn ($cat) => [
                                            'value' => $cat->id,
                                            'label' => '[' . $cat->code . '] ' . $cat->name,
                                            'sub' => $cat->category->label() . ' - Rp ' . number_format((float) $cat->default_price, 0, ',', '.'),
                                        ])->values()->all()"
                                    />
                                </td>
                                <td class="px-2 py-2">
                                    <select wire:model="sparepartItems.{{ $idx }}.item_type" class="w-full rounded border border-slate-300 px-1.5 py-1.5 text-xs">
                                        <option value="sparepart">Sparepart</option>
                                        <option value="sparepart_external">Sparepart External</option>
                                    </select>
                                </td>
                                <td class="px-2 py-2"><input type="text" wire:model="sparepartItems.{{ $idx }}.item_code" class="w-full rounded border border-slate-300 px-2 py-1.5 font-mono"></td>
                                <td class="px-2 py-2"><input type="text" wire:model="sparepartItems.{{ $idx }}.item_description" class="w-full rounded border border-slate-300 px-2 py-1.5"></td>
                                <td class="px-2 py-2">
                                    <select wire:model="sparepartItems.{{ $idx }}.supplied_by" class="w-full rounded border border-slate-300 px-1.5 py-1.5">
                                        <option value="WORKSHOP">WORKSHOP</option>
                                        <option value="EXTERNAL">EXTERNAL</option>
                                        <option value="CLIENT">CLIENT</option>
                                    </select>
                                </td>
                                <td class="px-2 py-2"><input type="number" step="0.01" min="0.01" wire:model.live="sparepartItems.{{ $idx }}.qty" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                                <td class="px-2 py-2"><input type="number" step="0.01" min="0" wire:model.live="sparepartItems.{{ $idx }}.unit_price" class="w-full rounded border border-slate-300 px-2 py-1.5 text-right"></td>
                                <td class="px-2 py-2 text-right font-semibold tabular-nums">{{ number_format($lineTotal, 0, ',', '.') }}</td>
                                <td class="px-2 py-2 text-center">
                                    <button type="button" wire:click="removeSparepartItem({{ $idx }})" class="text-rose-600 font-bold cursor-pointer">&times;</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer & Summary --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                <div class="rounded-lg bg-indigo-50 border border-indigo-200 px-4 py-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Terbilang</div>
                    <div class="text-sm font-semibold text-indigo-950 italic mt-0.5">{{ $terbilang }}</div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendor</label>
                        <input type="text" wire:model="vendor_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendor CP</label>
                        <input type="text" wire:model="vendor_cp_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vendor Phone</label>
                        <input type="text" wire:model="vendor_cp_phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notes Work Order</label>
                    <textarea wire:model="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Total Service / Jasa</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($serviceTotal) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Total Sparepart</span><span class="font-semibold tabular-nums">{{ Terbilang::formatCurrency($sparepartTotal) }}</span></div>
                <div class="pt-3 border-t border-slate-200 flex justify-between font-bold text-base text-slate-900">
                    <span>Grand Total WO</span>
                    <span class="text-indigo-700 tabular-nums">{{ Terbilang::formatCurrency($grandTotal) }}</span>
                </div>

                <div class="pt-4 flex flex-wrap justify-end gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                        Simpan ({{ \App\Enums\JobWorkOrderStatus::from($status)->label() }})
                    </button>
                    <button type="button" wire:click="save('approved')" class="px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer">
                        Simpan &amp; Approve (WO)
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
