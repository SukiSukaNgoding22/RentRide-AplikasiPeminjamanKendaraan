<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EndToEndRentalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_complete_end_to_end_rental_lifecycle_across_all_roles(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        // 1. Admin creates category & vehicle with photo
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Mobil',
            'description' => 'Kendaraan roda empat',
        ])->assertRedirect(route('admin.categories.index'));

        $category = VehicleCategory::query()->where('name', 'Mobil')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.vehicles.store'), [
            'category_id' => $category->id,
            'name' => 'Toyota Innova Zenix',
            'brand' => 'Toyota',
            'type' => 'MPV',
            'production_year' => 2025,
            'plate_number' => 'B 9001 E2E',
            'passenger_capacity' => 7,
            'transmission' => 'automatic',
            'fuel_type' => 'hybrid',
            'price_per_day' => 600000,
            'description' => 'Unit keluarga premium',
            'status' => VehicleStatus::Available->value,
            'images' => [UploadedFile::fake()->image('innova.jpg', 800, 600)],
        ])->assertRedirect();

        $vehicle = Vehicle::query()->where('plate_number', 'B 9001 E2E')->firstOrFail();

        // 2. Customer registers, checks catalog, and creates a 2-day booking
        auth()->logout();
        $this->post(route('register.store'), [
            'name' => 'Rina Kusuma',
            'email' => 'rina@example.com',
            'phone' => '081234560001',
            'address' => 'Jl. Kebon Jeruk No. 12',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect(route('customer.dashboard'));

        $customer = User::query()->where('email', 'rina@example.com')->firstOrFail();

        $start = now()->addDays(1)->toDateString();
        $end = now()->addDays(3)->toDateString();

        $this->actingAs($customer)
            ->get(route('vehicles.show', ['vehicle' => $vehicle, 'start_date' => $start, 'end_date' => $end]))
            ->assertOk()
            ->assertSee('Kendaraan Tersedia!')
            ->assertSee('1.200.000');

        $this->actingAs($customer)
            ->post(route('customer.bookings.store', $vehicle), [
                'start_date' => $start,
                'end_date' => $end,
                'notes' => 'Ambil pagi pukul 08:00',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);
        $this->assertEquals(1200000.00, (float) $booking->total_price);

        // 3. Second customer cannot book overlapping dates
        $secondCustomer = User::factory()->customer()->create();
        $this->actingAs($secondCustomer)
            ->post(route('customer.bookings.store', $vehicle), [
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(4)->toDateString(),
            ])
            ->assertSessionHasErrors('start_date');

        // 4. First customer uploads transfer proof -> Admin verifies -> Rental scheduled
        $this->actingAs($customer)
            ->post(route('customer.bookings.payments.store', $booking), [
                'proof' => UploadedFile::fake()->image('bukti-transfer.jpg', 800, 600),
            ])
            ->assertRedirect(route('customer.bookings.show', $booking));

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment))
            ->assertRedirect(route('admin.payments.show', $payment));

        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);

        $rental = Rental::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(RentalStatus::Scheduled, $rental->status);

        // 5. Staff performs handover + pre-rental inspection
        $this->actingAs($staff)
            ->post(route('staff.rentals.handover', $rental), [
                'identity_verified' => '1',
                'id_card_number' => '3174099988776655',
                'physical_condition' => 'Unit baru dan mulus',
                'fuel_level' => 'Penuh (100%)',
                'accessories' => 'STNK, kunci, P3K lengkap',
                'images' => [UploadedFile::fake()->image('pre-check.jpg', 800, 600)],
            ])
            ->assertRedirect(route('staff.rentals.show', $rental));

        $this->assertSame(RentalStatus::Ongoing, $rental->fresh()->status);

        // 6. Staff completes return + post-rental inspection + paid late fee Rp 50.000
        $this->actingAs($staff)
            ->post(route('staff.rentals.return', $rental), [
                'physical_condition' => 'Utuh dan bersih',
                'fuel_level' => 'Penuh (100%)',
                'accessories' => 'Lengkap semua',
                'images' => [UploadedFile::fake()->image('post-check.jpg', 800, 600)],
                'charge_type' => 'late_fee',
                'charge_amount' => 50000,
                'charge_description' => 'Terlambat 2 jam',
                'charge_is_paid' => '1',
                'charge_payment_method' => 'cash',
            ])
            ->assertRedirect(route('staff.rentals.show', $rental));

        $this->assertSame(RentalStatus::Returned, $rental->fresh()->status);
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);

        // 7. Admin reports & dashboard accurately reflect Rp 1.250.000 total revenue
        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('1.250.000')
            ->assertSee('Toyota Innova Zenix');
    }

    public function test_bookings_expire_artisan_command_cancels_overdue_bookings(): void
    {
        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create();

        $overdue = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-CMD-EXP01',
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'total_days' => 1,
            'price_per_day' => 200000,
            'total_price' => 200000,
            'status' => BookingStatus::AwaitingPayment,
            'expires_at' => now()->subMinutes(10),
        ]);

        $this->artisan('bookings:expire')
            ->expectsOutputToContain('Total booking kedaluwarsa yang dibatalkan: 1')
            ->assertSuccessful();

        $this->assertSame(BookingStatus::Cancelled, $overdue->fresh()->status);
    }
}
