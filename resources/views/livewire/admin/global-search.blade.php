<div class="relative" x-data="{ open: false }" @click.away="open = false">
    <div class="relative">
        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input
            type="text"
            wire:model.live.debounce.250ms="query"
            @focus="open = true"
            @input="open = true"
            placeholder="Cari Nopol, No. Dokumen (SO/PKB/INV/CR), PO/WO, Pelanggan..."
            class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200 bg-slate-50/80 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-kms-navy-800 focus:ring-2 focus:ring-kms-navy-800/15 focus:outline-none transition"
        >
        @if ($query !== '')
            <button type="button" wire:click="clear" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </div>

    @if ($hasQuery)
        <div x-show="open" class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-50 max-h-96 overflow-y-auto divide-y divide-slate-100">
            @if ($totalHits === 0)
                <div class="p-4 text-xs text-slate-500 text-center">Tidak ada hasil untuk "{{ $query }}".</div>
            @else
                @if ($results['vehicles']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Kendaraan / Nopol</div>
                        @foreach ($results['vehicles'] as $vehicle)
                            <a href="{{ route('admin.vehicles.index', ['search' => $vehicle->plate_number]) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-kms-navy-50 text-xs">
                                <span><strong class="font-mono text-kms-navy-800">{{ $vehicle->plate_number }}</strong> — {{ $vehicle->brand }} {{ $vehicle->model }}</span>
                                <span class="text-slate-500 truncate ml-2">{{ $vehicle->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['salesOrders']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Estimasi &amp; Sales Order</div>
                        @foreach ($results['salesOrders'] as $so)
                            <a href="{{ route('admin.sales-orders.show', $so) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span><strong class="font-mono text-slate-900">{{ $so->so_number }}</strong> ({{ $so->vehicle_plate_snapshot }})</span>
                                <span class="text-slate-500 truncate ml-2">{{ $so->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['jobWorkOrders']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Work Order (WO)</div>
                        @foreach ($results['jobWorkOrders'] as $wo)
                            <a href="{{ route('admin.wo.show', $wo) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span><strong class="font-mono text-slate-900">{{ $wo->wo_number }}</strong> ({{ $wo->vehicle_plate_snapshot }})</span>
                                <span class="text-slate-500 truncate ml-2">{{ $wo->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['workOrders']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">PKB Bengkel</div>
                        @foreach ($results['workOrders'] as $pkb)
                            <a href="{{ route('admin.work-orders.show', $pkb) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span><strong class="font-mono text-slate-900">{{ $pkb->pkb_number }}</strong> ({{ $pkb->vehicle_plate_snapshot }})</span>
                                <span class="text-slate-500 truncate ml-2">{{ $pkb->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['invoices']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Sales Invoice</div>
                        @foreach ($results['invoices'] as $inv)
                            <a href="{{ route('admin.invoices.show', $inv) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span><strong class="font-mono text-slate-900">{{ $inv->invoice_number }}</strong> ({{ $inv->vehicle_plate_snapshot }})</span>
                                <span class="text-slate-500 truncate ml-2">{{ $inv->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['receipts']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Customer Receipt</div>
                        @foreach ($results['receipts'] as $cr)
                            <a href="{{ route('admin.receipts.show', $cr) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span><strong class="font-mono text-slate-900">{{ $cr->form_number }}</strong> {{ $cr->memo ? '(' . $cr->memo . ')' : '' }}</span>
                                <span class="text-slate-500 truncate ml-2">{{ $cr->customer?->name }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($results['customers']->isNotEmpty())
                    <div class="p-2">
                        <div class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pelanggan</div>
                        @foreach ($results['customers'] as $customer)
                            <a href="{{ route('admin.customers.index', ['search' => $customer->name]) }}" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-indigo-50 text-xs">
                                <span class="font-medium text-slate-900">{{ $customer->name }}</span>
                                <span class="font-mono text-slate-500">{{ $customer->code }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
