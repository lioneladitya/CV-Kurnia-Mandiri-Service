@props(['success' => null, 'error' => null])

@if ($success || $error)
    <div class="space-y-2">
        @if ($success)
            <div
                wire:key="inline-success-{{ md5($success) }}"
                x-data="{ open: true }"
                x-show="open"
                x-transition
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3 shadow-2xs kms-animate-up"
                role="status"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="w-4.5 h-4.5 text-emerald-600 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ $success }}</span>
                </div>
                <button type="button" @click="open = false" aria-label="Tutup notifikasi sukses" class="text-emerald-600 hover:text-emerald-900 text-lg leading-none cursor-pointer">&times;</button>
            </div>
        @endif

        @if ($error)
            <div
                wire:key="inline-error-{{ md5($error) }}"
                x-data="{ open: true }"
                x-show="open"
                x-transition
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-center justify-between gap-3 shadow-2xs kms-animate-up"
                role="alert"
            >
                <div class="flex items-center gap-2.5">
                    <svg class="w-4.5 h-4.5 text-rose-600 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ $error }}</span>
                </div>
                <button type="button" @click="open = false" aria-label="Tutup notifikasi galat" class="text-rose-600 hover:text-rose-900 text-lg leading-none cursor-pointer">&times;</button>
            </div>
        @endif
    </div>
@endif
