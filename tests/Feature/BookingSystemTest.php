<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_and_non_customer_cannot_create_booking(): void
    {
        $vehicle = Vehicle::factory()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->get(route('customer.bookings.create', $vehicle))->assertRedirect(route('login'));
        $this->post(route('customer.bookings.store', $vehicle), [
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ])->assertRedirect(route('login'));

        $this->actingAs($admin)->get(route('customer.bookings.create', $vehicle))->assertForbidden();
        $this->actingAs($staff)->get(route('customer.bookings.create', $vehicle))->assertForbidden();
    }

    public function test_customer_can_create_booking_with_snapshot_price_and_expiry(): void
    {
        Setting::setValue('booking_payment_expiry_minutes', '90');

        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['price_per_day' => 350000]);

        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(5)->toDateString();

        $response = $this->actingAs($customer)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => $start,
            'end_date' => $end,
            'notes' => 'Ambil jam 09:00',
        ]);

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('customer.bookings.show', $booking));

        $this->assertSame($customer->id, $booking->user_id);
        $this->assertSame($vehicle->id, $booking->vehicle_id);
        $this->assertSame(3, $booking->total_days);
        $this->assertEquals(350000.00, (float) $booking->price_per_day);
        $this->assertEquals(1050000.00, (float) $booking->total_price);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);
        $this->assertNotNull($booking->expires_at);
        $this->assertStringStartsWith('RR-', $booking->booking_code);

        // Changing vehicle price later must not alter booking snapshot
        $vehicle->update(['price_per_day' => 500000]);
        $this->assertEquals(350000.00, (float) $booking->fresh()->price_per_day);
        $this->assertEquals(1050000.00, (float) $booking->fresh()->total_price);
    }

    public function test_booking_rejects_invalid_dates_and_unavailable_vehicles(): void
    {
        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create();
        $maintenance = Vehicle::factory()->maintenance()->create();

        // end_date equal to start_date must fail
        $sameDay = now()->addDay()->toDateString();
        $this->actingAs($customer)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => $sameDay,
            'end_date' => $sameDay,
        ])->assertSessionHasErrors('end_date');

        // start_date in the past must fail
        $this->actingAs($customer)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('start_date');

        // maintenance vehicle cannot be booked
        $this->actingAs($customer)->post(route('customer.bookings.store', $maintenance), [
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ])->assertSessionHasErrors('vehicle');
    }

    public function test_booking_prevents_overlapping_dates_but_allows_adjacent_dates(): void
    {
        $customer1 = User::factory()->customer()->create();
        $customer2 = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create();

        // Customer 1 books Day +2 to Day +5
        $this->actingAs($customer1)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ])->assertRedirect();

        // Customer 2 tries overlapping Day +4 to Day +6 -> rejected
        $this->actingAs($customer2)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => now()->addDays(4)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
        ])->assertSessionHasErrors('start_date');

        // Customer 2 books adjacent Day +5 to Day +7 -> allowed
        $this->actingAs($customer2)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_overdue_awaiting_payment_booking_auto_expires_and_releases_schedule(): void
    {
        $customer1 = User::factory()->customer()->create();
        $customer2 = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['price_per_day' => 200000]);

        $start = now()->addDays(3)->toDateString();
        $end = now()->addDays(5)->toDateString();

        $expiredBooking = Booking::query()->create([
            'user_id' => $customer1->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-EXPIRED-01',
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => 2,
            'price_per_day' => 200000,
            'total_price' => 400000,
            'status' => BookingStatus::AwaitingPayment,
            'expires_at' => now()->subMinute(),
        ]);

        // Customer 2 books the same dates -> old booking expires & new booking succeeds
        $this->actingAs($customer2)->post(route('customer.bookings.store', $vehicle), [
            'start_date' => $start,
            'end_date' => $end,
        ])->assertRedirect();

        $this->assertSame(BookingStatus::Cancelled, $expiredBooking->fresh()->status);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_customer_can_cancel_own_unconfirmed_booking_and_cannot_access_others(): void
    {
        $owner = User::factory()->customer()->create();
        $other = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['price_per_day' => 150000]);

        $booking = Booking::query()->create([
            'user_id' => $owner->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-OWN-0001',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 150000,
            'total_price' => 300000,
            'status' => BookingStatus::AwaitingPayment,
            'expires_at' => now()->addHours(2),
        ]);

        // Other customer gets 403
        $this->actingAs($other)->get(route('customer.bookings.show', $booking))->assertForbidden();
        $this->actingAs($other)->patch(route('customer.bookings.cancel', $booking))->assertForbidden();

        // Owner can view and cancel
        $this->actingAs($owner)->get(route('customer.bookings.show', $booking))->assertOk();
        $this->actingAs($owner)->patch(route('customer.bookings.cancel', $booking))
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);

        // Confirmed booking cannot be cancelled by customer
        $confirmed = Booking::query()->create([
            'user_id' => $owner->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-CONF-0001',
            'start_date' => now()->addDays(6)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 150000,
            'total_price' => 300000,
            'status' => BookingStatus::Confirmed,
        ]);

        $this->actingAs($owner)->patch(route('customer.bookings.cancel', $confirmed))
            ->assertRedirect(route('customer.bookings.show', $confirmed))
            ->assertSessionHas('error');

        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_admin_can_list_view_and_cancel_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['price_per_day' => 250000]);

        $booking = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-ADM-0001',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 250000,
            'total_price' => 500000,
            'status' => BookingStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['search' => 'RR-ADM-0001']))
            ->assertOk()
            ->assertSee('RR-ADM-0001');

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($customer->name);

        $this->actingAs($admin)
            ->patch(route('admin.bookings.cancel', $booking))
            ->assertRedirect(route('admin.bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }
}
