@use('App\Helpers\Terbilang')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Katalog Jasa &amp; Sparepart</h1>
            <p class="text-sm text-slate-500">Daftar kode item, kategori jasa/sparepart, harga jual default, dan penanda Serial Number.</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer">
            + Tambah Item Katalog
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari kode item atau nama jasa/sparepart..." class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="categoryFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Item</th>
                        <th class="px-4 py-3 text-left">Nama / Deskripsi</th>
                        <th class="px-4 py-3 text-center">Kategori</th>
                        <th class="px-4 py-3 text-center">Satuan</th>
                        <th class="px-4 py-3 text-right">Harga Default</th>
                        <th class="px-4 py-3 text-center">Wajib S/N</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-bold text-slate-800">{{ $item->code }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $item->category->badgeClass() }}">{{ $item->category->label() }}</span>
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-slate-600">{{ $item->unit }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($item->default_price) }}</td>
                            <td class="px-4 py-3 text-center text-xs">
                                @if ($item->requires_serial_number)
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Ya (S/N)</span>
                                @else
                                    <span class="text-slate-400">Tidak</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button type="button" wire:click="openEdit({{ $item->id }})" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">Edit</button>
                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus item {{ $item->code }}?" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada item katalog.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $items->links() }}
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Item Katalog' : 'Tambah Item Katalog' }}</h3>
                    <button type="button" wire:click="$set('showModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Item *</label>
                            <input type="text" wire:model="code" placeholder="SP-BAN-001" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                            @error('code') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                            <select wire:model="category" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama / Deskripsi Item *</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan *</label>
                            <input type="text" wire:model="unit" placeholder="PCS / SET / JASA" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual Default (Rp) *</label>
                            <input type="number" step="0.01" min="0" wire:model="default_price" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="sm:col-span-2 flex items-center gap-6">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                <input type="checkbox" wire:model="requires_serial_number" class="rounded border-slate-300 text-indigo-600">
                                <span>Perlu pencatatan Serial Number di PKB (Ban/Aki/Part)</span>
                            </label>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">Simpan Item</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
