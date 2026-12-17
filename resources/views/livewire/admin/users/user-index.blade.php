<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen User</h1>
            <p class="text-sm text-slate-500">Kelola akun Administrator dan Service Advisor yang memiliki akses ke dashboard bengkel.</p>
        </div>
        <button type="button" wire:click="openCreate" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition cursor-pointer">
            + Tambah User
        </button>
    </div>

    <x-inline-alert :success="$feedbackSuccess" :error="$feedbackError" />

    <div class="bg-white rounded-xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, atau no. telepon..." class="sm:col-span-2 rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        <select wire:model.live="roleFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Role</option>
            @foreach ($roles as $r)
                <option value="{{ $r->value }}">{{ $r->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <option value="">Semua Status</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Nama &amp; Email</th>
                        <th class="px-4 py-3 text-left">Role</th>
                        <th class="px-4 py-3 text-left">No. Telepon</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $isCurrentUser = $user->id === auth()->id();
                            $isLastActiveAdmin = $user->isAdmin() && $user->is_active && $activeAdminCount <= 1;
                            $isProtected = $isCurrentUser || $isLastActiveAdmin;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $user->name }}</span>
                                    @if ($isCurrentUser)
                                        <span class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide rounded-full bg-kms-navy-50 text-kms-navy-800 border border-kms-navy-100">
                                            Akun Anda
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 font-mono">{{ $user->email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $user->role->badgeClass() }}">
                                    {{ $user->role->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $user->phone ?: '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($isProtected)
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $user->id }})"
                                        title="Klik untuk mengubah status aktif"
                                        class="px-2.5 py-0.5 text-xs font-semibold rounded-full border transition cursor-pointer {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}"
                                    >
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEdit({{ $user->id }})" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                    Edit
                                </button>
                                @if (! $isProtected)
                                    <button
                                        type="button"
                                        wire:click="delete({{ $user->id }})"
                                        wire:confirm="Hapus akun {{ $user->name }} ({{ $user->email }})? Pengguna ini tidak akan bisa login lagi."
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        disabled
                                        title="{{ $isCurrentUser ? 'Akun yang sedang login tidak dapat dihapus' : 'Administrator aktif terakhir tidak dapat dihapus' }}"
                                        class="text-xs font-medium text-slate-300 cursor-not-allowed"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Tidak ada data user yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">
            {{ $users->links() }}
        </div>
    </div>

    {{-- Modal Tambah / Edit User --}}
    @if ($showModal)
        <div
            @keydown.escape.window="$wire.set('showModal', false)"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $editingId ? 'Edit Data User' : 'Tambah User Baru' }}"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 overflow-y-auto"
        >
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-xl overflow-hidden kms-animate-up">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Data User' : 'Tambah User Baru' }}</h2>
                    <button
                        type="button"
                        wire:click="$set('showModal', false)"
                        aria-label="Tutup modal user"
                        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center text-lg leading-none cursor-pointer"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="user-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                            <input id="user-name" type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            @error('name') <span class="text-xs text-rose-600 mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="user-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                            <input id="user-email" type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            @error('email') <span class="text-xs text-rose-600 mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="user-phone" class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / HP</label>
                            <input id="user-phone" type="text" wire:model="phone" placeholder="08..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            @error('phone') <span class="text-xs text-rose-600 mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="user-role" class="block text-xs font-semibold text-slate-700 mb-1">Role Akses *</label>
                            <select id="user-role" wire:model="role" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                                @endforeach
                            </select>
                            @error('role') <span class="text-xs text-rose-600 mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center pt-5">
                            <label for="user-active" class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                <input id="user-active" type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-indigo-600">
                                <span>Akun Aktif (Bisa Login)</span>
                            </label>
                        </div>

                        <div>
                            <label for="user-password" class="block text-xs font-semibold text-slate-700 mb-1">
                                {{ $editingId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi *' }}
                            </label>
                            <input id="user-password" type="password" wire:model="password" autocomplete="new-password" placeholder="Minimal 6 karakter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                            @error('password') <span class="text-xs text-rose-600 mt-0.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="user-password-confirm" class="block text-xs font-semibold text-slate-700 mb-1">
                                {{ $editingId ? 'Konfirmasi Kata Sandi Baru' : 'Konfirmasi Kata Sandi *' }}
                            </label>
                            <input id="user-password-confirm" type="password" wire:model="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                            {{ $editingId ? 'Perbarui User' : 'Simpan User' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
