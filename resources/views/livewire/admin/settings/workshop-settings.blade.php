<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Bengkel, Rekening Bank &amp; SA</h1>
        <p class="text-sm text-slate-500">Kelola identitas kop surat bengkel, daftar rekening penerima pembayaran, dan Service Advisor.</p>
    </div>

    {{-- Tabs --}}
    <div class="border-b border-slate-200 flex gap-5 sm:gap-6 text-sm font-semibold overflow-x-auto">
        <button type="button" wire:click="$set('activeTab', 'profile')"
            class="pb-3 border-b-2 transition cursor-pointer whitespace-nowrap shrink-0 {{ $activeTab === 'profile' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            Profil &amp; Kop Bengkel
        </button>
        <button type="button" wire:click="$set('activeTab', 'banks')"
            class="pb-3 border-b-2 transition cursor-pointer whitespace-nowrap shrink-0 {{ $activeTab === 'banks' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            Rekening Bank ({{ $banksCount }})
        </button>
        <button type="button" wire:click="$set('activeTab', 'advisors')"
            class="pb-3 border-b-2 transition cursor-pointer whitespace-nowrap shrink-0 {{ $activeTab === 'advisors' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            Service Advisor ({{ $advisorsCount }})
        </button>
    </div>

    {{-- Tab 1: Profile --}}
    @if ($activeTab === 'profile')
        <form wire:submit="saveProfile" class="bg-white rounded-xl border border-slate-200 p-6 shadow-2xs space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bengkel *</label>
                    <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @error('name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tagline / Bidang Usaha</label>
                    <input type="text" wire:model="tagline" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap</label>
                    <textarea wire:model="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kota</label>
                    <input type="text" wire:model="city" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon</label>
                    <input type="text" wire:model="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Bengkel</label>
                    <input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NPWP</label>
                    <input type="text" wire:model="npwp" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Default Terms</label>
                    <input type="text" wire:model="default_terms" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Default PPN / Tax (%)</label>
                    <input type="number" step="0.01" wire:model="default_tax_percent" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Default Prepared By</label>
                    <input type="text" wire:model="default_prepared_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Default Approved By</label>
                    <input type="text" wire:model="default_approved_by" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Logo Bengkel (untuk Kop Surat &amp; PDF)</label>
                    <div class="flex flex-wrap items-center gap-4">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo Bengkel" width="120" height="56" class="h-14 w-auto rounded border border-slate-200 p-1 bg-white">
                        @endif
                        <input type="file" wire:model="logo" accept="image/*" class="text-xs text-slate-600">
                    </div>
                    @error('logo') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Kaki PDF</label>
                    <textarea wire:model="pdf_footer_note" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold cursor-pointer">
                    Simpan Pengaturan Bengkel
                </button>
            </div>
        </form>
    @endif

    {{-- Tab 2: Bank Accounts --}}
    @if ($activeTab === 'banks')
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Daftar Rekening Bank Penerima</h2>
                <button type="button" wire:click="openCreateBank" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer shrink-0">+ Tambah Rekening</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Kode Akun / Bank</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">No. Rekening</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Atas Nama</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Default</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($banks as $bank)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                    @if ($bank->account_code)
                                        <div class="font-mono text-xs text-indigo-700">{{ $bank->account_code }}</div>
                                    @endif
                                    <div class="whitespace-nowrap">{{ $bank->bank_name }} <span class="text-xs text-slate-500 font-normal">{{ $bank->branch }}</span></div>
                                </td>
                                <td class="px-4 py-3 font-mono text-slate-700 whitespace-nowrap">{{ $bank->account_number }}</td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $bank->account_holder }}</td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if ($bank->is_default)
                                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-indigo-50 text-indigo-700">Utama</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center text-xs whitespace-nowrap">{{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('admin.bank-statement.pdf', ['bank_account_id' => $bank->id]) }}" target="_blank" class="text-xs font-semibold text-emerald-600 hover:underline">Surat Pernyataan</a>
                                    <button type="button" wire:click="openEditBank({{ $bank->id }})" class="text-xs font-semibold text-indigo-600 cursor-pointer">Edit</button>
                                    <button type="button" wire:click="deleteBank({{ $bank->id }})" wire:confirm="Hapus rekening ini?" class="text-xs font-semibold text-rose-600 cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada rekening bank.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tab 3: Service Advisors --}}
    @if ($activeTab === 'advisors')
        <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
            <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-slate-900">Daftar Service Advisor (SA)</h2>
                <button type="button" wire:click="openCreateSa" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer shrink-0">+ Tambah SA</button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Kode</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Nama Service Advisor</th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">Telepon / Email</th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($advisors as $sa)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold whitespace-nowrap">{{ $sa->code }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">{{ $sa->name }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">{{ $sa->phone ?: '-' }} {{ $sa->email ? '• ' . $sa->email : '' }}</td>
                                <td class="px-4 py-3 text-center text-xs whitespace-nowrap">{{ $sa->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <button type="button" wire:click="openEditSa({{ $sa->id }})" class="text-xs font-semibold text-indigo-600 cursor-pointer">Edit</button>
                                    <button type="button" wire:click="deleteSa({{ $sa->id }})" wire:confirm="Hapus Service Advisor ini?" class="text-xs font-semibold text-rose-600 cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada Service Advisor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Bank Modal --}}
    @if ($showBankModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingBankId ? 'Edit Rekening Bank' : 'Tambah Rekening Bank' }}</h3>
                    <button type="button" wire:click="$set('showBankModal', false)" class="text-slate-400 cursor-pointer">&times;</button>
                </div>
                <form wire:submit="saveBank" class="p-6 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Akun Bank (Opsional)</label>
                        <input type="text" wire:model="account_code" placeholder="1000.06-MANDIRI" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Bank / Kas *</label>
                        <input type="text" wire:model="bank_name" placeholder="BCA / Mandiri / Kas Tunai" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">No. Rekening *</label>
                        <input type="text" wire:model="account_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Atas Nama *</label>
                        <input type="text" wire:model="account_holder" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cabang</label>
                        <input type="text" wire:model="branch" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" wire:model="bank_is_default" class="rounded border-slate-300 text-indigo-600"> Jadikan Rekening Utama
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" wire:model="bank_is_active" class="rounded border-slate-300 text-indigo-600"> Aktif
                        </label>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showBankModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- SA Modal --}}
    @if ($showSaModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingSaId ? 'Edit Service Advisor' : 'Tambah Service Advisor' }}</h3>
                    <button type="button" wire:click="$set('showSaModal', false)" class="text-slate-400 cursor-pointer">&times;</button>
                </div>
                <form wire:submit="saveSa" class="p-6 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kode SA *</label>
                        <input type="text" wire:model="sa_code" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" wire:model="sa_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Telepon</label>
                        <input type="text" wire:model="sa_phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" wire:model="sa_email" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 pt-1">
                        <input type="checkbox" wire:model="sa_is_active" class="rounded border-slate-300 text-indigo-600"> SA Aktif
                    </label>
                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showSaModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-sm cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold cursor-pointer">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
