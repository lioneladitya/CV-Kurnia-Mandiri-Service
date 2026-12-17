@use('App\Helpers\Terbilang')
<x-layouts.admin title="Dashboard Bengkel">
    <div class="space-y-6">
        {{-- Hero Executive Header Card --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#1252CC] via-[#1B68E8] to-[#4A96F5] text-white p-6 sm:p-7 shadow-xl shadow-kms-navy-800/20 kms-animate-up">
            <div class="absolute top-0 inset-x-0 h-1.5 kms-brand-bar"></div>
            <div class="absolute inset-0 kms-grid-bg pointer-events-none"></div>
            <div class="absolute -top-20 -left-16 w-72 h-72 rounded-full bg-white/20 blur-3xl kms-hero-glow pointer-events-none"></div>
            <div class="absolute -right-20 -bottom-24 w-80 h-80 rounded-full bg-sky-200/20 blur-3xl kms-hero-glow pointer-events-none" style="animation-delay: 2.5s;"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-white">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/18 border border-white/30 backdrop-blur-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-200 animate-pulse"></span>
                            {{ $setting->name }}
                        </span>
                        <span class="text-blue-100">{{ now()->translatedFormat('l, d F Y') }}</span>
                    </div>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-white">Dashboard Operasional Bengkel</h1>
                    <p class="text-xs sm:text-sm text-blue-50 max-w-2xl leading-relaxed">
                        Selamat bertugas, <strong class="text-white">{{ auth()->user()->name ?? 'Admin' }}</strong> — pantau unit aktif, kelengkapan berkas penagihan WO, piutang berjalan, dan pemasukan bulan {{ now()->translatedFormat('F Y') }}.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="{{ route('admin.wo.create') }}" class="kms-shine px-4 py-2.5 rounded-xl bg-white hover:bg-blue-50 text-kms-navy-800 text-xs font-bold shadow-md inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        Buat Work Order (WO)
                    </a>
                    <a href="{{ route('admin.sales-orders.create') }}" class="px-4 py-2.5 rounded-xl bg-white/18 hover:bg-white/28 border border-white/30 text-white text-xs font-semibold backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5">
                        + Estimasi / SO
                    </a>
                    <a href="{{ route('admin.receipts.create') }}" class="kms-shine px-4 py-2.5 rounded-xl bg-sky-400/30 hover:bg-sky-400/45 border border-white/35 text-white text-xs font-semibold shadow-sm backdrop-blur-xs transition-all duration-150 hover:-translate-y-0.5">
                        + Catat Pembayaran
                    </a>
                </div>
            </div>
        </section>

        {{-- 4 KPI Executive Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <a href="{{ route('admin.work-orders.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-kms-navy-100/90 p-5 shadow-2xs kms-card kms-animate-up kms-delay-1">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-kms-navy-800 to-kms-navy-600"></div>
                <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-kms-navy-100/80 blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                <div class="relative flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">PKB Aktif (Unit Dikerjakan)</span>
                    <span class="p-2 rounded-xl bg-kms-navy-50 text-kms-navy-800 group-hover:bg-kms-navy-800 group-hover:text-white group-hover:scale-110 transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                    </span>
                </div>
                <div class="relative mt-3 flex items-baseline gap-2">
                    <span class="kms-figure text-3xl font-bold text-slate-900">{{ $activePkbCount }}</span>
                    <span class="text-xs font-medium text-slate-400">unit</span>
                </div>
                <div class="relative mt-2 flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-kms-navy-600"></span>
                    <span>{{ $completedPkbPendingInvoiceCount }} PKB selesai menunggu faktur</span>
                </div>
            </a>

            <a href="{{ route('admin.invoices.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-kms-navy-100/90 p-5 shadow-2xs kms-card kms-animate-up kms-delay-2">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-kms-red-600 to-kms-red-500"></div>
                <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-kms-red-100/70 blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                <div class="relative flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Piutang (Owing)</span>
                    <span class="p-2 rounded-xl bg-kms-red-50 text-kms-red-600 group-hover:bg-kms-red-600 group-hover:text-white group-hover:scale-110 transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                    </span>
                </div>
                <div class="relative mt-3 kms-figure text-2xl font-bold text-kms-red-600">{{ Terbilang::formatCurrency($totalOwing) }}</div>
                <div class="relative mt-2 flex items-center justify-between gap-2 text-xs text-slate-500">
                    <span>{{ $unpaidInvoicesCount }} faktur belum lunas</span>
                    @if ($overdueInvoicesCount > 0)
                        <span class="px-2 py-0.5 rounded-full bg-kms-red-100 text-kms-red-700 text-[10px] font-bold">{{ $overdueInvoicesCount }} jatuh tempo</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('admin.receipts.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-kms-navy-100/90 p-5 shadow-2xs kms-card kms-animate-up kms-delay-3">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-emerald-600 to-emerald-400"></div>
                <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-emerald-100/80 blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                <div class="relative flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pemasukan Bulan Ini</span>
                    <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white group-hover:scale-110 transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="relative mt-3 kms-figure text-2xl font-bold text-emerald-700">{{ Terbilang::formatCurrency($monthlyIncome) }}</div>
                <div class="relative mt-2 space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>Dari {{ $monthlyReceiptsCount }} kuitansi</span>
                        <span class="font-semibold text-emerald-700">Rasio {{ $collectionRate }}%</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-emerald-400 kms-progress-fill" style="width: {{ $collectionRate }}%;"></div>
                    </div>
                </div>
            </a>

            <a href="{{ route('admin.wo.index') }}" class="group relative overflow-hidden bg-white rounded-2xl border border-kms-navy-100/90 p-5 shadow-2xs kms-card kms-animate-up kms-delay-4">
                <div class="absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-sky-500 to-blue-400"></div>
                <div class="absolute -right-8 -top-8 w-24 h-24 rounded-full bg-sky-100/80 blur-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                <div class="relative flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">WO &amp; Estimasi Aktif</span>
                    <span class="p-2 rounded-xl bg-sky-50 text-sky-600 group-hover:bg-sky-500 group-hover:text-white group-hover:scale-110 transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                </div>
                <div class="relative mt-3 flex items-baseline gap-2">
                    <span class="kms-figure text-3xl font-bold text-slate-900">{{ $activeWoCount }}</span>
                    <span class="text-xs font-medium text-slate-500">WO • {{ $pendingSoCount }} SO pending</span>
                </div>
                <div class="relative mt-2 flex items-center gap-1.5 text-xs text-slate-500">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                    <span>{{ $incompleteBillingCount }} WO butuh kelengkapan berkas tagih</span>
                </div>
            </a>
        </section>

        {{-- 5-Stage Blue Spectrum Document Pipeline Bar --}}
        <section class="bg-white rounded-2xl border border-kms-navy-100/90 p-4 sm:p-5 shadow-2xs kms-animate-up kms-delay-2">
            <div class="flex items-center justify-between mb-3.5">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-kms-navy-800"></span>
                    <h2 class="font-display text-xs font-bold uppercase tracking-wider text-kms-navy-900">Pipeline Dokumen Berantai CV. Kurnia Mandiri Service</h2>
                </div>
                <span class="text-[11px] text-slate-400 hidden sm:inline">Klik tahap untuk mengelola dokumen</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                @foreach ([
                    ['1', 'Work Order (WO)', $pipelineCounts['wo'], 'dokumen WO', route('admin.wo.index'), 'bg-gradient-to-br from-[#1248B8] to-[#1257E3]'],
                    ['2', 'Estimasi & SO', $pipelineCounts['so'], 'pesanan SO', route('admin.sales-orders.index'), 'bg-gradient-to-br from-[#1552C8] to-[#1B63D6]'],
                    ['3', 'PKB Bengkel', $pipelineCounts['pkb'], 'perintah kerja', route('admin.work-orders.index'), 'bg-gradient-to-br from-[#1D63ED] to-[#3B82F6]'],
                    ['4', 'Sales Invoice', $pipelineCounts['invoice'], 'faktur terbit', route('admin.invoices.index'), 'bg-gradient-to-br from-[#2563EB] to-[#38BDF8]'],
                    ['5', 'Cust. Receipt', $pipelineCounts['receipt'], 'kuitansi bayar', route('admin.receipts.index'), 'bg-gradient-to-br from-[#0284C7] to-[#38BDF8]'],
                ] as $stageIdx => [$num, $label, $count, $unit, $href, $badgeBg])
                    <a href="{{ $href }}" class="group relative flex items-center gap-3 p-3 rounded-xl border border-kms-navy-100 bg-kms-navy-50/55 hover:bg-kms-navy-100/70 hover:border-kms-navy-600/50 hover:shadow-sm transition-all duration-200 hover:-translate-y-0.5">
                        <span class="w-8.5 h-8.5 rounded-xl {{ $badgeBg }} text-white font-display text-xs font-bold flex items-center justify-center shrink-0 shadow-xs group-hover:scale-110 transition-transform duration-200">
                            {{ $num }}
                        </span>
                        <div class="min-w-0">
                            <div class="font-display text-xs font-bold text-slate-800 truncate group-hover:text-kms-navy-800">{{ $label }}</div>
                            <div class="text-[11px] text-slate-500 tabular-nums"><strong class="text-kms-navy-900">{{ $count }}</strong> {{ $unit }}</div>
                        </div>
                        @if ($stageIdx < 4)
                            <span class="hidden lg:flex absolute -right-2.5 top-1/2 -translate-y-1/2 z-10 w-4 h-4 rounded-full bg-white border border-kms-navy-100 text-kms-navy-700 items-center justify-center text-[9px] shadow-2xs pointer-events-none">&rsaquo;</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Analytics Row: 6-Month Chart + Incomplete Billing Dossier --}}
        <section class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            {{-- 6-Month Bar Chart: Tagihan vs Pemasukan --}}
            <div class="xl:col-span-7 bg-white rounded-2xl border border-kms-navy-100/90 p-5 shadow-2xs flex flex-col justify-between kms-animate-up kms-delay-3">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">Tren Tagihan vs Pemasukan (6 Bulan Terakhir)</h2>
                        <p class="text-xs text-slate-500">Perbandingan total Sales Invoice terbit dan pelunasan Customer Receipt</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-xs bg-kms-navy-800"></span>
                            Tagihan Invoice
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span>
                            Pemasukan
                        </span>
                    </div>
                </div>

                <div class="pt-6 pb-2">
                    <div class="relative h-52 flex items-end justify-between gap-2 sm:gap-4 px-2 border-b border-slate-200">
                        {{-- Subtle Horizontal Guide Lines --}}
                        <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                            <div class="border-t border-dashed border-slate-100 w-full"></div>
                            <div class="border-t border-dashed border-slate-100 w-full"></div>
                            <div class="border-t border-dashed border-slate-100 w-full"></div>
                            <div class="border-t border-dashed border-slate-100 w-full"></div>
                        </div>

                        @foreach ($monthlyTrend as $idx => $month)
                            <div class="relative z-10 flex-1 h-full flex flex-col items-center justify-end group">
                                {{-- Hover Tooltip --}}
                                <div class="opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 pointer-events-none transition-all duration-150 absolute -top-2 z-20 bg-[#1248B8] text-white text-[10px] rounded-xl px-3 py-2 shadow-xl border border-white/25 whitespace-nowrap">
                                    <div class="font-bold text-blue-100 mb-0.5">{{ $month['label'] }}</div>
                                    <div>Tagihan: {{ Terbilang::formatCurrency($month['invoiced']) }}</div>
                                    <div class="text-emerald-200">Masuk: {{ Terbilang::formatCurrency($month['paid']) }}</div>
                                </div>

                                <div class="w-full h-full flex items-end justify-center gap-1.5 px-1">
                                    <div class="w-3.5 sm:w-5 rounded-t-md bg-gradient-to-t from-[#1257E3] via-[#2B77EE] to-[#60A5FA] shadow-xs kms-bar-grow transition-all duration-200 group-hover:brightness-110"
                                         style="height: {{ $month['invoicedPct'] }}%; animation-delay: {{ $idx * 60 }}ms;"
                                         title="Tagihan {{ $month['label'] }}: {{ Terbilang::formatCurrency($month['invoiced']) }}"></div>
                                    <div class="w-3.5 sm:w-5 rounded-t-md bg-gradient-to-t from-emerald-600 to-emerald-400 shadow-xs kms-bar-grow transition-all duration-200 group-hover:brightness-110"
                                         style="height: {{ $month['paidPct'] }}%; animation-delay: {{ ($idx * 60) + 40 }}ms;"
                                         title="Pemasukan {{ $month['label'] }}: {{ Terbilang::formatCurrency($month['paid']) }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between gap-2 sm:gap-4 px-2 pt-2.5">
                        @foreach ($monthlyTrend as $month)
                            <div class="flex-1 text-center">
                                <div class="text-[11px] font-semibold text-slate-600">{{ $month['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Checklist Kelengkapan Berkas WO --}}
            <div class="xl:col-span-5 bg-white rounded-2xl border border-kms-navy-100/90 shadow-2xs overflow-hidden flex flex-col kms-animate-up kms-delay-4">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">Kelengkapan Berkas Penagihan WO</h2>
                        <p class="text-xs text-slate-500">WO yang belum lengkap stempel, tanda terima, atau surat rekening</p>
                    </div>
                    <a href="{{ route('admin.wo.index', ['billingFilter' => 'incomplete']) }}" class="text-xs font-semibold text-kms-navy-800 hover:text-kms-navy-600 transition">Semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100 flex-1">
                    @forelse ($incompleteBillingWos as $woItem)
                        @php
                            $doneCount = $woItem->checklistCompletedCount();
                            $pct = (int) round(($doneCount / 5) * 100);
                        @endphp
                        <a href="{{ route('admin.wo.show', $woItem) }}" class="group px-5 py-3.5 flex items-center justify-between gap-4 border-l-2 border-l-transparent hover:border-l-kms-navy-800 hover:bg-kms-navy-50/55 transition-all duration-150">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="kms-doc-badge text-[11px]">{{ $woItem->wo_number }}</span>
                                    <span class="font-mono text-[11px] text-slate-500">{{ $woItem->vehicle_plate_snapshot }}</span>
                                </div>
                                <div class="text-xs font-medium text-slate-800 truncate mt-1">{{ $woItem->customer?->name }}</div>
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="flex-1 h-1.5 rounded-full bg-kms-navy-50 overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-kms-navy-800 to-sky-400 kms-progress-fill" style="width: {{ $pct }}%;"></div>
                                    </div>
                                    <span class="text-[11px] font-semibold text-kms-navy-800 tabular-nums shrink-0">{{ $doneCount }}/5 Berkas</span>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg border border-kms-navy-100 bg-kms-navy-50/50 group-hover:bg-kms-navy-800 group-hover:text-white group-hover:border-kms-navy-800 text-[11px] font-semibold text-kms-navy-800 transition shrink-0">Lengkapi</span>
                        </a>
                    @empty
                        <div class="px-5 py-10 text-center space-y-1">
                            <div class="text-sm font-semibold text-emerald-700">Seluruh berkas WO lengkap!</div>
                            <div class="text-xs text-slate-400">Semua WO aktif telah memenuhi syarat penagihan.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Two-column Operational Tables --}}
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            {{-- Active PKB --}}
            <div class="bg-white rounded-2xl border border-kms-navy-100/90 shadow-2xs overflow-hidden kms-animate-up kms-delay-5">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">Antrian &amp; Pengerjaan PKB</h2>
                        <p class="text-xs text-slate-500">Unit yang sedang dikerjakan atau siap difaktur</p>
                    </div>
                    <a href="{{ route('admin.work-orders.index') }}" class="text-xs font-semibold text-kms-navy-800 hover:text-kms-navy-600 transition">Lihat Semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($activeWorkOrders as $pkb)
                        <a href="{{ route('admin.work-orders.show', $pkb) }}" class="group px-5 py-3.5 flex items-center justify-between gap-4 border-l-2 border-l-transparent hover:border-l-kms-navy-800 hover:bg-kms-navy-50/55 transition-all duration-150">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="kms-doc-badge text-[11px]">{{ $pkb->pkb_number }}</span>
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full border {{ $pkb->status->badgeClass() }}">{{ $pkb->status->label() }}</span>
                                </div>
                                <div class="text-sm font-medium text-slate-900 truncate mt-1">
                                    {{ $pkb->vehicle_plate_snapshot }} — {{ $pkb->customer->name }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    ODO: {{ number_format($pkb->odometer, 0, ',', '.') }} km {{ $pkb->po_wo_number ? '• WO: ' . $pkb->po_wo_number : '' }}
                                </div>
                            </div>
                            <span class="text-xs text-slate-400 shrink-0">{{ $pkb->job_date->format('d/m/Y') }}</span>
                        </a>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-400">Belum ada PKB aktif saat ini.</div>
                    @endforelse
                </div>
            </div>

            {{-- Unpaid Invoices --}}
            <div class="bg-white rounded-2xl border border-kms-navy-100/90 shadow-2xs overflow-hidden kms-animate-up kms-delay-6">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">Tagihan Belum Lunas (Piutang)</h2>
                        <p class="text-xs text-slate-500">Faktur dengan sisa tagihan aktif</p>
                    </div>
                    <a href="{{ route('admin.invoices.index') }}" class="text-xs font-semibold text-kms-navy-800 hover:text-kms-navy-600 transition">Lihat Semua &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($unpaidInvoices as $inv)
                        @php
                            $paidPct = (float) $inv->total_invoice > 0
                                ? min(100, (int) round((((float) $inv->total_invoice - (float) $inv->owing_amount) / (float) $inv->total_invoice) * 100))
                                : 0;
                        @endphp
                        <a href="{{ route('admin.invoices.show', $inv) }}" class="group px-5 py-3.5 flex items-center justify-between gap-4 border-l-2 border-l-transparent hover:border-l-kms-red-600 hover:bg-kms-red-50/40 transition-all duration-150">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="kms-doc-badge text-[11px]">{{ $inv->invoice_number }}</span>
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full border {{ $inv->payment_status->badgeClass() }}">{{ $inv->payment_status->label() }}</span>
                                    @if ($inv->isOverdue())
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-kms-red-600 text-white">Jatuh Tempo</span>
                                    @endif
                                </div>
                                <div class="text-sm font-medium text-slate-900 truncate mt-1">
                                    {{ $inv->customer->name }} ({{ $inv->vehicle_plate_snapshot }})
                                </div>
                                <div class="mt-1.5 flex items-center gap-2 text-xs text-slate-500">
                                    <span>Jatuh Tempo: {{ $inv->due_date ? $inv->due_date->format('d/m/Y') : '-' }}</span>
                                    @if ($paidPct > 0)
                                        <span class="text-emerald-700 font-semibold">• Terbayar {{ $paidPct }}%</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="kms-figure text-sm font-bold text-kms-red-600">{{ Terbilang::formatCurrency($inv->owing_amount) }}</div>
                                <div class="text-[11px] text-slate-400 tabular-nums">dari {{ Terbilang::formatCurrency($inv->total_invoice) }}</div>
                            </div>
                        </a>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-400">Semua faktur telah lunas.</div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Recent Estimasi / SO --}}
        <section class="bg-white rounded-2xl border border-kms-navy-100/90 shadow-2xs overflow-hidden kms-animate-up kms-delay-6">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="font-display text-sm font-bold text-slate-900">Estimasi &amp; Sales Order Terbaru</h2>
                    <p class="text-xs text-slate-500">Klik dokumen untuk meninjau, menyetujui, atau mengonversi ke WO / PKB</p>
                </div>
                <a href="{{ route('admin.sales-orders.index') }}" class="text-xs font-semibold text-kms-navy-800 hover:text-kms-navy-600 transition">Lihat Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-kms-navy-50/75 text-xs font-semibold text-kms-navy-900 uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left">No. SO</th>
                            <th class="px-5 py-3 text-left">Tanggal</th>
                            <th class="px-5 py-3 text-left">Pelanggan</th>
                            <th class="px-5 py-3 text-left">No. Polisi</th>
                            <th class="px-5 py-3 text-left">PO / WO</th>
                            <th class="px-5 py-3 text-right">Total Order</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentSalesOrders as $so)
                            <tr class="hover:bg-kms-navy-50/45 transition-colors">
                                <td class="px-5 py-3 font-mono text-xs font-bold">
                                    <a href="{{ route('admin.sales-orders.show', $so) }}" class="kms-doc-badge hover:bg-kms-navy-800 hover:text-white transition-colors">{{ $so->so_number }}</a>
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $so->so_date->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $so->customer->name }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $so->vehicle_plate_snapshot }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $so->po_wo_number ?: '-' }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ Terbilang::formatCurrency($so->total_order) }}</td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2.5 py-0.5 text-[11px] font-medium rounded-full border {{ $so->status->badgeClass() }}">{{ $so->status->label() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada Estimasi / Sales Order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.admin>
