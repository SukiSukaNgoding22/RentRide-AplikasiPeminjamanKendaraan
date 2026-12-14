<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_can_view_login_and_register_pages(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_customer_can_register_and_always_gets_customer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Andi Pratama',
            'email' => 'andi@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 1',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'role' => UserRole::Admin->value, // Attempted role escalation must be ignored
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'andi@example.com',
            'role' => UserRole::Customer->value,
            'is_active' => true,
        ]);
    }

    public function test_users_are_redirected_to_their_role_dashboard_after_login(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'SecretPass123!']);
        $staff = User::factory()->staff()->create(['password' => 'SecretPass123!']);
        $customer = User::factory()->customer()->create(['password' => 'SecretPass123!']);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.store'), [
            'email' => $staff->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('staff.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('customer.dashboard'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->customer()->inactive()->create([
            'password' => 'SecretPass123!',
        ]);

        $this->post(route('login.store'), [
            'email' => $inactive->email,
            'password' => 'SecretPass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_guests_cannot_access_role_dashboards(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('customer.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('staff.dashboard'))->assertRedirect(route('login'));
    }

    public function test_role_middleware_enforces_strict_access_control(): void
    {
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($customer)->get(route('customer.dashboard'))->assertOk();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('staff.dashboard'))->assertForbidden();

        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('customer.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
