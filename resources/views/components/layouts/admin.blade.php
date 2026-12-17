@props(['title' => null])
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title . ' — ' : '' }}{{ config('app.name', 'CV. KURNIA MANDIRI SERVICE') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="kms-page-bg text-slate-800 antialiased selection:bg-kms-navy-800 selection:text-white"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('kms_sidebar_collapsed') === 'true',
        toggleCollapse() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('kms_sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
        }
    }">
    @php
        $navActivePkbCount = \App\Models\WorkOrder::query()
            ->whereIn('status', [
                \App\Enums\WorkOrderStatus::Open->value,
                \App\Enums\WorkOrderStatus::InProgress->value,
            ])
            ->count();
        $navUnpaidInvCount = \App\Models\SalesInvoice::query()
            ->whereIn('payment_status', [
                \App\Enums\InvoicePaymentStatus::Unpaid->value,
                \App\Enums\InvoicePaymentStatus::Partial->value,
            ])
            ->count();
        $userName = auth()->user()->name ?? 'User';
        $roleLabel = auth()->user()->role?->label() ?? 'Staff';
        $secondaryLabel =
            strcasecmp(trim($userName), trim($roleLabel)) === 0 ? auth()->user()->email ?? $roleLabel : $roleLabel;
        $userInitials =
            collect(explode(' ', trim($userName)))
                ->filter()
                ->take(2)
                ->map(fn($part) => strtoupper(mb_substr($part, 0, 1)))
                ->implode('') ?:
            'KM';
    @endphp

    <div class="min-h-screen flex items-start">
        {{-- Mobile backdrop --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-kms-navy-950/40 backdrop-blur-xs lg:hidden"
            style="display: none;"
        ></div>

        {{-- Bright Cobalt / Sky Blue Sidebar: Fixed 1-Screen Height --}}
        <aside
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                sidebarCollapsed ? 'lg:w-20' : 'lg:w-68'
            ]"
            class="fixed inset-y-0 left-0 z-40 h-screen w-68 kms-sidebar-bg text-white flex flex-col overflow-hidden transition-all duration-200 ease-out lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0 border-r border-kms-navy-900/20 shadow-xl shadow-kms-navy-950/18"
        >
            {{-- Animated Blue Brand Hairline --}}
            <div class="h-1 w-full kms-brand-bar shrink-0"></div>

            {{-- Brand Lockup --}}
            <div class="h-14 px-4 flex items-center justify-between border-b border-white/18 shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0" :class="sidebarCollapsed ? 'lg:mx-auto' : ''">
                    <div class="h-8.5 px-1.5 rounded-lg bg-white flex items-center justify-center shadow-sm shrink-0 border border-white/40">
                        <img src="{{ asset('images/kms-logo.png') }}" alt="KMS" class="h-6 w-auto">
                    </div>
                    <div class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                        <div class="font-display text-xs font-bold tracking-wide text-white truncate">CV. KURNIA MANDIRI</div>
                        <div class="text-[10px] text-sky-100 font-semibold tracking-widest uppercase truncate">Service Workshop</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-blue-100 hover:text-white p-1 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Scrollable Compact Navigation (Fits cleanly inside 1 viewport height) --}}
            <nav class="flex-1 min-h-0 overflow-y-auto kms-sidebar-scroll px-3 py-3 space-y-4 text-[13px]">
                <div>
                    <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-blue-100/85" :class="{ 'lg:hidden': sidebarCollapsed }">Utama</div>
                    <a href="{{ route('admin.dashboard') }}"
                       title="Dashboard"
                       class="relative flex items-center gap-3 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                       :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                        @if (request()->routeIs('admin.dashboard'))
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                        @endif
                        <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span :class="{ 'lg:hidden': sidebarCollapsed }">Dashboard</span>
                    </a>
                </div>

                <div>
                    <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-blue-100/85" :class="{ 'lg:hidden': sidebarCollapsed }">Alur Dokumen Berantai</div>
                    <div class="space-y-1">
                        <a href="{{ route('admin.wo.index') }}"
                           title="1. Work Order (WO)"
                           class="relative flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.wo.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.wo.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ request()->routeIs('admin.wo.*') ? 'bg-kms-navy-800 text-white shadow-xs' : 'bg-white/20 text-white' }}">1</span>
                                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">Work Order (WO)</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.sales-orders.index') }}"
                           title="2. Estimasi & SO"
                           class="relative flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.sales-orders.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.sales-orders.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ request()->routeIs('admin.sales-orders.*') ? 'bg-kms-navy-800 text-white shadow-xs' : 'bg-white/20 text-white' }}">2</span>
                                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">Estimasi &amp; SO</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.work-orders.index') }}"
                           title="3. PKB Bengkel"
                           class="relative flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.work-orders.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.work-orders.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ request()->routeIs('admin.work-orders.*') ? 'bg-kms-navy-800 text-white shadow-xs' : 'bg-white/20 text-white' }}">3</span>
                                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">PKB Bengkel</span>
                            </span>
                            @if ($navActivePkbCount > 0)
                                <span :class="{ 'lg:hidden': sidebarCollapsed }" class="px-1.5 py-0.5 text-[10px] font-bold rounded-full {{ request()->routeIs('admin.work-orders.*') ? 'bg-kms-navy-100 text-kms-navy-800' : 'bg-white/24 text-white' }} shrink-0">{{ $navActivePkbCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.invoices.index') }}"
                           title="4. Sales Invoice"
                           class="relative flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.invoices.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.invoices.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ request()->routeIs('admin.invoices.*') ? 'bg-kms-navy-800 text-white shadow-xs' : 'bg-white/20 text-white' }}">4</span>
                                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">Sales Invoice</span>
                            </span>
                            @if ($navUnpaidInvCount > 0)
                                <span :class="{ 'lg:hidden': sidebarCollapsed }"
                                    class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-kms-red-600 text-white shadow-xs shrink-0">{{ $navUnpaidInvCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.receipts.index') }}"
                           title="5. Customer Receipt"
                           class="relative flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.receipts.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.receipts.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ request()->routeIs('admin.receipts.*') ? 'bg-kms-navy-800 text-white shadow-xs' : 'bg-white/20 text-white' }}">5</span>
                                <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">Customer Receipt</span>
                            </span>
                        </a>
                    </div>
                </div>

                <div>
                    <div class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-blue-100/85" :class="{ 'lg:hidden': sidebarCollapsed }">Master Data</div>
                    <div class="space-y-1">
                        <a href="{{ route('admin.customers.index') }}"
                           title="Pelanggan"
                           class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.customers.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.customers.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Pelanggan</span>
                        </a>

                        <a href="{{ route('admin.vehicles.index') }}"
                           title="Kendaraan / Unit"
                           class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.vehicles.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.vehicles.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Kendaraan / Unit</span>
                        </a>

                        <a href="{{ route('admin.catalog-items.index') }}"
                           title="Katalog Jasa & Part"
                           class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.catalog-items.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.catalog-items.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Katalog Jasa &amp; Part</span>
                        </a>

                        <a href="{{ route('admin.settings.index') }}"
                           title="Pengaturan & Bank"
                           class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.settings.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.settings.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Pengaturan &amp; Bank</span>
                        </a>

                        <a href="{{ route('admin.landing-page.index') }}"
                           title="Kelola Landing Page"
                           class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.landing-page.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                           :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                            @if (request()->routeIs('admin.landing-page.*'))
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                            @endif
                            <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                            </svg>
                            <span :class="{ 'lg:hidden': sidebarCollapsed }">Kelola Landing Page</span>
                        </a>

                        @if (auth()->user()?->isAdmin())
                            <a href="{{ route('admin.users.index') }}"
                               title="Manajemen User"
                               class="relative flex items-center gap-2.5 px-3 py-2 rounded-xl transition-all duration-150 {{ request()->routeIs('admin.users.*') ? 'kms-nav-active text-kms-navy-800 font-semibold' : 'text-white/92 hover:bg-white/15 hover:text-white hover:translate-x-0.5' }}"
                               :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''">
                                @if (request()->routeIs('admin.users.*'))
                                    <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r-full bg-sky-400 shadow-[0_0_8px_rgba(56,189,248,0.8)]"></span>
                                @endif
                                <svg class="w-4.5 h-4.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c1.657 0 3-1.343 3-3S13.657 5 12 5s-3 1.343-3 3 1.343 3 3 3zm0 2c-2.761 0-5 1.79-5 4v1h10v-1c0-2.21-2.239-4-5-4zm7-9v4m2-2h-4" />
                                </svg>
                                <span :class="{ 'lg:hidden': sidebarCollapsed }">Manajemen User</span>
                            </a>
                        @endif
                    </div>
                </div>
            </nav>

            {{-- Pinned User Profile Card at Bottom of 1-Screen Sidebar --}}
            <div class="shrink-0 mt-auto p-3 border-t border-white/18 bg-black/10">
                <div class="rounded-xl bg-white/16 border border-white/25 backdrop-blur-xs p-2.5 flex items-center justify-between gap-2" :class="sidebarCollapsed ? 'lg:flex-col lg:p-2' : ''">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="relative shrink-0">
                            <div class="w-8.5 h-8.5 rounded-full bg-white text-kms-navy-800 text-xs font-bold flex items-center justify-center border border-white shadow-xs">
                                {{ $userInitials }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 border-2 border-kms-navy-900" title="Aktif"></span>
                        </div>
                        <div class="min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                            <div class="text-xs font-semibold text-white truncate">{{ $userName }}</div>
                            <div class="text-[10px] font-medium text-blue-100 truncate">{{ $secondaryLabel }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="p-2 rounded-lg text-white/85 hover:text-white hover:bg-kms-red-600 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Frosted Topbar --}}
            <header class="h-16 bg-white/92 backdrop-blur-md border-b border-kms-navy-100/80 shadow-[0_1px_12px_-6px_rgba(18,87,227,0.12)] px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20">
                <div class="flex items-center gap-2.5 flex-1 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 rounded-lg text-slate-600 hover:bg-kms-navy-50 hover:text-kms-navy-800 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>

                    <button type="button" @click="toggleCollapse()" title="Ciutkan / Lebarkan Sidebar"
                        class="hidden lg:inline-flex p-2 -ml-1 rounded-lg text-slate-500 hover:text-kms-navy-800 hover:bg-kms-navy-50 transition cursor-pointer">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h10M4 18h16" />
                        </svg>
                    </button>

                    <div class="flex-1 max-w-xl">
                        <livewire:admin.global-search />
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                    <a href="{{ route('admin.wo.create') }}"
                        class="kms-shine inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl kms-btn-primary text-xs sm:text-sm font-semibold shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 4v16m8-8H4" />
                        </svg>
                        <span class="hidden sm:inline">WO Baru</span>
                        <span class="sm:hidden">WO</span>
                    </a>
                    <a href="{{ route('admin.sales-orders.create') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-kms-navy-100 bg-kms-navy-50/70 hover:bg-kms-navy-100 text-kms-navy-800 text-xs sm:text-sm font-semibold shadow-2xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span class="hidden sm:inline">SO Baru</span>
                        <span class="sm:hidden">SO</span>
                    </a>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 p-4 sm:p-6 max-w-[1440px] w-full mx-auto">
                @if (session('success'))
                    <div x-data="{ show: true }" x-show="show" x-transition
                        class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3 shadow-2xs kms-animate-up">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4.5 h-4.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false"
                            class="text-emerald-600 hover:text-emerald-900 text-lg leading-none cursor-pointer">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ show: true }" x-show="show" x-transition
                        class="mb-5 rounded-xl border border-kms-red-100 bg-kms-red-50 px-4 py-3 text-sm text-kms-red-700 flex items-center justify-between gap-3 shadow-2xs kms-animate-up">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4.5 h-4.5 text-kms-red-600 shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="show = false"
                            class="text-kms-red-600 hover:text-kms-red-700 text-lg leading-none cursor-pointer">&times;</button>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>

</html>
