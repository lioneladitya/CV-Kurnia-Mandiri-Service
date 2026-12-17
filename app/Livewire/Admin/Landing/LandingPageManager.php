<?php

namespace App\Livewire\Admin\Landing;

use App\Models\LandingGallery;
use App\Models\LandingService;
use App\Models\LandingSetting;
use App\Models\LandingSlider;
use App\Models\LandingTestimonial;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Kelola Landing Page')]
class LandingPageManager extends Component
{
    use WithFileUploads;

    #[Url(except: 'settings')]
    public string $activeTab = 'settings';

    // Tab 1: Pengaturan Umum
    public ?int $settingId = null;
    public string $workshop_name = '';
    public string $tagline = '';
    public string $about_title = '';
    public string $about_description = '';
    public string $address = '';
    public string $whatsapp_number = '';
    public string $operating_hours = '';
    public string $google_maps_url = '';
    public string $footer_text = '';
    public ?string $existingAboutImage = null;
    public $aboutImageUpload = null;

    // Tab 2: Hero Slider
    public ?int $editingSliderId = null;
    public string $slider_badge_text = '';
    public string $slider_title = '';
    public string $slider_subtitle = '';
    public string $slider_cta_text = 'Lihat Layanan';
    public string $slider_cta_url = '#layanan';
    public int $slider_sort_order = 1;
    public bool $slider_is_active = true;
    public ?string $existingSliderImage = null;
    public $sliderImageUpload = null;

    // Tab 3: Layanan
    public ?int $editingServiceId = null;
    public string $service_title = '';
    public string $service_description = '';
    public string $service_icon = 'wrench';
    public int $service_sort_order = 1;
    public bool $service_is_active = true;
    public ?string $existingServiceImage = null;
    public $serviceImageUpload = null;

    // Tab 4: Testimoni
    public ?int $editingTestimonialId = null;
    public string $testimonial_client_name = '';
    public string $testimonial_company_name = '';
    public string $testimonial_content = '';
    public int $testimonial_rating = 5;
    public bool $testimonial_is_active = true;

    // Tab 5: Galeri
    public ?int $editingGalleryId = null;
    public string $gallery_title = '';
    public string $gallery_category = 'Armada';
    public bool $gallery_is_active = true;
    public ?string $existingGalleryImage = null;
    public $galleryImageUpload = null;

    public function mount(): void
    {
        $this->loadGeneralSettings();
        $this->slider_sort_order = LandingSlider::query()->count() + 1;
        $this->service_sort_order = LandingService::query()->count() + 1;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['settings', 'sliders', 'services', 'testimonials', 'gallery'], true)) {
            $this->activeTab = $tab;
            $this->resetValidation();
        }
    }

    private function loadGeneralSettings(): void
    {
        $setting = LandingSetting::query()->first();
        if (! $setting) {
            $setting = LandingSetting::current();
        }

        $this->settingId = $setting->exists ? $setting->id : null;
        $this->workshop_name = (string) $setting->workshop_name;
        $this->tagline = (string) ($setting->tagline ?? '');
        $this->about_title = (string) ($setting->about_title ?? '');
        $this->about_description = (string) $setting->about_description;
        $this->address = (string) $setting->address;
        $this->whatsapp_number = (string) $setting->whatsapp_number;
        $this->operating_hours = (string) $setting->operating_hours;
        $this->google_maps_url = (string) ($setting->google_maps_url ?? '');
        $this->footer_text = (string) ($setting->footer_text ?? '');
        $this->existingAboutImage = $setting->about_image_path;
    }

    public function saveGeneralSettings(): void
    {
        $validated = $this->validate([
            'workshop_name' => ['required', 'string', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'about_title' => ['nullable', 'string', 'max:200'],
            'about_description' => ['required', 'string'],
            'address' => ['required', 'string'],
            'whatsapp_number' => ['required', 'string', 'max:40'],
            'operating_hours' => ['required', 'string', 'max:200'],
            'google_maps_url' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string'],
            'aboutImageUpload' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($validated['aboutImageUpload']);
        $aboutPath = $this->existingAboutImage;

        if ($this->aboutImageUpload) {
            $this->deleteStoredFile($aboutPath);
            $aboutPath = $this->aboutImageUpload->store('landing/about', 'public');
        }

        $validated['about_image_path'] = $aboutPath;

        $record = $this->settingId
            ? LandingSetting::query()->findOrFail($this->settingId)
            : (LandingSetting::query()->first() ?? new LandingSetting());

        $record->fill($validated)->save();

        $this->settingId = $record->id;
        $this->existingAboutImage = $record->about_image_path;
        $this->aboutImageUpload = null;

        session()->flash('success', 'Pengaturan umum landing page berhasil disimpan.');
    }

    public function removeAboutImage(): void
    {
        $this->deleteStoredFile($this->existingAboutImage);
        $this->existingAboutImage = null;
        $this->aboutImageUpload = null;

        if ($this->settingId) {
            LandingSetting::query()->whereKey($this->settingId)->update(['about_image_path' => null]);
        }
    }

    // --- Hero Sliders CRUD ---
    public function editSlider(int $id): void
    {
        $slider = LandingSlider::query()->findOrFail($id);
        $this->editingSliderId = $slider->id;
        $this->slider_badge_text = (string) ($slider->badge_text ?? '');
        $this->slider_title = $slider->title;
        $this->slider_subtitle = (string) ($slider->subtitle ?? '');
        $this->slider_cta_text = (string) ($slider->cta_text ?? '');
        $this->slider_cta_url = (string) ($slider->cta_url ?? '');
        $this->slider_sort_order = (int) $slider->sort_order;
        $this->slider_is_active = (bool) $slider->is_active;
        $this->existingSliderImage = $slider->image_path;
        $this->sliderImageUpload = null;
        $this->resetValidation();
    }

    public function resetSliderForm(): void
    {
        $this->editingSliderId = null;
        $this->slider_badge_text = '';
        $this->slider_title = '';
        $this->slider_subtitle = '';
        $this->slider_cta_text = 'Lihat Layanan';
        $this->slider_cta_url = '#layanan';
        $this->slider_sort_order = LandingSlider::query()->count() + 1;
        $this->slider_is_active = true;
        $this->existingSliderImage = null;
        $this->sliderImageUpload = null;
        $this->resetValidation();
    }

    public function saveSlider(): void
    {
        $this->validate([
            'slider_badge_text' => ['nullable', 'string', 'max:100'],
            'slider_title' => ['required', 'string', 'max:200'],
            'slider_subtitle' => ['nullable', 'string'],
            'slider_cta_text' => ['nullable', 'string', 'max:80'],
            'slider_cta_url' => ['nullable', 'string', 'max:255'],
            'slider_sort_order' => ['required', 'integer', 'min:0'],
            'slider_is_active' => ['boolean'],
            'sliderImageUpload' => [$this->editingSliderId || $this->existingSliderImage ? 'nullable' : 'required', 'image', 'max:5120'],
        ], [
            'slider_title.required' => 'Judul slide wajib diisi.',
            'sliderImageUpload.required' => 'Foto hero slide wajib diunggah.',
        ]);

        $imagePath = $this->existingSliderImage;
        if ($this->sliderImageUpload) {
            $this->deleteStoredFile($imagePath);
            $imagePath = $this->sliderImageUpload->store('landing/sliders', 'public');
        }

        $payload = [
            'badge_text' => $this->slider_badge_text ?: null,
            'title' => $this->slider_title,
            'subtitle' => $this->slider_subtitle ?: null,
            'image_path' => $imagePath,
            'cta_text' => $this->slider_cta_text ?: null,
            'cta_url' => $this->slider_cta_url ?: '#layanan',
            'sort_order' => $this->slider_sort_order,
            'is_active' => $this->slider_is_active,
        ];

        if ($this->editingSliderId) {
            LandingSlider::query()->findOrFail($this->editingSliderId)->update($payload);
            session()->flash('success', 'Hero slider berhasil diperbarui.');
        } else {
            LandingSlider::query()->create($payload);
            session()->flash('success', 'Hero slider baru berhasil ditambahkan.');
        }

        $this->resetSliderForm();
    }

    public function toggleSliderActive(int $id): void
    {
        $slider = LandingSlider::query()->findOrFail($id);
        $slider->update(['is_active' => ! $slider->is_active]);
    }

    public function deleteSlider(int $id): void
    {
        $slider = LandingSlider::query()->findOrFail($id);
        $this->deleteStoredFile($slider->image_path);
        $slider->delete();
        if ($this->editingSliderId === $id) {
            $this->resetSliderForm();
        }
        session()->flash('success', 'Hero slider berhasil dihapus.');
    }

    // --- Services CRUD ---
    public function editService(int $id): void
    {
        $service = LandingService::query()->findOrFail($id);
        $this->editingServiceId = $service->id;
        $this->service_title = $service->title;
        $this->service_description = $service->description;
        $this->service_sort_order = (int) $service->sort_order;
        $this->service_is_active = (bool) $service->is_active;
        if ($service->hasUploadedImage()) {
            $this->existingServiceImage = $service->icon_or_image;
            $this->service_icon = 'wrench';
        } else {
            $this->existingServiceImage = null;
            $this->service_icon = (string) ($service->icon_or_image ?: 'wrench');
        }
        $this->serviceImageUpload = null;
        $this->resetValidation();
    }

    public function resetServiceForm(): void
    {
        $this->editingServiceId = null;
        $this->service_title = '';
        $this->service_description = '';
        $this->service_icon = 'wrench';
        $this->service_sort_order = LandingService::query()->count() + 1;
        $this->service_is_active = true;
        $this->existingServiceImage = null;
        $this->serviceImageUpload = null;
        $this->resetValidation();
    }

    public function saveService(): void
    {
        $this->validate([
            'service_title' => ['required', 'string', 'max:160'],
            'service_description' => ['required', 'string'],
            'service_icon' => ['required', Rule::in(['wrench', 'engine', 'bolt', 'tire', 'truck'])],
            'service_sort_order' => ['required', 'integer', 'min:0'],
            'service_is_active' => ['boolean'],
            'serviceImageUpload' => ['nullable', 'image', 'max:3072'],
        ], [
            'service_title.required' => 'Nama layanan wajib diisi.',
            'service_description.required' => 'Deskripsi layanan wajib diisi.',
        ]);

        $iconOrImage = $this->existingServiceImage ?: $this->service_icon;
        if ($this->serviceImageUpload) {
            $this->deleteStoredFile($this->existingServiceImage);
            $iconOrImage = $this->serviceImageUpload->store('landing/services', 'public');
        }

        $payload = [
            'title' => $this->service_title,
            'description' => $this->service_description,
            'icon_or_image' => $iconOrImage,
            'sort_order' => $this->service_sort_order,
            'is_active' => $this->service_is_active,
        ];

        if ($this->editingServiceId) {
            LandingService::query()->findOrFail($this->editingServiceId)->update($payload);
            session()->flash('success', 'Layanan berhasil diperbarui.');
        } else {
            LandingService::query()->create($payload);
            session()->flash('success', 'Layanan baru berhasil ditambahkan.');
        }

        $this->resetServiceForm();
    }

    public function clearServiceImage(): void
    {
        $this->deleteStoredFile($this->existingServiceImage);
        $this->existingServiceImage = null;
        $this->serviceImageUpload = null;

        if ($this->editingServiceId) {
            LandingService::query()->whereKey($this->editingServiceId)->update(['icon_or_image' => $this->service_icon]);
        }
    }

    public function toggleServiceActive(int $id): void
    {
        $service = LandingService::query()->findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);
    }

    public function deleteService(int $id): void
    {
        $service = LandingService::query()->findOrFail($id);
        if ($service->hasUploadedImage()) {
            $this->deleteStoredFile($service->icon_or_image);
        }
        $service->delete();
        if ($this->editingServiceId === $id) {
            $this->resetServiceForm();
        }
        session()->flash('success', 'Layanan berhasil dihapus.');
    }

    // --- Testimonials CRUD ---
    public function editTestimonial(int $id): void
    {
        $item = LandingTestimonial::query()->findOrFail($id);
        $this->editingTestimonialId = $item->id;
        $this->testimonial_client_name = $item->client_name;
        $this->testimonial_company_name = (string) ($item->company_name ?? '');
        $this->testimonial_content = $item->content;
        $this->testimonial_rating = (int) $item->rating;
        $this->testimonial_is_active = (bool) $item->is_active;
        $this->resetValidation();
    }

    public function resetTestimonialForm(): void
    {
        $this->editingTestimonialId = null;
        $this->testimonial_client_name = '';
        $this->testimonial_company_name = '';
        $this->testimonial_content = '';
        $this->testimonial_rating = 5;
        $this->testimonial_is_active = true;
        $this->resetValidation();
    }

    public function saveTestimonial(): void
    {
        $this->validate([
            'testimonial_client_name' => ['required', 'string', 'max:150'],
            'testimonial_company_name' => ['nullable', 'string', 'max:180'],
            'testimonial_content' => ['required', 'string'],
            'testimonial_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'testimonial_is_active' => ['boolean'],
        ], [
            'testimonial_client_name.required' => 'Nama klien wajib diisi.',
            'testimonial_content.required' => 'Isi testimoni wajib diisi.',
        ]);

        $payload = [
            'client_name' => $this->testimonial_client_name,
            'company_name' => $this->testimonial_company_name ?: null,
            'content' => $this->testimonial_content,
            'rating' => $this->testimonial_rating,
            'is_active' => $this->testimonial_is_active,
        ];

        if ($this->editingTestimonialId) {
            LandingTestimonial::query()->findOrFail($this->editingTestimonialId)->update($payload);
            session()->flash('success', 'Testimoni berhasil diperbarui.');
        } else {
            LandingTestimonial::query()->create($payload);
            session()->flash('success', 'Testimoni baru berhasil ditambahkan.');
        }

        $this->resetTestimonialForm();
    }

    public function toggleTestimonialActive(int $id): void
    {
        $item = LandingTestimonial::query()->findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
    }

    public function deleteTestimonial(int $id): void
    {
        LandingTestimonial::query()->findOrFail($id)->delete();
        if ($this->editingTestimonialId === $id) {
            $this->resetTestimonialForm();
        }
        session()->flash('success', 'Testimoni berhasil dihapus.');
    }

    // --- Gallery CRUD ---
    public function editGallery(int $id): void
    {
        $item = LandingGallery::query()->findOrFail($id);
        $this->editingGalleryId = $item->id;
        $this->gallery_title = $item->title;
        $this->gallery_category = $item->category;
        $this->gallery_is_active = (bool) $item->is_active;
        $this->existingGalleryImage = $item->image_path;
        $this->galleryImageUpload = null;
        $this->resetValidation();
    }

    public function resetGalleryForm(): void
    {
        $this->editingGalleryId = null;
        $this->gallery_title = '';
        $this->gallery_category = 'Armada';
        $this->gallery_is_active = true;
        $this->existingGalleryImage = null;
        $this->galleryImageUpload = null;
        $this->resetValidation();
    }

    public function saveGallery(): void
    {
        $this->validate([
            'gallery_title' => ['required', 'string', 'max:180'],
            'gallery_category' => ['required', 'string', 'max:80'],
            'gallery_is_active' => ['boolean'],
            'galleryImageUpload' => [$this->editingGalleryId || $this->existingGalleryImage ? 'nullable' : 'required', 'image', 'max:5120'],
        ], [
            'gallery_title.required' => 'Judul foto galeri wajib diisi.',
            'galleryImageUpload.required' => 'Foto galeri wajib diunggah.',
        ]);

        $imagePath = $this->existingGalleryImage;
        if ($this->galleryImageUpload) {
            $this->deleteStoredFile($imagePath);
            $imagePath = $this->galleryImageUpload->store('landing/galleries', 'public');
        }

        $payload = [
            'title' => $this->gallery_title,
            'category' => $this->gallery_category,
            'image_path' => $imagePath,
            'is_active' => $this->gallery_is_active,
        ];

        if ($this->editingGalleryId) {
            LandingGallery::query()->findOrFail($this->editingGalleryId)->update($payload);
            session()->flash('success', 'Foto galeri berhasil diperbarui.');
        } else {
            LandingGallery::query()->create($payload);
            session()->flash('success', 'Foto galeri baru berhasil ditambahkan.');
        }

        $this->resetGalleryForm();
    }

    public function toggleGalleryActive(int $id): void
    {
        $item = LandingGallery::query()->findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);
    }

    public function deleteGallery(int $id): void
    {
        $item = LandingGallery::query()->findOrFail($id);
        $this->deleteStoredFile($item->image_path);
        $item->delete();
        if ($this->editingGalleryId === $id) {
            $this->resetGalleryForm();
        }
        session()->flash('success', 'Foto galeri berhasil dihapus.');
    }

    private function deleteStoredFile(?string $path): void
    {
        if (! $path || str_starts_with($path, 'images/')) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function render(): View
    {
        return view('livewire.admin.landing.landing-page-manager', [
            'landingSettingRecord' => LandingSetting::query()->first(),
            'sliders' => LandingSlider::query()->ordered()->get(),
            'services' => LandingService::query()->ordered()->get(),
            'testimonials' => LandingTestimonial::query()->orderBy('id')->get(),
            'galleries' => LandingGallery::query()->orderByDesc('id')->get(),
        ]);
    }
}
