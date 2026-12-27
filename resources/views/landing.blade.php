@php
    $slidesData = $sliders->map(function ($slide) {
        return [
            'id' => $slide->id,
            'badge' => $slide->badge_text ?: 'Layanan Bengkel Resmi',
            'title' => $slide->title,
            'subtitle' => $slide->subtitle ?: '',
            'image' => $slide->imageUrl() ?: asset('images/landing/hero-fleet.jpg'),
            'cta_text' => $slide->cta_text ?: 'Lihat Layanan',
            'cta_url' => $slide->cta_url ?: '#layanan',
        ];
    })->values();

    if ($slidesData->isEmpty()) {
        $slidesData = collect([[
            'id' => 0,
            'badge' => 'Armada & Kendaraan Niaga',
            'title' => $landingSetting->workshop_name,
            'subtitle' => $landingSetting->tagline ?: 'Perawatan kendaraan operasional dan armada niaga terintegrasi.',
            'image' => asset('images/landing/hero-fleet.jpg'),
            'cta_text' => 'Lihat Layanan',
            'cta_url' => '#layanan',
        ]]);
    }

    $galleriesData = $galleries->map(function ($item) {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'category' => $item->category,
            'image' => $item->imageUrl() ?: asset('images/landing/about-workshop.jpg'),
        ];
    })->values();

    $aboutImageUrl = $landingSetting->aboutImageUrl() ?: asset('images/landing/about-workshop.jpg');
    $waBookingUrl = $landingSetting->whatsappUrl('Halo CV. Kurnia Mandiri Service, saya ingin menjadwalkan servis kendaraan.');
@endphp

<x-layouts.landing
    :title="$landingSetting->workshop_name . ' | Perawatan Armada & Bengkel Umum'"
    :description="$landingSetting->tagline ?: $landingSetting->about_description"
>
    {{-- Sticky Responsive Navbar --}}
    <header
        x-data="{
            scrolled: false,
            mobileMenuOpen: false,
            activeSection: 'beranda',
            init() {
                this.scrolled = window.scrollY > 24;
                window.addEventListener('scroll', () => {
                    this.scrolled = window.scrollY > 24;
                }, { passive: true });

                const sectionIds = ['beranda', 'tentang-kami', 'layanan', 'cek-status', 'galeri', 'kontak'];
                if (typeof IntersectionObserver === 'function') {
                    const observer = new IntersectionObserver(
                        (entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.activeSection = entry.target.id;
                                }
                            });
                        },
                        { rootMargin: '-35% 0px -55% 0px' }
                    );
                    sectionIds.forEach((id) => {
                        const target = document.getElementById(id);
                        if (target) observer.observe(target);
                    });
                }
            }
        }"
        @keydown.escape.window="mobileMenuOpen = false"
        :class="scrolled ? 'bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm text-slate-900' : 'bg-gradient-to-b from-[#0B192C]/80 to-transparent text-white'"
        class="fixed top-0 inset-x-0 z-40 transition-all duration-300"
    >
        <nav aria-label="Navigasi Utama" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 flex items-center justify-between gap-4">
            {{-- Brand --}}
            <a href="#beranda" class="flex items-center gap-3 shrink-0 rounded-lg py-1">
                <span class="bg-white rounded-lg px-2 py-1 shadow-xs border border-slate-200/70 inline-flex items-center">
                    <img src="{{ asset('images/kms-logo.png') }}" alt="{{ $landingSetting->workshop_name }}" width="112" height="36" class="h-8 w-auto">
                </span>
                <span class="hidden sm:block leading-tight">
                    <span class="block font-heading text-xs font-extrabold tracking-wide uppercase" :class="scrolled ? 'text-slate-900' : 'text-white'">
                        {{ $landingSetting->workshop_name }}
                    </span>
                    <span class="block text-[11px]" :class="scrolled ? 'text-slate-500' : 'text-slate-200'">
                        Bandar Lampung
                    </span>
                </span>
            </a>

            {{-- Desktop Menu --}}
            <div class="hidden lg:flex items-center gap-6 text-sm font-medium">
                <a href="#beranda" class="py-2 transition-colors" :class="activeSection === 'beranda' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Beranda</a>
                <a href="#layanan" class="py-2 transition-colors" :class="activeSection === 'layanan' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Layanan</a>
                <a href="#tentang-kami" class="py-2 transition-colors" :class="activeSection === 'tentang-kami' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Tentang Kami</a>
                <a href="#cek-status" class="py-2 transition-colors" :class="activeSection === 'cek-status' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Cek Status</a>
                <a href="#galeri" class="py-2 transition-colors" :class="activeSection === 'galeri' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Galeri</a>
                <a href="#kontak" class="py-2 transition-colors" :class="activeSection === 'kontak' ? (scrolled ? 'text-kms-navy-800 font-semibold' : 'text-white font-semibold') : (scrolled ? 'text-slate-700 hover:text-kms-navy-800' : 'text-slate-200 hover:text-white')">Kontak</a>
            </div>

            {{-- Desktop CTAs --}}
            <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                   title="Chat WhatsApp {{ $landingSetting->whatsapp_number }}"
                   :class="scrolled ? 'border-slate-300 text-slate-800 hover:border-kms-navy-800 hover:text-kms-navy-800 bg-white' : 'border-white/45 text-white hover:bg-white/15 bg-transparent'"
                   class="min-h-[44px] px-4 py-2 rounded-xl border text-xs font-semibold inline-flex items-center gap-2 transition">
                    <span>WhatsApp</span>
                </a>
                <a href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}"
                   class="min-h-[44px] px-4 py-2 rounded-xl kms-btn-primary kms-shine text-xs font-semibold shadow-xs inline-flex items-center">
                    {{ auth()->check() ? 'Dashboard Admin' : 'Portal Admin' }}
                </a>
            </div>

            {{-- Mobile Menu Toggle --}}
            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                aria-label="Buka atau tutup menu navigasi"
                :class="scrolled ? 'text-slate-800 hover:bg-slate-100' : 'text-white hover:bg-white/15'"
                class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl transition"
            >
                <svg x-show="!mobileMenuOpen" class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="mobileMenuOpen" style="display: none;" class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </nav>

        {{-- Mobile Drawer --}}
        <div
            x-show="mobileMenuOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            style="display: none;"
            class="lg:hidden bg-white text-slate-900 border-b border-slate-200 shadow-lg px-4 pb-5 pt-2 space-y-1"
        >
            <a href="#beranda" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Beranda</a>
            <a href="#layanan" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Layanan</a>
            <a href="#tentang-kami" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Tentang Kami</a>
            <a href="#cek-status" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Cek Status</a>
            <a href="#galeri" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Galeri</a>
            <a href="#kontak" @click="mobileMenuOpen = false" class="block min-h-[44px] px-3 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-50">Kontak</a>
            <div class="pt-3 grid grid-cols-2 gap-2.5 border-t border-slate-100">
                <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                   title="Chat WhatsApp {{ $landingSetting->whatsapp_number }}"
                   class="min-h-[44px] px-3 py-2.5 rounded-xl border border-slate-300 text-slate-800 text-xs font-semibold inline-flex items-center justify-center">
                    WhatsApp
                </a>
                <a href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}"
                   class="min-h-[44px] px-3 py-2.5 rounded-xl bg-kms-navy-800 text-white text-xs font-semibold inline-flex items-center justify-center">
                    {{ auth()->check() ? 'Dashboard' : 'Portal Admin' }}
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- 1. Hero Full-Width Slider --}}
        <section
            id="beranda"
            x-data='{
                activeSlide: 0,
                slideTick: 0,
                paused: false,
                slides: @json($slidesData),
                timer: null,
                init() {
                    const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
                    if (reduced || this.slides.length <= 1) {
                        this.paused = true;
                        return;
                    }
                    this.startTimer();
                },
                startTimer() {
                    this.stopTimer();
                    this.timer = setInterval(() => {
                        if (!this.paused) {
                            this.activeSlide = (this.activeSlide + 1) % this.slides.length;
                            this.slideTick++;
                        }
                    }, 6000);
                },
                stopTimer() {
                    if (this.timer) {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                },
                selectSlide(index) {
                    this.activeSlide = index;
                    this.slideTick++;
                    if (!this.paused && this.slides.length > 1) {
                        this.startTimer();
                    }
                },
                nextSlide() {
                    if (this.slides.length <= 1) return;
                    this.selectSlide((this.activeSlide + 1) % this.slides.length);
                },
                prevSlide() {
                    if (this.slides.length <= 1) return;
                    this.selectSlide((this.activeSlide - 1 + this.slides.length) % this.slides.length);
                },
                togglePause() {
                    this.paused = !this.paused;
                    if (!this.paused && this.slides.length > 1) {
                        this.startTimer();
                    }
                }
            }'
            @keydown.arrow-right="nextSlide()"
            @keydown.arrow-left="prevSlide()"
            class="relative min-h-[640px] lg:min-h-[720px] flex items-center bg-[#0B192C] text-white overflow-hidden pt-24 pb-16"
        >
            {{-- Background Slide Images with Parallax Depth --}}
            <div data-parallax-hero class="absolute inset-0 pointer-events-none" aria-hidden="true">
                @foreach ($slidesData as $idx => $slide)
                    <div
                        x-show="activeSlide === {{ $idx }}"
                        x-transition:enter="transition-opacity duration-700 ease-out"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition-opacity duration-500 ease-in"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        @if ($idx !== 0) style="display: none;" @endif
                        class="absolute inset-0 overflow-hidden"
                    >
                        <img
                            src="{{ $slide['image'] }}"
                            alt="{{ $slide['title'] }}"
                            width="1600"
                            height="900"
                            @if ($idx === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif
                            :class="activeSlide === {{ $idx }} ? 'kms-hero-zoom' : ''"
                            class="w-full h-full object-cover object-center"
                        >
                        {{-- Dark Directional Scrim for Crisp WCAG Contrast --}}
                        <div class="absolute inset-0 bg-gradient-to-r from-[#0B192C]/92 via-[#0B192C]/75 to-[#0B192C]/45"></div>
                    </div>
                @endforeach
            </div>

            {{-- Hero Foreground Content --}}
            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
                    {{-- Left Headline & CTAs with Cross-Fade Slide Transition --}}
                    <div class="lg:col-span-7 grid">
                        @foreach ($slidesData as $idx => $slide)
                            <div
                                x-show="activeSlide === {{ $idx }}"
                                x-transition:enter="transition duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]"
                                x-transition:enter-start="opacity-0 translate-y-3"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition duration-300 ease-in"
                                x-transition:leave-start="opacity-100 translate-y-0"
                                x-transition:leave-end="opacity-0 -translate-y-2"
                                @if ($idx !== 0) style="display: none;" @endif
                                class="col-start-1 row-start-1 space-y-6"
                            >
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/12 border border-white/25 text-xs font-semibold text-blue-100">
                                    <span class="w-2 h-2 rounded-full bg-kms-red-600"></span>
                                    <span>{{ $slide['badge'] }}</span>
                                </div>

                                <h1 class="font-heading text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12] text-white">
                                    {{ $slide['title'] }}
                                </h1>

                                <p class="text-base sm:text-lg text-slate-200 max-w-2xl leading-relaxed">
                                    {{ $slide['subtitle'] }}
                                </p>

                                <div class="flex flex-wrap items-center gap-3 pt-2">
                                    <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="min-h-[46px] px-6 py-3 rounded-xl kms-btn-primary kms-shine text-sm font-semibold shadow-md inline-flex items-center justify-center">
                                        Booking via WhatsApp
                                    </a>
                                    <a href="{{ $slide['cta_url'] }}"
                                       class="group min-h-[46px] px-6 py-3 rounded-xl bg-white hover:bg-slate-100 text-slate-900 text-sm font-semibold shadow-sm transition inline-flex items-center justify-center gap-2">
                                        <span>{{ $slide['cta_text'] === 'Booking via WhatsApp' ? 'Lihat Layanan' : $slide['cta_text'] }}</span>
                                        <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Right 3 Preview Thumbnail Cards --}}
                    <div class="lg:col-span-5">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-300 mb-3">
                            Pilih Sorotan Layanan
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                            @foreach ($slidesData->take(3) as $idx => $thumb)
                                <button
                                    type="button"
                                    @click="selectSlide({{ $idx }})"
                                    :class="activeSlide === {{ $idx }} ? 'border-white bg-white/18 ring-2 ring-kms-navy-600' : 'border-white/20 bg-[#0B192C]/65 hover:bg-white/12'"
                                    class="relative overflow-hidden w-full text-left rounded-xl border p-2.5 transition-all duration-300 hover:-translate-y-0.5 flex items-center gap-3 min-h-[64px]"
                                    aria-label="Tampilkan slide {{ $idx + 1 }}: {{ $thumb['title'] }}"
                                >
                                    <img
                                        src="{{ $thumb['image'] }}"
                                        alt="{{ $thumb['badge'] }}"
                                        width="160"
                                        height="90"
                                        class="w-20 h-13 rounded-lg object-cover shrink-0 border border-white/20"
                                    >
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-semibold text-blue-200 truncate">{{ $thumb['badge'] }}</div>
                                        <div class="text-xs font-bold text-white line-clamp-2 leading-snug mt-0.5">{{ $thumb['title'] }}</div>
                                    </div>
                                    <template x-for="tick in (activeSlide === {{ $idx }} ? [slideTick] : [])" :key="tick">
                                        <span class="absolute bottom-0 inset-x-0 h-[3px] bg-white/15 overflow-hidden" aria-hidden="true">
                                            <span :class="paused ? 'is-paused' : ''" class="block h-full w-full bg-white kms-slide-progress"></span>
                                        </span>
                                    </template>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Slider Controls & Dots --}}
                @if ($slidesData->count() > 1)
                    <div class="mt-10 pt-5 border-t border-white/15 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-2" role="tablist" aria-label="Navigasi slide hero">
                            @foreach ($slidesData as $idx => $dot)
                                <button
                                    type="button"
                                    @click="selectSlide({{ $idx }})"
                                    aria-label="Slide {{ $idx + 1 }}"
                                    :class="activeSlide === {{ $idx }} ? 'w-8 bg-white' : 'w-2.5 bg-white/40 hover:bg-white/70'"
                                    class="h-2.5 rounded-full transition-all duration-300"
                                ></button>
                            @endforeach
                        </div>

                        <button
                            type="button"
                            @click="togglePause()"
                            class="min-h-[36px] px-3 py-1.5 rounded-lg border border-white/25 bg-[#0B192C]/60 hover:bg-white/15 text-xs font-medium text-slate-200 transition"
                        >
                            <span x-show="!paused">Jeda Slider</span>
                            <span x-show="paused" style="display: none;">Putar Slider</span>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- 2. Section Tentang Kami & Keunggulan (Asymmetric Split) --}}
        <section id="tentang-kami" class="scroll-mt-20 py-16 sm:py-24 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    {{-- Left Story & Advantages --}}
                    <div class="lg:col-span-6 space-y-6">
                        <div data-reveal="up" class="space-y-3">
                            <span class="inline-block text-xs font-bold uppercase tracking-wider text-kms-navy-800">
                                Tentang Kami
                            </span>
                            <h2 class="font-heading text-2xl sm:text-4xl font-bold text-slate-900 leading-tight">
                                {{ $landingSetting->about_title ?: 'Mitra Perawatan Armada Niaga & Kendaraan Operasional' }}
                            </h2>
                        </div>

                        <p data-reveal="up" data-reveal-delay="80" class="text-slate-600 text-base leading-relaxed whitespace-pre-line">
                            {{ $landingSetting->about_description }}
                        </p>

                        <div class="divide-y divide-slate-200 border-y border-slate-200">
                            <div data-reveal="up" data-reveal-delay="140" class="py-4 flex items-start gap-3.5 transition-colors duration-200 hover:bg-slate-50/80 rounded-lg px-2 -mx-2">
                                <span class="w-8 h-8 rounded-lg bg-kms-navy-50 text-kms-navy-800 font-heading text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">01</span>
                                <div>
                                    <h3 class="font-heading text-sm font-bold text-slate-900">Teknisi Berpengalaman Kendaraan Niaga</h3>
                                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Menangani truk diesel ringan hingga medium, box logistik, dan kendaraan operasional perusahaan.</p>
                                </div>
                            </div>
                            <div data-reveal="up" data-reveal-delay="220" class="py-4 flex items-start gap-3.5 transition-colors duration-200 hover:bg-slate-50/80 rounded-lg px-2 -mx-2">
                                <span class="w-8 h-8 rounded-lg bg-kms-navy-50 text-kms-navy-800 font-heading text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">02</span>
                                <div>
                                    <h3 class="font-heading text-sm font-bold text-slate-900">Sparepart Asli &amp; OEM Terjamin</h3>
                                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Pengadaan komponen resmi beserta pencatatan nomor seri untuk penggantian ban dan aki.</p>
                                </div>
                            </div>
                            <div data-reveal="up" data-reveal-delay="300" class="py-4 flex items-start gap-3.5 transition-colors duration-200 hover:bg-slate-50/80 rounded-lg px-2 -mx-2">
                                <span class="w-8 h-8 rounded-lg bg-kms-navy-50 text-kms-navy-800 font-heading text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">03</span>
                                <div>
                                    <h3 class="font-heading text-sm font-bold text-slate-900">Sistem Administrasi Bengkel Terintegrasi</h3>
                                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Alur lengkap mulai Estimasi &amp; Sales Order, PKB Bengkel, Faktur Penjualan, hingga Kwitansi Pelunasan.</p>
                                </div>
                            </div>
                        </div>

                        <div data-reveal="up" data-reveal-delay="360" class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                               class="min-h-[44px] px-5 py-2.5 rounded-xl kms-btn-primary kms-shine text-sm font-semibold inline-flex items-center">
                                Konsultasi Jadwal Servis
                            </a>
                            <a href="#cek-status"
                               class="min-h-[44px] px-5 py-2.5 rounded-xl border border-slate-300 hover:border-kms-navy-800 text-slate-800 hover:text-kms-navy-800 text-sm font-semibold transition inline-flex items-center">
                                Lacak Progres Unit
                            </a>
                        </div>
                    </div>

                    {{-- Right Workshop Photo + Minimalist Grounded Floating Fact Card --}}
                    <div class="lg:col-span-6 relative">
                        <div data-reveal="clip" class="rounded-2xl overflow-hidden border border-slate-200 shadow-md bg-slate-100">
                            <img
                                data-parallax-img
                                src="{{ $aboutImageUrl }}"
                                alt="Area bengkel {{ $landingSetting->workshop_name }}"
                                width="1152"
                                height="864"
                                loading="lazy"
                                class="w-full h-80 sm:h-[420px] object-cover"
                            >
                        </div>

                        <div data-reveal="up" data-reveal-delay="180" class="mt-4 sm:mt-0 sm:absolute sm:-bottom-6 sm:left-6 sm:right-6">
                            <div data-parallax-float class="bg-white rounded-xl border border-slate-200 shadow-lg p-4 sm:p-5 grid grid-cols-3 gap-4">
                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Armada Terdaftar</div>
                                    <div data-countup="{{ $realStats['vehiclesCount'] }}" data-countup-suffix=" Unit" class="font-heading text-xl sm:text-2xl font-bold text-kms-navy-800 tabular-nums mt-0.5">{{ $realStats['vehiclesCount'] }} Unit</div>
                                </div>
                                <div class="border-l border-slate-200 pl-4">
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">PKB Selesai</div>
                                    <div data-countup="{{ $realStats['completedPkbCount'] }}" data-countup-suffix=" Order" class="font-heading text-xl sm:text-2xl font-bold text-slate-900 tabular-nums mt-0.5">{{ $realStats['completedPkbCount'] }} Order</div>
                                </div>
                                <div class="border-l border-slate-200 pl-4">
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Jam Operasional</div>
                                    <div class="text-xs font-semibold text-slate-800 mt-1">{{ $landingSetting->operating_hours }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. Section Layanan Utama (Light Cool Surface #F8FAFC) --}}
        <section id="layanan" class="scroll-mt-20 py-16 sm:py-24 bg-[#F8FAFC] border-y border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
                <div data-reveal="up" class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="max-w-2xl space-y-2">
                        <span class="inline-block text-xs font-bold uppercase tracking-wider text-kms-navy-800">Layanan Bengkel</span>
                        <h2 class="font-heading text-2xl sm:text-4xl font-bold text-slate-900">
                            Cakupan Pekerjaan Mekanikal, Kelistrikan &amp; Suku Cadang
                        </h2>
                    </div>
                    <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                       class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-300 bg-white hover:border-kms-navy-800 text-slate-800 hover:text-kms-navy-800 text-xs font-semibold inline-flex items-center self-start md:self-auto transition">
                        Ajukan Penawaran Armada
                    </a>
                </div>

                @if ($services->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        Daftar layanan bengkel belum tersedia saat ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($services as $idx => $service)
                            @php
                                $isLead = $idx === 0;
                                $serviceImg = $service->imageUrl();
                            @endphp
                            <article
                                data-reveal="up"
                                data-reveal-delay="{{ ($idx % 4) * 90 }}"
                                class="kms-service-card group rounded-2xl border p-6 flex flex-col justify-between {{ $isLead ? 'bg-kms-navy-50/75 border-kms-navy-200' : 'bg-white border-slate-200' }}"
                            >
                                <div class="space-y-4">
                                    @if ($serviceImg)
                                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                                            <img src="{{ $serviceImg }}" alt="{{ $service->title }}" width="400" height="240" loading="lazy" class="w-full h-36 object-cover transition-transform duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-105">
                                        </div>
                                    @else
                                        <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-transform duration-300 group-hover:scale-105 {{ $isLead ? 'bg-kms-navy-800 text-white' : 'bg-kms-navy-50 text-kms-navy-800 border border-kms-navy-100' }}">
                                            @switch($service->icon_or_image)
                                                @case('engine')
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                                    @break
                                                @case('bolt')
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                                    @break
                                                @case('tire')
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8a4 4 0 100 8 4 4 0 000-8z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    @break
                                                @case('truck')
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1"/></svg>
                                                    @break
                                                @default
                                                    <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
                                            @endswitch
                                        </div>
                                    @endif

                                    <div>
                                        <h3 class="font-heading text-lg font-bold text-slate-900">{{ $service->title }}</h3>
                                        <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $service->description }}</p>
                                    </div>
                                </div>

                                <div class="pt-5 mt-5 border-t border-slate-200/70">
                                    <a href="{{ $landingSetting->whatsappUrl('Halo CV. Kurnia Mandiri Service, saya ingin menanyakan layanan: ' . $service->title) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="text-xs font-semibold text-kms-navy-800 hover:underline inline-flex items-center gap-1.5">
                                        <span>Jadwalkan Layanan Ini</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- 4. Section Testimoni & Cek Status Servis Real-Time (Split Layout) --}}
        <section id="cek-status" class="scroll-mt-20 py-16 sm:py-24 bg-[#F6FAFF]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                    {{-- Left Column: Vertical Client Testimonials --}}
                    <div class="lg:col-span-5 space-y-5">
                        <div data-reveal="up" class="space-y-2">
                            <span class="inline-block text-xs font-bold uppercase tracking-wider text-kms-navy-800">Ulasan Klien</span>
                            <h2 class="font-heading text-2xl sm:text-3xl font-bold text-slate-900">
                                Pengalaman Pengguna Layanan Bengkel
                            </h2>
                            <p class="text-sm text-slate-600">
                                Umpan balik dari mitra perusahaan logistik dan pengguna kendaraan operasional.
                            </p>
                        </div>

                        @if ($testimonials->isEmpty())
                            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500">
                                Belum ada testimoni yang ditampilkan.
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach ($testimonials as $testi)
                                    @php
                                        $initials = collect(explode(' ', trim($testi->client_name)))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                                            ->implode('') ?: 'KM';
                                    @endphp
                                    <article data-reveal="up" data-reveal-delay="{{ $loop->index * 100 }}" class="kms-card bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1 text-amber-500" aria-label="Penilaian {{ $testi->rating }} dari 5 bintang">
                                                @for ($s = 1; $s <= 5; $s++)
                                                    <svg class="w-4 h-4 {{ $s <= $testi->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" aria-hidden="true" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                                @endfor
                                            </div>
                                            @if ($testi->company_name)
                                                <span class="text-[11px] font-semibold text-kms-navy-800 truncate max-w-[180px]">{{ $testi->company_name }}</span>
                                            @endif
                                        </div>

                                        <p class="text-sm text-slate-700 leading-relaxed">"{{ $testi->content }}"</p>

                                        <div class="flex items-center gap-3 pt-1">
                                            <span class="w-9 h-9 rounded-full bg-kms-navy-100 text-kms-navy-800 text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ $initials }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-900 truncate">{{ $testi->client_name }}</div>
                                                @if ($testi->company_name)
                                                    <div class="text-[11px] text-slate-500 truncate">{{ $testi->company_name }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Right Column: Livewire Real-Time Vehicle Status Checker --}}
                    <div data-reveal="scale" data-reveal-delay="120" class="lg:col-span-7">
                        <livewire:public.service-status-checker />
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Section Galeri Pengerjaan --}}
        <section
            id="galeri"
            x-data='{
                selectedCategory: "Semua",
                lightboxItem: null,
                items: @json($galleriesData),
                filteredItems() {
                    if (this.selectedCategory === "Semua") {
                        return this.items;
                    }
                    return this.items.filter(i => i.category === this.selectedCategory);
                }
            }'
            @keydown.escape.window="lightboxItem = null"
            class="scroll-mt-20 py-16 sm:py-24 bg-white"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <div data-reveal="up" class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-2">
                        <span class="inline-block text-xs font-bold uppercase tracking-wider text-kms-navy-800">Dokumentasi Workshop</span>
                        <h2 class="font-heading text-2xl sm:text-4xl font-bold text-slate-900">Galeri Pengerjaan &amp; Fasilitas</h2>
                    </div>

                    @if ($galleryCategories->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter kategori galeri">
                            <button
                                type="button"
                                @click="selectedCategory = 'Semua'"
                                :class="selectedCategory === 'Semua' ? 'bg-kms-navy-800 text-white border-kms-navy-800' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-kms-navy-700'"
                                class="min-h-[40px] px-4 py-1.5 rounded-lg border text-xs font-semibold transition"
                            >
                                Semua
                            </button>
                            @foreach ($galleryCategories as $cat)
                                <button
                                    type="button"
                                    @click="selectedCategory = @js($cat)"
                                    :class="selectedCategory === @js($cat) ? 'bg-kms-navy-800 text-white border-kms-navy-800' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-kms-navy-700'"
                                    class="min-h-[40px] px-4 py-1.5 rounded-lg border text-xs font-semibold transition"
                                >
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($galleriesData->isEmpty())
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center text-sm text-slate-500">
                        Dokumentasi galeri belum ditambahkan.
                    </div>
                @else
                    <div data-reveal="up" data-reveal-delay="100" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        <template x-for="(item, idx) in filteredItems()" :key="item.id">
                            <button
                                type="button"
                                @click="lightboxItem = item"
                                :class="idx === 0 && filteredItems().length >= 4 ? 'sm:col-span-2 lg:col-span-2' : ''"
                                :style="'animation-delay: ' + ((idx % 6) * 55) + 'ms'"
                                class="kms-gallery-enter group relative overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 text-left focus:outline-none transition-shadow duration-300 hover:shadow-lg"
                                :aria-label="'Lihat foto: ' + item.title"
                            >
                                <img
                                    :src="item.image"
                                    :alt="item.title"
                                    width="800"
                                    height="520"
                                    loading="lazy"
                                    :class="idx === 0 && filteredItems().length >= 4 ? 'h-72 sm:h-80' : 'h-72 sm:h-80'"
                                    class="w-full object-cover transition-transform duration-700 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-105"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-[#0B192C]/85 via-[#0B192C]/25 to-transparent"></div>
                                <span class="absolute top-3.5 right-3.5 w-9 h-9 rounded-full bg-white/90 text-slate-900 shadow-sm flex items-center justify-center opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-300" aria-hidden="true">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16zm0-11v6m-3-3h6"/></svg>
                                </span>
                                <div class="absolute bottom-0 inset-x-0 p-5 text-white transition-transform duration-300 group-hover:-translate-y-1">
                                    <span class="inline-block px-2.5 py-0.5 rounded bg-kms-navy-800/90 text-[11px] font-semibold mb-1.5" x-text="item.category"></span>
                                    <div class="font-heading text-base font-bold leading-snug" x-text="item.title"></div>
                                </div>
                            </button>
                        </template>
                    </div>
                @endif
            </div>

            {{-- Accessible Lightbox Modal --}}
            <div
                x-show="lightboxItem !== null"
                x-transition.opacity
                style="display: none;"
                role="dialog"
                aria-modal="true"
                aria-label="Pratinjau foto galeri"
                @click.self="lightboxItem = null"
                class="fixed inset-0 z-50 bg-[#0B192C]/85 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div
                    x-show="lightboxItem !== null"
                    x-transition:enter="transition ease-[cubic-bezier(0.16,1,0.3,1)] duration-250"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                    class="bg-white rounded-2xl max-w-4xl w-full overflow-hidden shadow-2xl border border-slate-200"
                >
                    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-kms-navy-800" x-text="lightboxItem?.category"></span>
                            <h3 class="font-heading text-base font-bold text-slate-900" x-text="lightboxItem?.title"></h3>
                        </div>
                        <button
                            type="button"
                            @click="lightboxItem = null"
                            aria-label="Tutup pratinjau foto"
                            class="min-w-[44px] min-h-[44px] rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-lg inline-flex items-center justify-center"
                        >
                            &times;
                        </button>
                    </div>
                    <div class="bg-slate-950 flex items-center justify-center">
                        <img :src="lightboxItem?.image" :alt="lightboxItem?.title" width="1200" height="800" class="max-h-[75vh] w-auto object-contain">
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- 6. Footer Dark Navy (#0B192C) - 4 Kolom --}}
    <footer id="kontak" class="scroll-mt-20 bg-[#0B192C] text-slate-300 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10">
                {{-- Column 1: Logo & Short Profile --}}
                <div data-reveal="up" data-reveal-delay="0" class="lg:col-span-4 space-y-4">
                    <div class="inline-flex items-center gap-3 bg-white rounded-xl px-3 py-2 shadow-sm">
                        <img src="{{ asset('images/kms-logo.png') }}" alt="{{ $landingSetting->workshop_name }}" width="112" height="36" class="h-8 w-auto">
                    </div>
                    <h2 class="font-heading text-base font-bold text-white">{{ $landingSetting->workshop_name }}</h2>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        {{ $landingSetting->footer_text }}
                    </p>
                </div>

                {{-- Column 2: Quick Links --}}
                <div data-reveal="up" data-reveal-delay="80" class="lg:col-span-2 space-y-3">
                    <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-white">Navigasi</h3>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="#beranda" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="#tentang-kami" class="hover:text-white transition">Tentang Kami</a></li>
                        <li><a href="#layanan" class="hover:text-white transition">Layanan Utama</a></li>
                        <li><a href="#cek-status" class="hover:text-white transition">Cek Status Unit</a></li>
                        <li><a href="#galeri" class="hover:text-white transition">Galeri Workshop</a></li>
                        <li><a href="{{ route('login') }}" class="text-blue-300 hover:text-white font-semibold transition">Portal Admin</a></li>
                    </ul>
                </div>

                {{-- Column 3: Services --}}
                <div data-reveal="up" data-reveal-delay="160" class="lg:col-span-3 space-y-3">
                    <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-white">Layanan Bengkel</h3>
                    <ul class="space-y-2.5 text-sm text-slate-300">
                        @forelse ($services as $srv)
                            <li><a href="#layanan" class="hover:text-white transition">{{ $srv->title }}</a></li>
                        @empty
                            <li>Perawatan Armada &amp; Kendaraan Niaga</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Column 4: Address, Hours & WhatsApp --}}
                <div data-reveal="up" data-reveal-delay="240" class="lg:col-span-3 space-y-3.5">
                    <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-white">Lokasi &amp; Kontak</h3>
                    <div class="space-y-2.5 text-sm">
                        <p class="text-slate-300 leading-relaxed">{{ $landingSetting->address }}</p>
                        <p class="text-xs text-slate-400">
                            Jam Operasional:<br>
                            <strong class="text-slate-200">{{ $landingSetting->operating_hours }}</strong>
                        </p>
                        <p class="font-mono text-sm font-semibold text-white">
                            WhatsApp: {{ $landingSetting->whatsapp_number }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <a href="{{ $waBookingUrl }}" target="_blank" rel="noopener noreferrer"
                           class="min-h-[42px] px-4 py-2 rounded-xl bg-kms-navy-800 hover:bg-kms-navy-700 text-white text-xs font-semibold inline-flex items-center transition">
                            Chat WhatsApp
                        </a>
                        @if ($landingSetting->google_maps_url)
                            <a href="{{ $landingSetting->google_maps_url }}" target="_blank" rel="noopener noreferrer"
                               class="min-h-[42px] px-4 py-2 rounded-xl border border-slate-600 hover:border-white text-slate-200 hover:text-white text-xs font-semibold inline-flex items-center transition">
                                Buka Google Maps
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <div>&copy; {{ date('Y') }} {{ $landingSetting->workshop_name }}. Hak cipta dilindungi.</div>
                <div>Sistem Administrasi Bengkel Terintegrasi</div>
            </div>
        </div>
    </footer>

    {{-- Floating Back-to-Top Button --}}
    <div
        x-data="{
            showTop: false,
            init() {
                this.showTop = window.scrollY > 500;
                window.addEventListener('scroll', () => {
                    this.showTop = window.scrollY > 500;
                }, { passive: true });
            }
        }"
        x-show="showTop"
        x-transition:enter="transition ease-[cubic-bezier(0.22,1,0.36,1)] duration-250"
        x-transition:enter-start="opacity-0 translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-3"
        style="display: none;"
        class="fixed bottom-6 right-6 z-30"
    >
        <a
            href="#beranda"
            aria-label="Kembali ke atas"
            class="min-w-[44px] min-h-[44px] w-11 h-11 rounded-full kms-btn-primary shadow-lg inline-flex items-center justify-center"
        >
            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
            </svg>
        </a>
    </div>
</x-layouts.landing>
