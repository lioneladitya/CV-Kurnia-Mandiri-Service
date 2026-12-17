<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
    <div class="space-y-2">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-kms-navy-50 text-kms-navy-800 border border-kms-navy-100 text-xs font-semibold">
            Lacak Progres Bengkel
        </span>
        <h3 class="font-heading text-xl sm:text-2xl font-bold text-slate-900">
            Cek Status Pengerjaan Kendaraan
        </h3>
        <p class="text-sm text-slate-600 leading-relaxed">
            Masukkan Nomor Polisi kendaraan atau Nomor WO / PKB untuk memantau tahap pengerjaan unit Anda secara langsung.
        </p>
    </div>

    <form wire:submit="checkStatus" class="space-y-3" novalidate>
        <label for="service-status-query" class="block text-xs font-semibold text-slate-700">
            Nomor Polisi atau Nomor WO / PKB
        </label>
        <div class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <input
                    id="service-status-query"
                    type="text"
                    wire:model="query"
                    placeholder="Contoh: B 9858 SCP atau WO 2026/89242"
                    class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50/70 px-4 py-2.5 text-sm font-mono text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:bg-white focus:border-kms-navy-800 focus:outline-none transition"
                >
            </div>
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="min-h-[44px] px-5 py-2.5 rounded-xl kms-btn-primary kms-shine text-sm font-semibold shadow-xs inline-flex items-center justify-center gap-2 shrink-0"
            >
                <span wire:loading.remove wire:target="checkStatus">Periksa Status</span>
                <span wire:loading.inline-flex wire:target="checkStatus" class="items-center gap-2">
                    <svg class="w-4 h-4 animate-spin" aria-hidden="true" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    <span>Mencari...</span>
                </span>
            </button>
        </div>

        @error('query')
            <div class="kms-animate-up flex items-center gap-2 text-xs text-kms-red-600 font-medium pt-0.5" role="alert">
                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $message }}</span>
            </div>
        @enderror
    </form>

    {{-- Loading State (Skeleton Shimmer) --}}
    <div wire:loading wire:target="checkStatus" class="w-full rounded-xl border border-kms-navy-100 bg-kms-navy-50/50 p-4 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div class="h-4 w-36 rounded-md kms-shimmer"></div>
            <div class="h-5 w-24 rounded-full kms-shimmer"></div>
        </div>
        <div class="h-2.5 w-3/4 rounded-md kms-shimmer"></div>
        <div class="text-xs font-medium text-kms-navy-800">
            Memeriksa data pengerjaan kendaraan di sistem bengkel...
        </div>
    </div>

    {{-- Result States --}}
    <div wire:loading.remove wire:target="checkStatus">
        @if (! $hasSearched)
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/80 p-4 text-xs text-slate-600 space-y-1">
                <div class="font-semibold text-slate-800">Informasi yang ditampilkan bersifat publik dan aman</div>
                <p>Pencarian hanya menampilkan Nomor Polisi, tipe unit, tahap pengerjaan bengkel, dan waktu pembaruan terakhir.</p>
            </div>
        @elseif (count($results) === 0)
            <div class="kms-animate-up rounded-xl border border-amber-200 bg-amber-50 p-5 space-y-3">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-amber-700 shrink-0 mt-0.5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="space-y-1">
                        <div class="text-sm font-bold text-slate-900">Data pengerjaan tidak ditemukan</div>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            Periksa kembali penulisan Nomor Polisi atau Nomor WO / PKB Anda, atau hubungi Service Advisor kami melalui WhatsApp.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <a href="{{ $whatsappConsultUrl }}" target="_blank" rel="noopener noreferrer"
                       class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                        Tanya via WhatsApp
                    </a>
                    <button type="button" wire:click="resetSearch"
                            class="min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                        Cari Ulang
                    </button>
                </div>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($results as $idx => $res)
                    <div style="animation-delay: {{ $idx * 80 }}ms" class="kms-animate-up rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-base font-bold text-slate-900">{{ $res['plate_number'] }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-[11px] font-semibold text-kms-navy-800">{{ $res['document_number'] }}</span>
                                </div>
                                <div class="text-xs text-slate-600 mt-1">{{ $res['vehicle_type'] }} ({{ $res['document_type'] }})</div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $res['stage_step'] >= 4 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-kms-navy-100 text-kms-navy-900 border border-kms-navy-200' }}">
                                {{ $res['status_label'] }}
                            </span>
                        </div>

                        {{-- 4-Step Safe Progress Indicator --}}
                        <div class="grid grid-cols-4 gap-2 pt-1">
                            @foreach ([1 => 'Administrasi', 2 => 'Antrian', 3 => 'Dikerjakan', 4 => 'Selesai'] as $stepNo => $stepName)
                                @php
                                    $reached = $res['stage_step'] >= $stepNo;
                                    $isCurrentActive = $res['stage_step'] === $stepNo && $res['stage_step'] < 4;
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
                                        @if ($reached)
                                            <div style="animation-delay: {{ ($stepNo - 1) * 90 }}ms" class="h-full w-full rounded-full kms-progress-fill {{ $res['stage_step'] >= 4 ? 'bg-emerald-500' : 'bg-kms-navy-800' }}"></div>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] font-medium {{ $reached ? 'text-slate-900 font-semibold' : 'text-slate-400' }}">
                                        @if ($isCurrentActive)
                                            <span class="w-2 h-2 rounded-full bg-kms-navy-800 kms-step-pulse shrink-0" aria-hidden="true"></span>
                                        @endif
                                        <span>{{ $stepName }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="text-[11px] text-slate-500 border-t border-slate-200/80 pt-2.5 flex items-center justify-between gap-2">
                            <span>Pembaruan Terakhir: <strong class="text-slate-700">{{ $res['updated_at_display'] }}</strong></span>
                            <button type="button" wire:click="resetSearch" class="text-kms-navy-800 font-semibold hover:underline">Reset</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
