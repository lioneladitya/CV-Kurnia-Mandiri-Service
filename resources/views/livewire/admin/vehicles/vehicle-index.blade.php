<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Master Kendaraan / Unit</h1>
            <p class="text-sm text-slate-500">Daftar unit kendaraan pelanggan, nomor rangka/mesin, serta riwayat pencatatan KM/ODO.</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer">
            + Tambah Kendaraan
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari No. Polisi, Merk, Tipe, No. Rangka, atau Pemilik..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <div class="w-full sm:w-64">
            <x-searchable-select
                wire-model="customerFilter"
                :live="true"
                placeholder="Semua Pemilik"
                search-placeholder="Cari nama pemilik..."
                empty-label="Semua Pemilik"
                :options="$customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()"
            />
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">No. Polisi</th>
                        <th class="px-4 py-3 text-left">Kendaraan</th>
                        <th class="px-4 py-3 text-left">Pemilik (Pelanggan)</th>
                        <th class="px-4 py-3 text-left">No. Rangka / Mesin</th>
                        <th class="px-4 py-3 text-right">ODO Terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($vehicles as $vehicle)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-indigo-700">{{ $vehicle->plate_number }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $vehicle->brand }} {{ $vehicle->model }}</div>
                                <div class="text-xs text-slate-500">{{ $vehicle->year ?: '-' }} {{ $vehicle->color ? '• ' . $vehicle->color : '' }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800">
                                <div>{{ $vehicle->customer?->name }}</div>
                                @if ($vehicle->end_user_client || $vehicle->driver_name)
                                    <div class="text-xs text-slate-500">
                                        {{ $vehicle->end_user_client ? 'Klien: ' . $vehicle->end_user_client : '' }}
                                        {{ $vehicle->driver_name ? '• Driver: ' . $vehicle->driver_name : '' }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-600">
                                <div>Rangka: {{ $vehicle->chassis_number ?: '-' }}</div>
                                <div>Mesin: {{ $vehicle->engine_number ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-800">
                                {{ number_format($vehicle->last_odometer, 0, ',', '.') }} km
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openOdometerHistory({{ $vehicle->id }})" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 cursor-pointer">Riwayat ODO</button>
                                <button type="button" wire:click="openEdit({{ $vehicle->id }})" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">Edit</button>
                                <button type="button" wire:click="delete({{ $vehicle->id }})" wire:confirm="Hapus kendaraan {{ $vehicle->plate_number }}?" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada data kendaraan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $vehicles->links() }}
        </div>
    </div>

    {{-- Modal Form Kendaraan --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Kendaraan' : 'Tambah Kendaraan Baru' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pemilik (Pelanggan) *</label>
                            <x-searchable-select
                                wire-model="customer_id"
                                placeholder="-- Pilih Pelanggan --"
                                search-placeholder="Cari nama pelanggan..."
                                empty-label="-- Pilih Pelanggan --"
                                :options="$customers->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values()->all()"
                            />
                            @error('customer_id') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Polisi *</label>
                            <input type="text" wire:model="plate_number" placeholder="B 9123 KMT" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase font-mono">
                            @error('plate_number') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">ODO / KM Saat Ini</label>
                            <input type="number" wire:model="last_odometer" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Merk *</label>
                            <input type="text" wire:model="brand" placeholder="Hino / Mitsubishi / Toyota" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('brand') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe / Model *</label>
                            <input type="text" wire:model="model" placeholder="Dutro 130 HD / Innova" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('model') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun</label>
                            <input type="number" wire:model="year" placeholder="2023" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Warna</label>
                            <input type="text" wire:model="color" placeholder="Putih / Hijau" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Rangka (Chassis)</label>
                            <input type="text" wire:model="chassis_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Mesin</label>
                            <input type="text" wire:model="engine_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Klien / Pengguna Unit (End User Client)</label>
                            <input type="text" wire:model="end_user_client" placeholder="Contoh: PT. GLOBAL JET EXPRESS" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Driver / PIC Unit</label>
                            <input type="text" wire:model="driver_name" placeholder="Contoh: Rudi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP Driver</label>
                            <input type="text" wire:model="driver_phone" placeholder="+62 853-..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">Simpan Kendaraan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Riwayat ODO/KM --}}
    @if ($showOdoModal && $odoVehicle)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Riwayat KM / ODO - {{ $odoVehicle->plate_number }}</h3>
                        <p class="text-xs text-slate-500">{{ $odoVehicle->brand }} {{ $odoVehicle->model }} • {{ $odoVehicle->customer?->name }}</p>
                    </div>
                    <button type="button" wire:click="$set('showOdoModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <div class="p-6 space-y-4">
                    <form wire:submit="addOdometerLog" class="grid grid-cols-1 sm:grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">KM / ODO</label>
                            <input type="number" wire:model="newOdometer" min="0" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal</label>
                            <input type="date" wire:model="newOdometerDate" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">+ Catat ODO</button>
                        </div>
                        <div class="sm:col-span-3">
                            <input type="text" wire:model="newOdometerNotes" placeholder="Catatan (opsional)..." class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        </div>
                    </form>

                    <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl">
                        @forelse ($odoVehicle->odometerLogs as $log)
                            <div class="px-4 py-2.5 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-slate-900 tabular-nums">{{ number_format($log->odometer, 0, ',', '.') }} km</span>
                                    <span class="text-slate-500 ml-2">{{ $log->notes ?: $log->source_type }}</span>
                                </div>
                                <span class="text-slate-400">{{ $log->recorded_at->format('d/m/Y') }}</span>
                            </div>
                        @empty
                            <div class="px-4 py-6 text-center text-xs text-slate-400">Belum ada riwayat KM/ODO.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
