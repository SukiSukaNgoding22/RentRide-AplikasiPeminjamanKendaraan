<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\UserRole;
use App\Models\AdditionalCharge;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportsAndAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_reports_show_period_revenue_and_most_rented_vehicles(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        $popularVehicle = Vehicle::factory()->create(['name' => 'Toyota Avanza Populer', 'price_per_day' => 400000]);
        $otherVehicle = Vehicle::factory()->create(['name' => 'Honda Beat Harian', 'price_per_day' => 85000]);

        // 2 bookings for popular vehicle, 1 for other vehicle
        $b1 = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $popularVehicle->id,
            'booking_code' => 'RR-RPT-0001',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 400000,
            'total_price' => 800000,
            'status' => BookingStatus::Completed,
        ]);

        Payment::query()->create([
            'booking_id' => $b1->id,
            'amount' => 800000,
            'payment_method' => 'bank_transfer',
            'paid_at' => now(),
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'status' => PaymentStatus::Verified,
        ]);

        $rental = Rental::query()->create([
            'booking_id' => $b1->id,
            'pickup_staff_id' => $staff->id,
            'return_staff_id' => $staff->id,
            'identity_verified' => true,
            'status' => RentalStatus::Returned,
        ]);

        AdditionalCharge::query()->create([
            'rental_id' => $rental->id,
            'staff_id' => $staff->id,
            'charge_type' => 'late_fee',
            'description' => 'Terlambat 2 jam',
            'amount' => 50000,
            'is_paid' => true,
            'payment_method' => 'cash',
            'paid_at' => now(),
        ]);

        Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $popularVehicle->id,
            'booking_code' => 'RR-RPT-0002',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'total_days' => 1,
            'price_per_day' => 400000,
            'total_price' => 400000,
            'status' => BookingStatus::Confirmed,
        ]);

        Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $otherVehicle->id,
            'booking_code' => 'RR-RPT-0003',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'total_days' => 1,
            'price_per_day' => 85000,
            'total_price' => 85000,
            'status' => BookingStatus::Confirmed,
        ]);

        // Report shows combined revenue (800.000 + 50.000 = 850.000) & popular vehicle ranked first
        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('850.000')
            ->assertSeeInOrder(['Toyota Avanza Populer', 'Honda Beat Harian'])
            ->assertSee('RR-RPT-0001');

        // Admin dashboard also shows total revenue 850.000 and top vehicles
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('850.000')
            ->assertSee('Toyota Avanza Populer');
    }

    public function test_admin_can_manage_staff_and_customer_accounts_and_toggle_status(): void
    {
        $admin = User::factory()->admin()->create();

        // Create staff account
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Petugas Baru',
                'email' => 'petugas.baru@rentride.local',
                'role' => UserRole::Staff->value,
                'phone' => '081299998888',
                'is_active' => '1',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $staff = User::query()->where('email', 'petugas.baru@rentride.local')->firstOrFail();
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->is_active);

        // Update staff account
        $this->actingAs($admin)
            ->put(route('admin.users.update', $staff), [
                'name' => 'Petugas Senior',
                'email' => 'petugas.baru@rentride.local',
                'role' => UserRole::Staff->value,
                'phone' => '081277776666',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Petugas Senior', $staff->fresh()->name);

        // Toggle status to inactive
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-status', $staff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertFalse($staff->fresh()->is_active);

        // Admin cannot edit another admin via this module
        $otherAdmin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.users.edit', $otherAdmin))->assertForbidden();
    }

    public function test_admin_can_update_application_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'company_name' => 'RentRide Nusantara',
                'company_phone' => '081122334455',
                'company_address' => 'Jl. Gatot Subroto No. 99',
                'bank_name' => 'Mandiri',
                'bank_account_number' => '9876543210',
                'bank_account_holder' => 'PT RentRide Nusantara',
                'booking_payment_expiry_minutes' => 180,
                'late_return_grace_minutes' => 45,
                'late_fee_per_hour' => 35000,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertSame('RentRide Nusantara', Setting::getValue('company_name'));
        $this->assertSame('Mandiri', Setting::getValue('bank_name'));
        $this->assertSame('180', Setting::getValue('booking_payment_expiry_minutes'));
        $this->assertSame('35000', Setting::getValue('late_fee_per_hour'));
    }

    public function test_customer_can_update_profile_photo_and_password(): void
    {
        Storage::fake('public');

        $customer = User::factory()->customer()->create([
            'password' => 'OldPassword123!',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.profile.edit'))
            ->assertOk()
            ->assertSee($customer->name);

        $this->actingAs($customer)
            ->put(route('customer.profile.update'), [
                'name' => 'Budi Diperbarui',
                'email' => $customer->email,
                'phone' => '081234567899',
                'address' => 'Jl. Diponegoro No. 5',
                'id_card_number' => '3174010101990002',
                'profile_photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('Budi Diperbarui', $customer->name);
        $this->assertSame('3174010101990002', $customer->id_card_number);
        $this->assertNotNull($customer->profile_photo);
        Storage::disk('public')->assertExists($customer->profile_photo);

        // Wrong current password rejected
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'WrongPass!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');

        // Correct current password updates password
        $this->actingAs($customer)
            ->put(route('customer.profile.password'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword123!', $customer->fresh()->password));
    }

    public function test_rbac_protects_reports_users_settings_and_customer_profile(): void
    {
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$customer, $staff] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.reports.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.settings.edit'))->assertForbidden();
        }

        foreach ([$admin, $staff] as $nonCustomer) {
            $this->actingAs($nonCustomer)->get(route('customer.profile.edit'))->assertForbidden();
        }
    }
}
