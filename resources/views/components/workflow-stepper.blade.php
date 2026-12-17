@props([
    'current' => 'so',
    'salesOrder' => null,
    'jobWorkOrder' => null,
    'workOrder' => null,
    'salesInvoice' => null,
    'receipt' => null,
])

@php
    $steps = [
        [
            'key' => 'wo',
            'number' => 1,
            'label' => 'Work Order (WO)',
            'number_text' => $jobWorkOrder?->wo_number,
            'url' => $jobWorkOrder ? route('admin.wo.show', $jobWorkOrder) : null,
            'active' => $current === 'wo',
        ],
        [
            'key' => 'so',
            'number' => 2,
            'label' => 'Estimasi & SO',
            'number_text' => $salesOrder?->so_number,
            'url' => $salesOrder ? route('admin.sales-orders.show', $salesOrder) : null,
            'active' => $current === 'so',
        ],
        [
            'key' => 'pkb',
            'number' => 3,
            'label' => 'PKB Bengkel',
            'number_text' => $workOrder?->pkb_number,
            'url' => $workOrder ? route('admin.work-orders.show', $workOrder) : null,
            'active' => $current === 'pkb',
        ],
        [
            'key' => 'invoice',
            'number' => 4,
            'label' => 'Sales Invoice',
            'number_text' => $salesInvoice?->invoice_number,
            'url' => $salesInvoice ? route('admin.invoices.show', $salesInvoice) : null,
            'active' => $current === 'invoice',
        ],
        [
            'key' => 'receipt',
            'number' => 5,
            'label' => 'Customer Receipt',
            'number_text' => $receipt?->form_number,
            'url' => $receipt ? route('admin.receipts.show', $receipt) : null,
            'active' => $current === 'receipt',
        ],
    ];
@endphp

<div class="bg-white border border-kms-navy-100/90 rounded-2xl p-4 shadow-2xs">
    <div class="text-[11px] font-bold uppercase tracking-wider text-kms-navy-800/70 mb-3">Rantai Dokumen Bengkel</div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
        @foreach ($steps as $step)
            @php
                $cardClass = $step['active']
                    ? 'border-kms-navy-800 bg-kms-navy-50/90 ring-1 ring-kms-navy-800/25 shadow-xs'
                    : ($step['url'] ? 'border-emerald-200 bg-emerald-50/40 hover:border-kms-navy-600 hover:-translate-y-0.5' : 'border-slate-200 bg-slate-50/70 opacity-75');
                $circleClass = $step['active']
                    ? 'bg-kms-navy-800 text-white shadow-sm'
                    : ($step['url'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600');
            @endphp
            @if ($step['url'])
                <a href="{{ $step['url'] }}" class="flex items-center justify-between gap-2 p-2.5 rounded-xl border transition-all duration-150 {{ $cardClass }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ $circleClass }}">{{ $step['number'] }}</span>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-800 truncate">{{ $step['label'] }}</div>
                            <div class="text-[11px] font-mono text-kms-navy-800 font-bold truncate">{{ $step['number_text'] }}</div>
                        </div>
                    </div>
                    @if (! $step['active'])
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    @endif
                </a>
            @else
                <div class="flex items-center gap-2.5 p-2.5 rounded-xl border {{ $cardClass }}">
                    <span class="w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ $circleClass }}">{{ $step['number'] }}</span>
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-700 truncate">{{ $step['label'] }}</div>
                        <div class="text-[11px] text-slate-400">Belum dibuat</div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
