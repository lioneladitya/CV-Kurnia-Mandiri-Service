@props([
    'wireModel',
    'options' => [],
    'live' => false,
    'placeholder' => '-- Pilih --',
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'emptyLabel' => null,
    'allowEmpty' => true,
    'compact' => false,
    'dropdownMinWidth' => 260,
])

@php
    $normalizedOptions = collect($options)
        ->map(function ($option) {
            return [
                'value' => (string) ($option['value'] ?? ''),
                'label' => (string) ($option['label'] ?? ''),
                'sub' => isset($option['sub']) && $option['sub'] !== '' ? (string) $option['sub'] : null,
            ];
        })
        ->values()
        ->all();

    $wrapperKey = 'ss-' . md5($wireModel . '|' . json_encode($normalizedOptions));
    $entangleExpr = $live
        ? "\$wire.entangle(" . json_encode($wireModel) . ").live"
        : "\$wire.entangle(" . json_encode($wireModel) . ")";
    $triggerId = 'ss-btn-' . substr(md5($wireModel), 0, 10);
    $listboxId = 'ss-list-' . substr(md5($wireModel), 0, 10);
@endphp

<div
    wire:key="{{ $wrapperKey }}"
    x-data="{
        open: false,
        search: '',
        activeIndex: 0,
        value: {{ $entangleExpr }},
        options: @js($normalizedOptions),
        minWidth: {{ (int) $dropdownMinWidth }},
        panelStyle: '',
        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(o =>
                o.label.toLowerCase().includes(q) ||
                (o.sub && o.sub.toLowerCase().includes(q))
            );
        },
        get selectedOption() {
            const current = this.value === null || this.value === undefined ? '' : String(this.value);
            if (!current) return null;
            return this.options.find(o => o.value === current) || null;
        },
        init() {
            this.$watch('search', () => {
                this.activeIndex = 0;
            });
            this._onReposition = () => {
                if (this.open) this.updatePosition();
            };
            window.addEventListener('resize', this._onReposition);
            window.addEventListener('scroll', this._onReposition, true);
        },
        destroy() {
            window.removeEventListener('resize', this._onReposition);
            window.removeEventListener('scroll', this._onReposition, true);
        },
        toggle() {
            if (this.open) {
                this.close(false);
            } else {
                this.openDropdown();
            }
        },
        openDropdown() {
            this.open = true;
            this.search = '';
            const current = this.value === null || this.value === undefined ? '' : String(this.value);
            const idx = this.options.findIndex(o => o.value === current);
            this.activeIndex = idx >= 0 ? idx : 0;
            this.updatePosition();
            this.$nextTick(() => {
                this.updatePosition();
                if (this.$refs.searchInput) {
                    this.$refs.searchInput.focus({ preventScroll: true });
                }
                this.scrollActiveIntoView();
            });
        },
        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            this.search = '';
            if (returnFocus && this.$refs.trigger) {
                this.$refs.trigger.focus({ preventScroll: true });
            }
        },
        select(val) {
            this.value = String(val);
            this.close(true);
        },
        clear() {
            this.value = '';
            this.search = '';
            if (this.open) this.close(false);
        },
        move(delta) {
            const list = this.filtered;
            if (!list.length) return;
            let next = this.activeIndex + delta;
            if (next < 0) next = list.length - 1;
            if (next >= list.length) next = 0;
            this.activeIndex = next;
            this.$nextTick(() => this.scrollActiveIntoView());
        },
        selectActive() {
            const list = this.filtered;
            if (list[this.activeIndex]) {
                this.select(list[this.activeIndex].value);
            }
        },
        scrollActiveIntoView() {
            if (!this.$refs.list) return;
            const el = this.$refs.list.querySelector('[data-index=\'' + this.activeIndex + '\']');
            if (el) el.scrollIntoView({ block: 'nearest' });
        },
        updatePosition() {
            if (!this.$refs.trigger) return;
            const rect = this.$refs.trigger.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const width = Math.min(Math.max(rect.width, this.minWidth), vw - 16);
            let left = rect.left;
            if (left + width > vw - 8) left = vw - width - 8;
            if (left < 8) left = 8;
            const spaceBelow = vh - rect.bottom;
            const spaceAbove = rect.top;
            const openUp = spaceBelow < 260 && spaceAbove > spaceBelow;
            if (openUp) {
                this.panelStyle = `position: fixed; z-index: 70; width: ${width}px; left: ${left}px; bottom: ${vh - rect.top + 4}px; top: auto;`;
            } else {
                this.panelStyle = `position: fixed; z-index: 70; width: ${width}px; left: ${left}px; top: ${rect.bottom + 4}px; bottom: auto;`;
            }
        },
        onOutsideClick(e) {
            if (!this.open) return;
            const inTrigger = this.$refs.trigger && this.$refs.trigger.contains(e.target);
            const inPanel = this.$refs.panel && this.$refs.panel.contains(e.target);
            if (!inTrigger && !inPanel) {
                this.close(false);
            }
        }
    }"
    @mousedown.window="onOutsideClick($event)"
    class="relative w-full"
>
    <button
        type="button"
        id="{{ $triggerId }}"
        x-ref="trigger"
        @click="toggle()"
        @keydown.arrow-down.prevent="open ? move(1) : openDropdown()"
        @keydown.arrow-up.prevent="open ? move(-1) : openDropdown()"
        @keydown.enter.prevent="open ? selectActive() : openDropdown()"
        @keydown.space.prevent="open ? null : openDropdown()"
        @keydown.escape.prevent="close(true)"
        :aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="listbox"
        aria-controls="{{ $listboxId }}"
        class="flex w-full items-center justify-between gap-2 border border-slate-300 bg-white text-left transition-colors focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 {{ $compact ? 'rounded-lg px-2 py-1.5 text-xs' : 'rounded-xl px-3 py-2 text-sm' }}"
    >
        <span
            class="min-w-0 flex-1 truncate"
            :class="selectedOption ? 'text-slate-900 font-medium' : 'text-slate-500'"
            x-text="selectedOption ? selectedOption.label : @js($placeholder)"
        ></span>

        <span class="flex shrink-0 items-center gap-1">
            @if ($allowEmpty)
                <span
                    x-show="selectedOption"
                    x-cloak
                    role="button"
                    tabindex="-1"
                    @click.stop="clear()"
                    @mousedown.stop
                    title="Hapus pilihan"
                    aria-label="Hapus pilihan"
                    class="rounded p-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </span>
            @endif
            <svg
                class="h-4 w-4 text-slate-400 transition-transform duration-150"
                :class="open ? 'rotate-180 text-indigo-600' : ''"
                viewBox="0 0 20 20"
                fill="currentColor"
                aria-hidden="true"
            >
                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
        </span>
    </button>

    <template x-teleport="body">
        <div
            x-ref="panel"
            x-show="open"
            x-cloak
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-[0.98]"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-[0.98]"
            :style="panelStyle"
            class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl ring-1 ring-slate-900/5"
        >
            <div class="border-b border-slate-100 bg-slate-50/70 p-2">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                    </svg>
                    <input
                        x-ref="searchInput"
                        x-model="search"
                        type="text"
                        placeholder="{{ $searchPlaceholder }}"
                        aria-label="{{ $searchPlaceholder }}"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="selectActive()"
                        @keydown.escape.prevent="close(true)"
                        class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-8 pr-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                </div>
            </div>

            <ul
                x-ref="list"
                id="{{ $listboxId }}"
                role="listbox"
                class="max-h-60 overflow-y-auto py-1"
            >
                @if ($allowEmpty && $emptyLabel !== null)
                    <li
                        x-show="search.trim() === ''"
                        role="option"
                        :aria-selected="!value"
                        @click="select('')"
                        class="cursor-pointer px-3 py-2 text-xs transition-colors hover:bg-slate-100"
                        :class="!value ? 'bg-indigo-50 font-semibold text-indigo-800' : 'text-slate-600'"
                    >
                        {{ $emptyLabel }}
                    </li>
                @endif

                <template x-for="(opt, idx) in filtered" :key="opt.value">
                    <li
                        :data-index="idx"
                        role="option"
                        :aria-selected="String(value) === opt.value"
                        @mouseenter="activeIndex = idx"
                        @click="select(opt.value)"
                        class="flex cursor-pointer items-start justify-between gap-2 px-3 py-2 text-left transition-colors"
                        :class="{
                            'bg-indigo-50 text-indigo-900': idx === activeIndex || String(value) === opt.value,
                            'text-slate-700 hover:bg-slate-50': idx !== activeIndex && String(value) !== opt.value
                        }"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-xs" :class="String(value) === opt.value ? 'font-semibold text-indigo-900' : 'font-medium text-slate-800'" x-text="opt.label"></div>
                            <div x-show="opt.sub" class="truncate text-[11px] text-slate-500" x-text="opt.sub"></div>
                        </div>
                        <svg
                            x-show="String(value) === opt.value"
                            class="mt-0.5 h-3.5 w-3.5 shrink-0 text-indigo-600"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                    </li>
                </template>

                <li x-show="filtered.length === 0" class="px-3 py-4 text-center text-xs text-slate-500">
                    Tidak ada hasil ditemukan.
                </li>
            </ul>
        </div>
    </template>
</div>
