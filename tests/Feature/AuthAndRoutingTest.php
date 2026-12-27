<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guest_to_login_by_default_and_supports_landing_mode(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        config()->set('workshop.redirect_home_to_login', false);
        $this->get('/')->assertOk()->assertSee('CV. KURNIA MANDIRI SERVICE');
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/sales-orders')->assertRedirect(route('login'));
        $this->get('/admin/work-orders')->assertRedirect(route('login'));
        $this->get('/admin/invoices')->assertRedirect(route('login'));
        $this->get('/admin/receipts')->assertRedirect(route('login'));
    }

    public function test_active_user_can_login_and_logout_while_inactive_user_is_rejected(): void
    {
        $activeUser = User::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.co.id',
            'password' => Hash::make('secret123'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $inactiveUser = User::query()->create([
            'name' => 'Nonaktif',
            'email' => 'off@test.co.id',
            'password' => Hash::make('secret123'),
            'role' => UserRole::ServiceAdvisor,
            'is_active' => false,
        ]);

        // Wrong password
        $this->post('/login', [
            'email' => $activeUser->email,
            'password' => 'wrong',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Inactive user
        $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Active user login
        $this->post('/login', [
            'email' => $activeUser->email,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($activeUser);

        $this->get('/admin')->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/wo')->assertNotFound();

        // Logout
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_page_uses_generic_email_placeholder(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('admin@kurniamandiri.co.id')
            ->assertSee('Masukkan alamat email');
    }
}
