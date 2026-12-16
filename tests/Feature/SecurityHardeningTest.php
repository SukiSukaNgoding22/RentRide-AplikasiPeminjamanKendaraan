<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_endpoint_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'brute@example.com',
            'password' => 'CorrectPass123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt within 1 minute must return 429 Too Many Requests
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'WrongPassword!',
        ])->assertTooManyRequests();
    }

    public function test_customer_cannot_exceed_max_unpaid_bookings_or_duration_and_horizon_limits(): void
    {
        $customer = User::factory()->customer()->create();
        $v1 = Vehicle::factory()->create();
        $v2 = Vehicle::factory()->create();
        $v3 = Vehicle::factory()->create();

        // Exceeds max 30 days duration -> rejected
        $this->actingAs($customer)->post(route('customer.bookings.store', $v1), [
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(35)->toDateString(),
        ])->assertSessionHasErrors('end_date');

        // Exceeds max 90 days advance horizon -> rejected
        $this->actingAs($customer)->post(route('customer.bookings.store', $v1), [
            'start_date' => now()->addDays(95)->toDateString(),
            'end_date' => now()->addDays(97)->toDateString(),
        ])->assertSessionHasErrors('start_date');

        // Create 2 valid unpaid bookings (within limit)
        $this->actingAs($customer)->post(route('customer.bookings.store', $v1), [
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($customer)->post(route('customer.bookings.store', $v2), [
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        // 3rd unpaid booking must be blocked
        $this->actingAs($customer)->post(route('customer.bookings.store', $v3), [
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ])->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_deactivated_user_is_blocked_on_all_auth_routes_including_payment_proof(): void
    {
        Storage::fake('local');

        $customer = User::factory()->customer()->inactive()->create();
        $vehicle = Vehicle::factory()->create();

        $booking = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-SEC-0001',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'total_days' => 1,
            'price_per_day' => 200000,
            'total_price' => 200000,
            'status' => BookingStatus::Pending,
        ]);

        Storage::disk('local')->put('payment-proofs/test/proof.jpg', 'fake-image-content');

        $payment = Payment::query()->create([
            'booking_id' => $booking->id,
            'amount' => 200000,
            'payment_method' => 'bank_transfer',
            'proof_path' => 'payment-proofs/test/proof.jpg',
            'paid_at' => now(),
            'status' => PaymentStatus::Pending,
        ]);

        // Even with an existing authenticated session, inactive user is logged out & redirected
        $this->actingAs($customer)
            ->get(route('payments.proof', $payment))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_payment_proof_response_enforces_security_headers_and_attachment_for_pdf(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create();

        $booking = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-PDF-0001',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'total_days' => 1,
            'price_per_day' => 200000,
            'total_price' => 200000,
            'status' => BookingStatus::Pending,
        ]);

        Storage::disk('local')->put('payment-proofs/pdf/receipt.pdf', '%PDF-1.4 fake pdf');

        $pdfPayment = Payment::query()->create([
            'booking_id' => $booking->id,
            'amount' => 200000,
            'payment_method' => 'bank_transfer',
            'proof_path' => 'payment-proofs/pdf/receipt.pdf',
            'paid_at' => now(),
            'status' => PaymentStatus::Pending,
        ]);

        $response = $this->actingAs($admin)->get(route('payments.proof', $pdfPayment));

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_application_timezone_defaults_to_asia_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
