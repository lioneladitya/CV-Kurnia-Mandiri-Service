<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkOrderStatus;
use App\Livewire\Admin\Landing\LandingPageManager;
use App\Livewire\Public\ServiceStatusChecker;
use App\Models\Customer;
use App\Models\LandingGallery;
use App\Models\LandingService;
use App\Models\LandingSetting;
use App\Models\LandingSlider;
use App\Models\LandingTestimonial;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Database\Seeders\LandingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LandingPageAndCmsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Administrator',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_public_landing_page_renders_seeded_cms_content_without_em_dash(): void
    {
        $this->seed(LandingPageSeeder::class);
        config()->set('workshop.redirect_home_to_login', false);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('CV. KURNIA MANDIRI SERVICE')
            ->assertSee('Perawatan Armada Terjadwal, Operasional Bisnis Tetap Lancar')
            ->assertSee('Service Berkala Armada')
            ->assertSee('Overhaul Mesin & Kopling')
            ->assertSee('Cek Status Pengerjaan Kendaraan')
            ->assertSee('https://wa.me/6282277662112')
            ->assertSee(route('login'));

        $this->assertStringNotContainsString('—', $response->getContent());
    }

    public function test_public_service_status_checker_displays_safe_progress_and_hides_prices(): void
    {
        $customer = Customer::query()->create([
            'code' => 'CUST-99',
            'name' => 'PT BATAVIA PROSPERINDO TRANS TBK',
            'customer_type' => 'company',
            'address' => 'Tangerang',
            'default_terms' => '1/30 n/30',
        ]);

        $vehicle = Vehicle::query()->create([
            'customer_id' => $customer->id,
            'plate_number' => 'B 9858 SCP',
            'brand' => 'Isuzu',
            'model' => 'ELF NMR L',
            'last_odometer' => 249472,
        ]);

        WorkOrder::query()->create([
            'pkb_number' => 'PKB/26/1099',
            'job_date' => '2026-12-02',
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'po_wo_number' => 'WO 2026/89242',
            'vehicle_plate_snapshot' => 'B 9858 SCP',
            'vehicle_description_snapshot' => 'Isuzu ELF NMR L',
            'odometer' => 249472,
            'status' => WorkOrderStatus::InProgress,
        ]);

        // Search by plate number
        Livewire::test(ServiceStatusChecker::class)
            ->set('query', 'B 9858 SCP')
            ->call('checkStatus')
            ->assertHasNoErrors()
            ->assertSee('B 9858 SCP')
            ->assertSee('PKB/26/1099')
            ->assertSee('Sedang Dikerjakan Mekanik')
            ->assertDontSee('7.600.000');

        // Search by WO number
        Livewire::test(ServiceStatusChecker::class)
            ->set('query', 'WO 2026/89242')
            ->call('checkStatus')
            ->assertHasNoErrors()
            ->assertSee('PKB/26/1099');

        // Not found state
        Livewire::test(ServiceStatusChecker::class)
            ->set('query', 'BE 0000 XX')
            ->call('checkStatus')
            ->assertSee('Data pengerjaan tidak ditemukan');
    }

    public function test_admin_can_manage_landing_page_cms_across_all_tabs_and_media_routes(): void
    {
        $this->get('/admin/landing-page')->assertRedirect(route('login'));

        $this->seed(LandingPageSeeder::class);
        $this->actingAs($this->admin);
        Storage::fake('public');

        $this->get(route('admin.landing-page.index'))
            ->assertOk()
            ->assertSee('Kelola Landing Page Publik');

        // 1. Update General Settings + About Image
        $aboutFile = UploadedFile::fake()->image('workshop-front.jpg', 800, 600);
        Livewire::test(LandingPageManager::class)
            ->set('workshop_name', 'CV. KURNIA MANDIRI SERVICE')
            ->set('whatsapp_number', '082277662112')
            ->set('about_title', 'Bengkel Armada Terpercaya di Bandar Lampung')
            ->set('aboutImageUpload', $aboutFile)
            ->call('saveGeneralSettings')
            ->assertHasNoErrors();

        $setting = LandingSetting::query()->firstOrFail();
        $this->assertSame('Bengkel Armada Terpercaya di Bandar Lampung', $setting->about_title);
        $this->assertNotNull($setting->about_image_path);
        Storage::disk('public')->assertExists($setting->about_image_path);

        $this->get(route('landing.media', ['type' => 'setting', 'id' => $setting->id]))
            ->assertOk();

        // 2. Create & Toggle Hero Slider
        $sliderFile = UploadedFile::fake()->image('slide-new.jpg', 1200, 675);
        Livewire::test(LandingPageManager::class)
            ->call('setTab', 'sliders')
            ->set('slider_badge_text', 'Promo Armada')
            ->set('slider_title', 'Paket Service Berkala Truk Diesel')
            ->set('slider_subtitle', 'Pengecekan menyeluruh armada logistik.')
            ->set('slider_sort_order', 4)
            ->set('sliderImageUpload', $sliderFile)
            ->call('saveSlider')
            ->assertHasNoErrors();

        $newSlider = LandingSlider::query()->where('title', 'Paket Service Berkala Truk Diesel')->firstOrFail();
        $this->assertTrue($newSlider->is_active);
        Livewire::test(LandingPageManager::class)->call('toggleSliderActive', $newSlider->id);
        $this->assertFalse($newSlider->fresh()->is_active);

        // 3. Create Service
        Livewire::test(LandingPageManager::class)
            ->call('setTab', 'services')
            ->set('service_title', 'Spooring & Balancing Truk')
            ->set('service_description', 'Penyetelan sudut roda kendaraan niaga.')
            ->set('service_icon', 'tire')
            ->set('service_sort_order', 5)
            ->call('saveService')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('landing_services', ['title' => 'Spooring & Balancing Truk']);

        // 4. Create Testimonial
        Livewire::test(LandingPageManager::class)
            ->call('setTab', 'testimonials')
            ->set('testimonial_client_name', 'Bpk. Ahmad')
            ->set('testimonial_company_name', 'PT Armada Prima')
            ->set('testimonial_content', 'Pelayanan mekanik cepat dan berkas WO sangat rapi.')
            ->set('testimonial_rating', 5)
            ->call('saveTestimonial')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('landing_testimonials', ['client_name' => 'Bpk. Ahmad']);

        // 5. Create & Delete Gallery Item (verifying file cleanup)
        $galFile = UploadedFile::fake()->image('gal-test.jpg', 800, 600);
        Livewire::test(LandingPageManager::class)
            ->call('setTab', 'gallery')
            ->set('gallery_title', 'Penggantian Kampas Rem Hino')
            ->set('gallery_category', 'Rem')
            ->set('galleryImageUpload', $galFile)
            ->call('saveGallery')
            ->assertHasNoErrors();

        $gal = LandingGallery::query()->where('title', 'Penggantian Kampas Rem Hino')->firstOrFail();
        $storedGalPath = $gal->image_path;
        Storage::disk('public')->assertExists($storedGalPath);

        Livewire::test(LandingPageManager::class)->call('deleteGallery', $gal->id);
        $this->assertNull(LandingGallery::query()->find($gal->id));
        Storage::disk('public')->assertMissing($storedGalPath);
    }
}
