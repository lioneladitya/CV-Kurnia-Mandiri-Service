<x-layouts.guest title="Login Sistem Bengkel">
    <div class="min-h-screen grid lg:grid-cols-12 bg-[#F6FAFF]">
        {{-- Left Corporate Brand & Workflow Showcase --}}
        <aside class="hidden lg:flex lg:col-span-7 relative overflow-hidden bg-gradient-to-br from-[#1252CC] via-[#1B68E8] to-[#4A96F5] text-white flex-col justify-between p-10 xl:p-14">
            {{-- Top Animated Blue Brand Hairline --}}
            <div class="absolute top-0 inset-x-0 h-1.5 kms-brand-bar"></div>

            {{-- Subtle Engineering Grid + Soft Animated Ambient Glow --}}
            <div class="absolute inset-0 kms-grid-bg pointer-events-none"></div>
            <div class="absolute -top-24 -left-24 w-96 h-96 rounded-full bg-white/20 blur-3xl kms-hero-glow pointer-events-none"></div>
            <div class="absolute -bottom-28 -right-20 w-96 h-96 rounded-full bg-sky-200/20 blur-3xl kms-hero-glow pointer-events-none" style="animation-delay: 2.5s;"></div>

            {{-- Top Brand Lockup --}}
            <div class="relative z-10 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="rounded-xl bg-white px-3.5 py-2 shadow-lg shadow-kms-navy-950/20 border border-white/45">
                        <img src="{{ asset('images/kms-logo.png') }}" alt="KM Service" class="h-10 w-auto">
                    </div>
                    <div>
                        <div class="font-display text-sm font-bold tracking-wider uppercase text-white">{{ $setting->name }}</div>
                        <div class="text-xs text-blue-100">{{ $setting->city ?: 'Rajabasa, Bandar Lampung' }}</div>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/18 border border-white/30 text-[11px] font-semibold tracking-wide text-white backdrop-blur-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-200"></span>
                    Fleet Maintenance &amp; Workshop ERP
                </span>
            </div>

            {{-- Center Value Proposition & 5-Stage Pipeline --}}
            <div class="relative z-10 my-auto py-10 space-y-8 max-w-2xl">
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/18 border border-white/30 text-[11px] font-semibold uppercase tracking-widest text-white backdrop-blur-xs">
                        <span class="w-2 h-2 rounded-full bg-white"></span>
                        Integrated Workshop Administration
                    </div>
                    <h1 class="font-display text-3xl xl:text-4xl font-bold tracking-tight leading-tight text-white">
                        Sistem Administrasi Bengkel Terintegrasi
                    </h1>
                    <p class="text-sm xl:text-base text-blue-50 leading-relaxed">
                        {{ $setting->tagline ?: 'Kelola Work Order armada, Estimasi & Sales Order, PKB bengkel, Sales Invoice, hingga pelunasan Customer Receipt secara berantai tanpa input ulang.' }}
                    </p>
                </div>

                {{-- 5-Stage Chained Workflow Visual Strip --}}
                <div class="space-y-2.5">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-blue-100">Alur Dokumen Berantai (1-Klik Konversi)</div>
                    <div class="grid grid-cols-5 gap-2.5">
                        @foreach ([
                            ['1', 'Work Order', 'WO & Keluhan'],
                            ['2', 'Estimasi/SO', 'Persetujuan'],
                            ['3', 'PKB Bengkel', 'Serial Number'],
                            ['4', 'Sales Invoice', 'Faktur Resmi'],
                            ['5', 'Cust. Receipt', 'Pelunasan'],
                        ] as $stepIdx => [$no, $titleStep, $subStep])
                            <div class="rounded-xl bg-white/16 border border-white/28 backdrop-blur-sm p-3 hover:bg-white/24 hover:-translate-y-0.5 transition-all duration-200 kms-animate-up" style="animation-delay: {{ ($stepIdx + 1) * 70 }}ms;">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="w-5 h-5 rounded-full bg-white text-kms-navy-800 text-[10px] font-bold flex items-center justify-center shadow-xs">{{ $no }}</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-200"></span>
                                </div>
                                <div class="font-display text-xs font-bold text-white truncate">{{ $titleStep }}</div>
                                <div class="text-[10px] text-blue-100 truncate mt-0.5">{{ $subStep }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Footer Contact Bar --}}
            <div class="relative z-10 pt-6 border-t border-white/25 flex flex-wrap items-center justify-between gap-4 text-xs text-blue-50">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>{{ str_replace(["\r\n", "\n"], ', ', (string) $setting->address) }}{{ $setting->city ? ' — ' . $setting->city : '' }}</span>
                </div>
                @if ($setting->phone)
                    <div class="flex items-center gap-2 font-mono font-semibold text-white bg-white/15 px-3 py-1 rounded-full border border-white/25">
                        <svg class="w-3.5 h-3.5 text-sky-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span>{{ $setting->phone }}</span>
                    </div>
                @endif
            </div>
        </aside>

        {{-- Right Sign-In Panel --}}
        <main class="lg:col-span-5 flex flex-col justify-center items-center px-5 py-10 sm:px-10 bg-[#F6FAFF]">
            <div class="w-full max-w-md space-y-6">
                {{-- Mobile Brand Header --}}
                <div class="text-center lg:hidden space-y-3">
                    <div class="inline-flex items-center justify-center rounded-2xl bg-white px-4 py-2.5 shadow-md border border-slate-200">
                        <img src="{{ asset('images/kms-logo.png') }}" alt="KM Service" class="h-10 w-auto">
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-kms-navy-950">{{ $setting->name }}</h1>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $setting->tagline ?: 'Sistem Administrasi Bengkel Terintegrasi' }}</p>
                    </div>
                </div>

                {{-- Elevated Sign-In Card --}}
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xl shadow-kms-navy-950/10 overflow-hidden kms-animate-up">
                    {{-- Crisp Animated Brand Top Accent Bar --}}
                    <div class="h-1.5 w-full kms-brand-bar"></div>

                    <div class="p-7 sm:p-8">
                        <div class="mb-6">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-kms-navy-50 text-kms-navy-800 border border-kms-navy-100 text-[11px] font-semibold mb-2">
                                Portal Administrasi Bengkel
                            </span>
                            <h2 class="font-display text-xl font-bold text-slate-900 tracking-tight">Masuk ke <span class="text-kms-navy-800">Panel Bengkel</span></h2>
                            <p class="text-xs text-slate-500 mt-1">Silakan masuk menggunakan akun Admin atau Service Advisor Anda.</p>
                        </div>

                        @if ($errors->any())
                            <div class="mb-5 rounded-xl bg-kms-red-50 border border-kms-red-100 p-3.5 text-xs text-kms-red-700 flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-kms-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" class="space-y-4" id="kms-login-form">
                            @csrf

                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                    </span>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        required
                                        autofocus
                                        autocomplete="email"
                                        placeholder="admin@kurniamandiri.co.id"
                                        class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-kms-navy-800 focus:ring-3 focus:ring-kms-navy-800/15 focus:outline-none transition"
                                    >
                                </div>
                            </div>

                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                                <div class="relative">
                                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    </span>
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="••••••••"
                                        class="w-full rounded-xl border border-slate-300 bg-slate-50/50 pl-10 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-kms-navy-800 focus:ring-3 focus:ring-kms-navy-800/15 focus:outline-none transition"
                                    >
                                    <button
                                        type="button"
                                        id="kms-toggle-password"
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-md text-slate-400 hover:text-kms-navy-800 transition cursor-pointer"
                                    >
                                        <svg id="kms-eye-open" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <svg id="kms-eye-closed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1">
                                <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer select-none">
                                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-kms-navy-800 focus:ring-kms-navy-700">
                                    <span>Ingat sesi saya</span>
                                </label>
                            </div>

                            <button
                                type="submit"
                                id="kms-login-submit"
                                class="kms-shine group w-full py-3 px-4 rounded-xl kms-btn-primary font-semibold text-sm shadow-sm flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span id="kms-login-label">Masuk Sistem</span>
                                <svg class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} {{ $setting->name }}.
            </div>
        </main>
    </div>

    <script>
        (function () {
            const toggleBtn = document.getElementById('kms-toggle-password');
            const passwordInput = document.getElementById('password');
            const eyeOpen = document.getElementById('kms-eye-open');
            const eyeClosed = document.getElementById('kms-eye-closed');
            const loginForm = document.getElementById('kms-login-form');
            const submitBtn = document.getElementById('kms-login-submit');
            const submitLabel = document.getElementById('kms-login-label');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    if (eyeOpen && eyeClosed) {
                        eyeOpen.classList.toggle('hidden', isPassword);
                        eyeClosed.classList.toggle('hidden', !isPassword);
                    }
                });
            }

            if (loginForm && submitBtn && submitLabel) {
                loginForm.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-85', 'cursor-wait');
                    submitLabel.textContent = 'Memverifikasi Akun...';
                });
            }
        })();
    </script>
</x-layouts.guest>
