<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\CatalogItems\CatalogItemIndex;
use App\Livewire\Admin\Customers\CustomerIndex;
use App\Livewire\Admin\Settings\WorkshopSettings;
use App\Livewire\Admin\Vehicles\VehicleIndex;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\ServiceAdvisor;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Admin KMS',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
    }

    public function test_can_create_customer_vehicle_with_odo_log_catalog_and_settings(): void
    {
        $this->actingAs($this->admin);

        // Customer CRUD
        Livewire::test(CustomerIndex::class)
            ->call('openCreate')
            ->set('code', 'CUST-999')
            ->set('name', 'PT. Armada Uji Coba')
            ->set('customer_type', 'company')
            ->set('pic_name', 'Bpk. Budi')
            ->set('phone', '08123456789')
            ->set('default_terms', '1/30 n/30')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::query()->where('code', 'CUST-999')->firstOrFail();

        // Vehicle CRUD + Odometer Log
        Livewire::test(VehicleIndex::class)
            ->call('openCreate')
            ->set('customer_id', (string) $customer->id)
            ->set('plate_number', 'b 1234 xyz')
            ->set('brand', 'Hino')
            ->set('model', 'Dutro 130 HD')
            ->set('year', '2024')
            ->set('last_odometer', 15000)
            ->call('save')
            ->assertHasNoErrors();

        $vehicle = Vehicle::query()->where('plate_number', 'B 1234 XYZ')->firstOrFail();
        $this->assertSame(15000, $vehicle->last_odometer);

        Livewire::test(VehicleIndex::class)
            ->call('openOdometerHistory', $vehicle->id)
            ->set('newOdometer', 18500)
            ->set('newOdometerDate', now()->toDateString())
            ->set('newOdometerNotes', 'Servis berkala')
            ->call('addOdometerLog')
            ->assertHasNoErrors();

        $this->assertSame(18500, $vehicle->fresh()->last_odometer);
        $this->assertSame(2, $vehicle->odometerLogs()->count());

        // Catalog Item CRUD
        Livewire::test(CatalogItemIndex::class)
            ->call('openCreate')
            ->set('code', 'sp-ban-test')
            ->set('name', 'Ban Bridgestone Test')
            ->set('category', 'sparepart')
            ->set('unit', 'PCS')
            ->set('default_price', '3500000')
            ->set('requires_serial_number', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('catalog_items', [
            'code' => 'SP-BAN-TEST',
            'requires_serial_number' => true,
        ]);

        // Workshop Settings + Bank + SA
        Livewire::test(WorkshopSettings::class)
            ->set('name', 'CV. KURNIA MANDIRI SERVICE')
            ->set('city', 'Bekasi')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->call('openCreateBank')
            ->set('bank_name', 'BCA')
            ->set('account_number', '1234567890')
            ->set('account_holder', 'CV. KURNIA MANDIRI SERVICE')
            ->set('bank_is_default', true)
            ->call('saveBank')
            ->assertHasNoErrors()
            ->call('openCreateSa')
            ->set('sa_code', 'SA-100')
            ->set('sa_name', 'Andi SA')
            ->call('saveSa')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('workshop_settings', ['name' => 'CV. KURNIA MANDIRI SERVICE']);
        $this->assertDatabaseHas('bank_accounts', ['bank_name' => 'BCA', 'is_default' => true]);
        $this->assertDatabaseHas('service_advisors', ['code' => 'SA-100']);
    }

    public function test_workshop_settings_page_serves_logo_via_url_without_inline_base64(): void
    {
        $this->actingAs($this->admin);

        BankAccount::query()->create([
            'bank_name' => 'Bank Mandiri',
            'account_number' => '1220001022261',
            'account_holder' => 'CV. KURNIA MANDIRI SERVICE',
            'is_default' => true,
            'is_active' => true,
        ]);

        ServiceAdvisor::query()->create([
            'code' => 'SA-01',
            'name' => 'Jaya',
            'is_active' => true,
        ]);

        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('data:image/')
            ->assertSee('images/kms-logo.png');

        $logoResponse = $this->get(route('admin.settings.logo'))->assertOk();
        $this->assertStringStartsWith('image/', (string) $logoResponse->headers->get('Content-Type'));

        Livewire::test(WorkshopSettings::class)
            ->set('activeTab', 'banks')
            ->assertSee('Bank Mandiri')
            ->assertSee('1220001022261')
            ->set('activeTab', 'advisors')
            ->assertSee('SA-01')
            ->assertSee('Jaya');
    }
}
