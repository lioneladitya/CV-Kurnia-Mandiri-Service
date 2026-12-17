<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Master Pelanggan</h1>
            <p class="text-sm text-slate-500">Data pelanggan perusahaan/armada maupun perorangan beserta syarat pembayaran default.</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer">
            + Tambah Pelanggan
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode, nama pelanggan, PIC, atau no. telepon..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="typeFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Tipe</option>
            <option value="company">Perusahaan / Armada</option>
            <option value="individual">Perorangan</option>
        </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Pelanggan</th>
                        <th class="px-4 py-3 text-left">PIC &amp; Kontak</th>
                        <th class="px-4 py-3 text-left">Terms</th>
                        <th class="px-4 py-3 text-center">Unit</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-700">{{ $customer->code }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($customer->logo_path)
                                        <img src="{{ route('admin.customers.logo', $customer) }}" alt="{{ $customer->name }}" class="w-9 h-9 rounded-lg object-contain border border-slate-200 bg-white p-0.5 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-400 shrink-0">
                                            {{ strtoupper(mb_substr($customer->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-900">{{ $customer->name }}</div>
                                        <div class="text-xs text-slate-500 truncate max-w-xs">{{ $customer->address ?: '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>{{ $customer->pic_name ?: '-' }}</div>
                                <div class="text-slate-400">{{ $customer->phone ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $customer->default_terms }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-700">{{ $customer->vehicles_count }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full border {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                    {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $customer->id }})" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">Edit</button>
                                <button type="button" wire:click="delete({{ $customer->id }})" wire:confirm="Hapus pelanggan {{ $customer->name }}?" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $customers->links() }}
        </div>
    </div>

    {{-- Modal Form --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Pelanggan *</label>
                            <input type="text" wire:model="code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Pelanggan *</label>
                            <select wire:model="customer_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="company">Perusahaan / Armada</option>
                                <option value="individual">Perorangan</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Pelanggan *</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">PIC / Kontak Utama</label>
                            <input type="text" wire:model="pic_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / HP</label>
                            <input type="text" wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. Fax</label>
                            <input type="text" wire:model="fax" placeholder="+62 21 ..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                            <input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('email') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Default Terms *</label>
                            <input type="text" wire:model="default_terms" placeholder="1/30 n/30 atau COD" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">NPWP</label>
                            <input type="text" wire:model="npwp" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="flex items-center pt-5">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-indigo-600">
                                <span>Pelanggan Aktif</span>
                            </label>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Logo Perusahaan Klien (Tampil di Kop Surat Work Order)</label>
                            <div class="flex flex-wrap items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
                                @if ($existingLogoPath && $editingId)
                                    <img src="{{ route('admin.customers.logo', $editingId) }}" alt="Logo Klien" class="h-12 w-auto rounded border border-slate-200 bg-white p-1">
                                    <button type="button" wire:click="removeLogo" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Logo</button>
                                @endif
                                <input type="file" wire:model="logoUpload" accept="image/*" class="flex-1 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            </div>
                            @error('logoUpload') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                            <textarea wire:model="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
                            <textarea wire:model="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">Simpan Pelanggan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
