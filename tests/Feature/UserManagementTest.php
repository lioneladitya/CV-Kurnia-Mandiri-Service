<?php

namespace Tests\Feature;

use App\Enums\SalesOrderStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Users\UserIndex;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkshopSetting;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->create([
            'name' => 'Administrator Utama',
            'email' => 'admin@kms.test',
            'password' => Hash::make('password123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        WorkshopSetting::query()->create([
            'name' => 'CV. KURNIA MANDIRI SERVICE',
            'address' => 'Rajabasa, Bandar Lampung',
            'default_terms' => '1/30 n/30',
        ]);
    }

    public function test_only_administrator_can_access_user_management(): void
    {
        $advisor = User::query()->create([
            'name' => 'Service Advisor',
            'email' => 'sa@kms.test',
            'password' => Hash::make('secret123'),
            'role' => UserRole::ServiceAdvisor,
            'is_active' => true,
        ]);

        $this->actingAs($advisor)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($advisor)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Manajemen User');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manajemen User')
            ->assertSee($this->admin->email);
    }

    public function test_admin_can_create_login_edit_toggle_and_delete_user_safely(): void
    {
        $this->actingAs($this->admin);

        // 1. Admin creates a new Service Advisor account
        Livewire::test(UserIndex::class)
            ->call('openCreate')
            ->set('name', 'Rizky Pratama')
            ->set('email', 'rizky@kms.test')
            ->set('phone', '081234567890')
            ->set('role', UserRole::ServiceAdvisor->value)
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false)
            ->assertSet('feedbackError', null);

        $created = User::query()->where('email', 'rizky@kms.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $created->password));
        $this->assertSame(UserRole::ServiceAdvisor, $created->role);
        $this->assertTrue($created->is_active);

        // 2. Newly created user can log in via /login
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'rizky@kms.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($created);

        // 3. Re-authenticate as admin, edit user, and deactivate via toggleActive
        $this->actingAs($this->admin);

        Livewire::test(UserIndex::class)
            ->call('openEdit', $created->id)
            ->set('name', 'Rizky Pratama Putra')
            ->set('role', UserRole::Admin->value)
            ->set('password', '')
            ->set('password_confirmation', '')
            ->call('save')
            ->assertHasNoErrors();

        $created->refresh();
        $this->assertSame('Rizky Pratama Putra', $created->name);
        $this->assertSame(UserRole::Admin, $created->role);

        Livewire::test(UserIndex::class)
            ->call('toggleActive', $created->id)
            ->assertSet('feedbackError', null);

        $this->assertFalse($created->fresh()->is_active);

        // Deactivated user cannot log in anymore
        $this->post('/logout');
        $this->from('/login')
            ->post('/login', [
                'email' => 'rizky@kms.test',
                'password' => 'rahasia123',
            ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 4. Create a SalesOrder authored by $created, then delete $created; document must remain with created_by = null
        $customer = Customer::query()->create([
            'code' => 'CUST-USR-01',
            'name' => 'PT. Uji Coba',
            'customer_type' => 'company',
            'default_terms' => '1/30 n/30',
        ]);

        $vehicle = Vehicle::query()->create([
            'customer_id' => $customer->id,
            'plate_number' => 'BE 1010 USR',
            'brand' => 'Hino',
            'model' => 'Dutro',
            'last_odometer' => 50000,
        ]);

        $so = app(DocumentWorkflowService::class)->saveSalesOrder([
            'so_date' => '2026-12-15',
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'odometer' => 50100,
            'status' => SalesOrderStatus::Draft->value,
        ], [
            [
                'item_code' => 'SRV-01',
                'item_description' => 'Pengecekan Rutin',
                'qty' => 1,
                'unit' => 'JASA',
                'unit_price' => 300000,
                'discount_type' => 'nominal',
                'discount_value' => 0,
                'tax_percent' => 0,
            ],
        ], null, $created);

        $this->actingAs($this->admin);

        Livewire::test(UserIndex::class)
            ->call('delete', $created->id)
            ->assertSet('feedbackError', null);

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
        $this->assertDatabaseHas('sales_orders', [
            'id' => $so->id,
            'created_by' => null,
        ]);
    }

    public function test_admin_cannot_delete_or_lock_out_own_or_last_active_admin_account(): void
    {
        $this->actingAs($this->admin);

        // Cannot delete currently logged-in account
        Livewire::test(UserIndex::class)
            ->call('delete', $this->admin->id)
            ->assertSet('feedbackError', 'Akun yang sedang digunakan untuk login tidak dapat dihapus.');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

        // Cannot deactivate own account
        Livewire::test(UserIndex::class)
            ->call('toggleActive', $this->admin->id)
            ->assertSet('feedbackError', 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.');

        // Cannot demote own role via modal edit
        Livewire::test(UserIndex::class)
            ->call('openEdit', $this->admin->id)
            ->set('role', UserRole::ServiceAdvisor->value)
            ->call('save')
            ->assertSet('feedbackError', 'Anda tidak dapat menurunkan role akun yang sedang digunakan.');

        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
        $this->assertTrue($this->admin->fresh()->is_active);
    }
}
