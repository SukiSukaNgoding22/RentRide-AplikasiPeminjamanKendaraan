<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function createBookingFor(User $customer, array $overrides = []): Booking
    {
        $vehicle = Vehicle::factory()->create(['price_per_day' => 250000]);

        return Booking::query()->create(array_merge([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-PAY-'.strtoupper(bin2hex(random_bytes(3))),
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 250000,
            'total_price' => 500000,
            'status' => BookingStatus::AwaitingPayment,
            'expires_at' => now()->addHours(2),
        ], $overrides));
    }

    public function test_customer_can_upload_proof_to_private_storage_and_access_is_restricted(): void
    {
        Storage::fake('local');

        $owner = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $booking = $this->createBookingFor($owner);

        // Another customer cannot upload proof to owner's booking
        $this->actingAs($otherCustomer)
            ->post(route('customer.bookings.payments.store', $booking), [
                'proof' => UploadedFile::fake()->image('hack.jpg', 600, 600),
            ])
            ->assertForbidden();

        // Owner uploads valid bank transfer proof
        $this->actingAs($owner)
            ->post(route('customer.bookings.payments.store', $booking), [
                'proof' => UploadedFile::fake()->image('transfer.jpg', 800, 600),
            ])
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHas('success');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
        $this->assertEquals(500000.00, (float) $payment->amount);
        Storage::disk('local')->assertExists($payment->proof_path);

        // Private proof route access control
        auth()->logout();
        $this->get(route('payments.proof', $payment))->assertRedirect(route('login'));
        $this->actingAs($otherCustomer)->get(route('payments.proof', $payment))->assertForbidden();
        $this->actingAs($staff)->get(route('payments.proof', $payment))->assertForbidden();
        $this->actingAs($owner)->get(route('payments.proof', $payment))->assertOk();
        $this->actingAs($admin)->get(route('payments.proof', $payment))->assertOk();
    }

    public function test_upload_proof_is_blocked_when_booking_is_expired(): void
    {
        Storage::fake('local');

        $customer = User::factory()->customer()->create();
        $booking = $this->createBookingFor($customer, [
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.bookings.payments.store', $booking), [
                'proof' => UploadedFile::fake()->image('late.jpg', 600, 600),
            ])
            ->assertSessionHasErrors('proof');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_can_reject_payment_with_reason_and_customer_can_reupload(): void
    {
        Storage::fake('local');

        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $booking = $this->createBookingFor($customer);

        $this->actingAs($customer)->post(route('customer.bookings.payments.store', $booking), [
            'proof' => UploadedFile::fake()->image('blurry.jpg', 600, 600),
        ])->assertRedirect();

        $firstPayment = Payment::query()->firstOrFail();

        // Reject requires reason
        $this->actingAs($admin)
            ->patch(route('admin.payments.reject', $firstPayment), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // Reject with valid reason -> booking returns to awaiting_payment
        $this->actingAs($admin)
            ->patch(route('admin.payments.reject', $firstPayment), [
                'rejection_reason' => 'Foto bukti transfer buram dan nominal tidak terlihat.',
            ])
            ->assertRedirect(route('admin.payments.show', $firstPayment))
            ->assertSessionHas('success');

        $firstPayment->refresh();
        $this->assertSame(PaymentStatus::Rejected, $firstPayment->status);
        $this->assertSame($admin->id, $firstPayment->verified_by);
        $this->assertNotNull($firstPayment->verified_at);
        $this->assertSame('Foto bukti transfer buram dan nominal tidak terlihat.', $firstPayment->rejection_reason);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->fresh()->status);

        // Customer uploads a new clear proof
        $this->actingAs($customer)
            ->post(route('customer.bookings.payments.store', $booking), [
                'proof' => UploadedFile::fake()->image('clear.png', 800, 600),
            ])
            ->assertRedirect(route('customer.bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('payments', 2);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
    }

    public function test_admin_can_verify_payment_which_confirms_booking_and_creates_scheduled_rental(): void
    {
        Storage::fake('local');

        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $booking = $this->createBookingFor($customer);

        $this->actingAs($customer)->post(route('customer.bookings.payments.store', $booking), [
            'proof' => UploadedFile::fake()->image('valid.jpg', 800, 600),
        ])->assertRedirect();

        $payment = Payment::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.payments.index', ['status' => PaymentStatus::Pending->value]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->actingAs($admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->actingAs($admin)
            ->patch(route('admin.payments.verify', $payment))
            ->assertRedirect(route('admin.payments.show', $payment))
            ->assertSessionHas('success');

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(PaymentStatus::Verified, $payment->status);
        $this->assertSame($admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);

        $rental = Rental::query()->where('booking_id', $booking->id)->first();
        $this->assertNotNull($rental);
        $this->assertSame(RentalStatus::Scheduled, $rental->status);
        $this->assertFalse($rental->identity_verified);
    }

    public function test_non_admin_cannot_access_admin_payment_verification_routes(): void
    {
        Storage::fake('local');

        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $booking = $this->createBookingFor($customer);

        $this->actingAs($customer)->post(route('customer.bookings.payments.store', $booking), [
            'proof' => UploadedFile::fake()->image('proof.jpg', 600, 600),
        ]);

        $payment = Payment::query()->firstOrFail();

        foreach ([$customer, $staff] as $user) {
            $this->actingAs($user)->get(route('admin.payments.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.payments.show', $payment))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.payments.verify', $payment))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.payments.reject', $payment), [
                'rejection_reason' => 'Ditolak oleh non admin',
            ])->assertForbidden();
        }
    }
}
