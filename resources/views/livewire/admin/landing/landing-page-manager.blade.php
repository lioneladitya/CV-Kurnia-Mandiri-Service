<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Kelola Landing Page Publik</h1>
            <p class="text-sm text-slate-500">Atur informasi profil bengkel, hero slider, daftar layanan, testimoni klien, dan galeri pengerjaan.</p>
        </div>
        <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer"
           class="px-4 py-2.5 rounded-xl border border-kms-navy-100 bg-white hover:bg-kms-navy-50 text-kms-navy-800 text-xs font-semibold shadow-2xs inline-flex items-center gap-2 self-start sm:self-auto transition">
            <span>Lihat Landing Page</span>
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
        </a>
    </div>

    {{-- Tab Navigation --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-1.5 shadow-2xs flex flex-wrap gap-1" role="tablist" aria-label="Kategori konten landing page">
        @foreach ([
            'settings' => 'Pengaturan Umum',
            'sliders' => 'Hero Slider (' . $sliders->count() . ')',
            'services' => 'Layanan (' . $services->count() . ')',
            'testimonials' => 'Testimoni (' . $testimonials->count() . ')',
            'gallery' => 'Galeri (' . $galleries->count() . ')',
        ] as $tabKey => $tabLabel)
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === $tabKey ? 'true' : 'false' }}"
                wire:click="setTab('{{ $tabKey }}')"
                class="min-h-[40px] px-4 py-2 rounded-xl text-xs font-semibold transition {{ $activeTab === $tabKey ? 'bg-kms-navy-800 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
            >
                {{ $tabLabel }}
            </button>
        @endforeach
    </div>

    {{-- TAB 1: Pengaturan Umum --}}
    @if ($activeTab === 'settings')
        <form wire:submit="saveGeneralSettings" class="bg-white rounded-2xl border border-slate-200 shadow-2xs p-6 space-y-5">
            <h2 class="font-display text-base font-bold text-slate-900 border-b border-slate-100 pb-3">Profil Bengkel, Tentang Kami &amp; Footer</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <label for="lp-workshop-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Bengkel *</label>
                    <input id="lp-workshop-name" type="text" wire:model="workshop_name" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    @error('workshop_name') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="lp-tagline" class="block text-xs font-semibold text-slate-700 mb-1">Tagline Singkat</label>
                    <input id="lp-tagline" type="text" wire:model="tagline" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="lp-whatsapp" class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp *</label>
                    <input id="lp-whatsapp" type="text" wire:model="whatsapp_number" placeholder="082277662112" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                    @error('whatsapp_number') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="lp-hours" class="block text-xs font-semibold text-slate-700 mb-1">Jam Operasional *</label>
                    <input id="lp-hours" type="text" wire:model="operating_hours" placeholder="Senin - Sabtu, 08:00 - 17:00 WIB" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    @error('operating_hours') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="lp-about-title" class="block text-xs font-semibold text-slate-700 mb-1">Judul Section Tentang Kami</label>
                    <input id="lp-about-title" type="text" wire:model="about_title" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="lp-about-desc" class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Tentang Kami *</label>
                    <textarea id="lp-about-desc" wire:model="about_description" rows="4" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
                    @error('about_description') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="lp-address" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Lengkap *</label>
                    <textarea id="lp-address" wire:model="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
                    @error('address') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="lp-maps" class="block text-xs font-semibold text-slate-700 mb-1">Link Google Maps</label>
                    <input id="lp-maps" type="url" wire:model="google_maps_url" placeholder="https://maps.google.com/..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="lp-footer" class="block text-xs font-semibold text-slate-700 mb-1">Teks Profil Singkat Footer</label>
                    <input id="lp-footer" type="text" wire:model="footer_text" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label for="lp-about-img" class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Section Tentang Kami</label>
                    <div class="flex flex-wrap items-center gap-4 p-4 rounded-xl border border-slate-200 bg-slate-50">
                        @if ($aboutImageUpload)
                            <img src="{{ $aboutImageUpload->temporaryUrl() }}" alt="Preview Foto Baru" class="w-32 h-24 rounded-lg object-cover border border-kms-navy-200">
                        @elseif ($existingAboutImage)
                            @php
                                $aboutPreview = str_starts_with($existingAboutImage, 'images/')
                                    ? asset($existingAboutImage)
                                    : ($landingSettingRecord ? route('landing.media', ['type' => 'setting', 'id' => $landingSettingRecord->id]) . '?v=' . $landingSettingRecord->updated_at?->timestamp : null);
                            @endphp
                            @if ($aboutPreview)
                                <img src="{{ $aboutPreview }}" alt="Foto Bengkel" class="w-32 h-24 rounded-lg object-cover border border-slate-200">
                            @endif
                            <button type="button" wire:click="removeAboutImage" class="text-xs font-semibold text-kms-red-600 hover:underline">Hapus Foto</button>
                        @endif
                        <input id="lp-about-img" type="file" wire:model="aboutImageUpload" accept="image/*" class="flex-1 text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-kms-navy-50 file:text-kms-navy-800">
                    </div>
                    @error('aboutImageUpload') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl kms-btn-primary text-sm font-semibold shadow-xs">
                    Simpan Pengaturan Umum
                </button>
            </div>
        </form>
    @endif

    {{-- TAB 2: Hero Sliders --}}
    @if ($activeTab === 'sliders')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <form wire:submit="saveSlider" class="xl:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4 self-start">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display text-sm font-bold text-slate-900">{{ $editingSliderId ? 'Edit Hero Slider' : 'Tambah Hero Slider Baru' }}</h2>
                    @if ($editingSliderId)
                        <button type="button" wire:click="resetSliderForm" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</button>
                    @endif
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Badge Label</label>
                        <input type="text" wire:model="slider_badge_text" placeholder="Contoh: Armada & Kendaraan Niaga" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Utama Slide *</label>
                        <input type="text" wire:model="slider_title" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('slider_title') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sub-judul</label>
                        <textarea wire:model="slider_subtitle" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Teks Tombol Kedua</label>
                            <input type="text" wire:model="slider_cta_text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Target URL / Anchor</label>
                            <input type="text" wire:model="slider_cta_url" placeholder="#layanan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                            <input type="number" wire:model="slider_sort_order" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-5">
                            <input type="checkbox" wire:model="slider_is_active" class="rounded border-slate-300 text-kms-navy-800">
                            <span>Aktifkan Slide</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Gambar Latar Slide {{ $editingSliderId ? '(Opsional jika tidak ganti)' : '*' }}</label>
                        @if ($sliderImageUpload)
                            <img src="{{ $sliderImageUpload->temporaryUrl() }}" alt="Preview Slide" class="mb-2 w-full h-32 rounded-xl object-cover border border-kms-navy-200">
                        @elseif ($existingSliderImage && $editingSliderId)
                            @php
                                $slRec = $sliders->firstWhere('id', $editingSliderId);
                            @endphp
                            @if ($slRec?->imageUrl())
                                <img src="{{ $slRec->imageUrl() }}" alt="Slide Saat Ini" class="mb-2 w-full h-32 rounded-xl object-cover border border-slate-200">
                            @endif
                        @endif
                        <input type="file" wire:model="sliderImageUpload" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-kms-navy-50 file:text-kms-navy-800">
                        @error('sliderImageUpload') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl kms-btn-primary text-sm font-semibold shadow-xs">
                    {{ $editingSliderId ? 'Perbarui Slide' : 'Tambah Slide' }}
                </button>
            </form>

            <div class="xl:col-span-7 space-y-3">
                @forelse ($sliders as $slide)
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            @if ($slide->imageUrl())
                                <img src="{{ $slide->imageUrl() }}" alt="{{ $slide->title }}" class="w-28 h-18 rounded-xl object-cover border border-slate-200 shrink-0">
                            @endif
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600">#{{ $slide->sort_order }}</span>
                                    @if ($slide->badge_text)
                                        <span class="text-[11px] font-semibold text-kms-navy-800">{{ $slide->badge_text }}</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $slide->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $slide->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="font-bold text-sm text-slate-900 mt-1">{{ $slide->title }}</div>
                                <div class="text-xs text-slate-500 line-clamp-2">{{ $slide->subtitle }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="toggleSliderActive({{ $slide->id }})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                {{ $slide->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" wire:click="editSlider({{ $slide->id }})" class="px-2.5 py-1.5 rounded-lg bg-kms-navy-50 text-kms-navy-800 text-xs font-semibold">Edit</button>
                            <button type="button" wire:click="deleteSlider({{ $slide->id }})" wire:confirm="Hapus hero slider ini?" class="px-2.5 py-1.5 rounded-lg bg-kms-red-50 text-kms-red-600 text-xs font-semibold">Hapus</button>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">Belum ada hero slider.</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 3: Layanan --}}
    @if ($activeTab === 'services')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <form wire:submit="saveService" class="xl:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4 self-start">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display text-sm font-bold text-slate-900">{{ $editingServiceId ? 'Edit Layanan' : 'Tambah Layanan Baru' }}</h2>
                    @if ($editingServiceId)
                        <button type="button" wire:click="resetServiceForm" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</button>
                    @endif
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Layanan *</label>
                        <input type="text" wire:model="service_title" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('service_title') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Layanan *</label>
                        <textarea wire:model="service_description" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                        @error('service_description') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ikon Bawaan</label>
                            <select wire:model="service_icon" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <option value="wrench">Kunci / Service Berkala</option>
                                <option value="engine">Mesin &amp; Kopling</option>
                                <option value="bolt">Kelistrikan &amp; AC</option>
                                <option value="tire">Ban, Aki &amp; Part</option>
                                <option value="truck">Armada Niaga</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                            <input type="number" wire:model="service_sort_order" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Atau Unggah Foto Layanan (Opsional)</label>
                        @if ($serviceImageUpload)
                            <img src="{{ $serviceImageUpload->temporaryUrl() }}" alt="Preview Foto Layanan" class="mb-2 w-32 h-20 rounded-lg object-cover border border-kms-navy-200">
                        @elseif ($existingServiceImage && $editingServiceId)
                            @php
                                $srvRec = $services->firstWhere('id', $editingServiceId);
                            @endphp
                            @if ($srvRec?->imageUrl())
                                <div class="mb-2 flex items-center gap-3">
                                    <img src="{{ $srvRec->imageUrl() }}" alt="Foto Layanan" class="w-32 h-20 rounded-lg object-cover border border-slate-200">
                                    <button type="button" wire:click="clearServiceImage" class="text-xs font-semibold text-kms-red-600 hover:underline">Pakai Ikon Saja</button>
                                </div>
                            @endif
                        @endif
                        <input type="file" wire:model="serviceImageUpload" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-kms-navy-50 file:text-kms-navy-800">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" wire:model="service_is_active" class="rounded border-slate-300 text-kms-navy-800">
                        <span>Tampilkan Layanan di Landing Page</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl kms-btn-primary text-sm font-semibold shadow-xs">
                    {{ $editingServiceId ? 'Perbarui Layanan' : 'Tambah Layanan' }}
                </button>
            </form>

            <div class="xl:col-span-7 space-y-3">
                @forelse ($services as $srv)
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600">#{{ $srv->sort_order }}</span>
                                <span class="font-bold text-sm text-slate-900">{{ $srv->title }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $srv->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $srv->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">{{ $srv->description }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="toggleServiceActive({{ $srv->id }})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                {{ $srv->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" wire:click="editService({{ $srv->id }})" class="px-2.5 py-1.5 rounded-lg bg-kms-navy-50 text-kms-navy-800 text-xs font-semibold">Edit</button>
                            <button type="button" wire:click="deleteService({{ $srv->id }})" wire:confirm="Hapus layanan {{ $srv->title }}?" class="px-2.5 py-1.5 rounded-lg bg-kms-red-50 text-kms-red-600 text-xs font-semibold">Hapus</button>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">Belum ada layanan.</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 4: Testimoni --}}
    @if ($activeTab === 'testimonials')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <form wire:submit="saveTestimonial" class="xl:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4 self-start">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display text-sm font-bold text-slate-900">{{ $editingTestimonialId ? 'Edit Testimoni' : 'Tambah Testimoni Klien' }}</h2>
                    @if ($editingTestimonialId)
                        <button type="button" wire:click="resetTestimonialForm" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</button>
                    @endif
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Klien / Bagian *</label>
                        <input type="text" wire:model="testimonial_client_name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('testimonial_client_name') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / Instansi</label>
                        <input type="text" wire:model="testimonial_company_name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Isi Ulasan *</label>
                        <textarea wire:model="testimonial_content" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                        @error('testimonial_content') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rating Bintang</label>
                            <select wire:model="testimonial_rating" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <option value="5">5 Bintang</option>
                                <option value="4">4 Bintang</option>
                                <option value="3">3 Bintang</option>
                                <option value="2">2 Bintang</option>
                                <option value="1">1 Bintang</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-5">
                            <input type="checkbox" wire:model="testimonial_is_active" class="rounded border-slate-300 text-kms-navy-800">
                            <span>Tampilkan</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl kms-btn-primary text-sm font-semibold shadow-xs">
                    {{ $editingTestimonialId ? 'Perbarui Testimoni' : 'Simpan Testimoni' }}
                </button>
            </form>

            <div class="xl:col-span-7 space-y-3">
                @forelse ($testimonials as $testi)
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-slate-900">{{ $testi->client_name }}</span>
                                @if ($testi->company_name)
                                    <span class="text-xs font-semibold text-kms-navy-800">{{ $testi->company_name }}</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $testi->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $testi->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">"{{ $testi->content }}" ({{ $testi->rating }}/5)</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" wire:click="toggleTestimonialActive({{ $testi->id }})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                {{ $testi->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" wire:click="editTestimonial({{ $testi->id }})" class="px-2.5 py-1.5 rounded-lg bg-kms-navy-50 text-kms-navy-800 text-xs font-semibold">Edit</button>
                            <button type="button" wire:click="deleteTestimonial({{ $testi->id }})" wire:confirm="Hapus testimoni ini?" class="px-2.5 py-1.5 rounded-lg bg-kms-red-50 text-kms-red-600 text-xs font-semibold">Hapus</button>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">Belum ada testimoni.</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 5: Galeri --}}
    @if ($activeTab === 'gallery')
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <form wire:submit="saveGallery" class="xl:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-2xs p-5 space-y-4 self-start">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display text-sm font-bold text-slate-900">{{ $editingGalleryId ? 'Edit Foto Galeri' : 'Tambah Foto Galeri' }}</h2>
                    @if ($editingGalleryId)
                        <button type="button" wire:click="resetGalleryForm" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Batal Edit</button>
                    @endif
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul / Keterangan Pengerjaan *</label>
                        <input type="text" wire:model="gallery_title" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('gallery_title') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                            <input type="text" wire:model="gallery_category" placeholder="Armada / Overhaul / Kelistrikan" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @error('gallery_category') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-5">
                            <input type="checkbox" wire:model="gallery_is_active" class="rounded border-slate-300 text-kms-navy-800">
                            <span>Tampilkan</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unggah Foto {{ $editingGalleryId ? '(Opsional jika tidak ganti)' : '*' }}</label>
                        @if ($galleryImageUpload)
                            <img src="{{ $galleryImageUpload->temporaryUrl() }}" alt="Preview Foto Galeri" class="mb-2 w-full h-36 rounded-xl object-cover border border-kms-navy-200">
                        @elseif ($existingGalleryImage && $editingGalleryId)
                            @php
                                $galRec = $galleries->firstWhere('id', $editingGalleryId);
                            @endphp
                            @if ($galRec?->imageUrl())
                                <img src="{{ $galRec->imageUrl() }}" alt="Foto Galeri" class="mb-2 w-full h-36 rounded-xl object-cover border border-slate-200">
                            @endif
                        @endif
                        <input type="file" wire:model="galleryImageUpload" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-kms-navy-50 file:text-kms-navy-800">
                        @error('galleryImageUpload') <span class="text-xs text-kms-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl kms-btn-primary text-sm font-semibold shadow-xs">
                    {{ $editingGalleryId ? 'Perbarui Foto' : 'Simpan Foto Galeri' }}
                </button>
            </form>

            <div class="xl:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 self-start">
                @forelse ($galleries as $gal)
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs flex flex-col">
                        @if ($gal->imageUrl())
                            <img src="{{ $gal->imageUrl() }}" alt="{{ $gal->title }}" class="w-full h-36 object-cover bg-slate-100">
                        @endif
                        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-kms-navy-800">{{ $gal->category }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $gal->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $gal->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="font-bold text-sm text-slate-900 mt-1">{{ $gal->title }}</div>
                            </div>
                            <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                <button type="button" wire:click="toggleGalleryActive({{ $gal->id }})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">
                                    {{ $gal->is_active ? 'Nonaktif' : 'Aktif' }}
                                </button>
                                <button type="button" wire:click="editGallery({{ $gal->id }})" class="px-2.5 py-1 rounded-lg bg-kms-navy-50 text-kms-navy-800 text-xs font-semibold">Edit</button>
                                <button type="button" wire:click="deleteGallery({{ $gal->id }})" wire:confirm="Hapus foto galeri ini?" class="px-2.5 py-1 rounded-lg bg-kms-red-50 text-kms-red-600 text-xs font-semibold ml-auto">Hapus</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="sm:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">Belum ada foto galeri.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>
