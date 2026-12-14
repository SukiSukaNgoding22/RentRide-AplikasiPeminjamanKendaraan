<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InspectionType;
use App\Enums\RentalStatus;
use App\Models\AdditionalCharge;
use App\Models\Booking;
use App\Models\Inspection;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RentalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentalOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function createScheduledRental(): Rental
    {
        $customer = User::factory()->customer()->create();
        $vehicle = Vehicle::factory()->create(['price_per_day' => 300000]);

        $booking = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'booking_code' => 'RR-RNT-'.strtoupper(bin2hex(random_bytes(3))),
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'total_days' => 2,
            'price_per_day' => 300000,
            'total_price' => 600000,
            'status' => BookingStatus::Confirmed,
        ]);

        return Rental::query()->create([
            'booking_id' => $booking->id,
            'identity_verified' => false,
            'expected_return_at' => now()->addDays(2)->endOfDay(),
            'status' => RentalStatus::Scheduled,
        ]);
    }

    public function test_staff_handover_requires_identity_verification_and_records_pre_rental_inspection(): void
    {
        Storage::fake('public');

        $staff = User::factory()->staff()->create();
        $rental = $this->createScheduledRental();

        // Missing identity_verified must fail
        $this->actingAs($staff)
            ->post(route('staff.rentals.handover', $rental), [
                'physical_condition' => 'Bodi mulus',
                'fuel_level' => 'Penuh (100%)',
            ])
            ->assertSessionHasErrors('identity_verified');

        // Valid handover with inspection images
        $this->actingAs($staff)
            ->post(route('staff.rentals.handover', $rental), [
                'identity_verified' => '1',
                'id_card_number' => '3174010101900001',
                'physical_condition' => 'Bodi mulus, lampu dan rem normal',
                'fuel_level' => 'Penuh (100%)',
                'accessories' => 'STNK asli, 2 helm SNI',
                'damage_notes' => 'Goresan halus di spion kiri',
                'notes' => 'Diserahkan tepat waktu',
                'images' => [
                    UploadedFile::fake()->image('pre1.jpg', 800, 600),
                    UploadedFile::fake()->image('pre2.png', 800, 600),
                ],
            ])
            ->assertRedirect(route('staff.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();

        $this->assertSame(RentalStatus::Ongoing, $rental->status);
        $this->assertTrue($rental->identity_verified);
        $this->assertSame($staff->id, $rental->pickup_staff_id);
        $this->assertNotNull($rental->pickup_at);
        $this->assertNotNull($rental->expected_return_at);
        $this->assertSame('3174010101900001', $rental->booking->user->fresh()->id_card_number);

        $inspection = Inspection::query()
            ->where('rental_id', $rental->id)
            ->where('inspection_type', InspectionType::PreRental->value)
            ->firstOrFail();

        $this->assertCount(2, $inspection->images);
        foreach ($inspection->images as $img) {
            Storage::disk('public')->assertExists($img->image_path);
        }
    }

    public function test_staff_can_complete_return_with_post_inspection_and_additional_charges(): void
    {
        Storage::fake('public');

        $pickupStaff = User::factory()->staff()->create();
        $returnStaff = User::factory()->staff()->create();
        $rental = $this->createScheduledRental();

        // First perform handover
        $this->actingAs($pickupStaff)->post(route('staff.rentals.handover', $rental), [
            'identity_verified' => '1',
            'physical_condition' => 'Mulus',
            'fuel_level' => 'Penuh (100%)',
        ])->assertRedirect();

        // Now another staff processes return + post-rental inspection + unpaid late fee
        $this->actingAs($returnStaff)->post(route('staff.rentals.return', $rental), [
            'physical_condition' => 'Baik, tidak ada penyok',
            'fuel_level' => 'Penuh (100%)',
            'accessories' => 'Lengkap semua',
            'images' => [
                UploadedFile::fake()->image('post1.jpg', 800, 600),
            ],
            'charge_type' => 'late_fee',
            'charge_amount' => 50000,
            'charge_description' => 'Terlambat 2 jam',
            'charge_is_paid' => false,
        ])->assertRedirect(route('staff.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();

        $this->assertSame(RentalStatus::Returned, $rental->status);
        $this->assertSame($pickupStaff->id, $rental->pickup_staff_id);
        $this->assertSame($returnStaff->id, $rental->return_staff_id);
        $this->assertNotNull($rental->actual_return_at);
        $this->assertSame(BookingStatus::Completed, $rental->booking->fresh()->status);

        $postInspection = Inspection::query()
            ->where('rental_id', $rental->id)
            ->where('inspection_type', InspectionType::PostRental->value)
            ->firstOrFail();
        $this->assertCount(1, $postInspection->images);

        $charge = AdditionalCharge::query()->where('rental_id', $rental->id)->firstOrFail();
        $this->assertFalse($charge->is_paid);
        $this->assertEquals(50000.00, (float) $charge->amount);

        // Staff marks charge as paid
        $this->actingAs($returnStaff)
            ->patch(route('staff.rentals.charges.paid', [$rental, $charge]), [
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('staff.rentals.show', $rental))
            ->assertSessionHas('success');

        $charge->refresh();
        $this->assertTrue($charge->is_paid);
        $this->assertSame('cash', $charge->payment_method);
        $this->assertNotNull($charge->paid_at);

        // Staff can also add another charge afterwards
        $this->actingAs($returnStaff)
            ->post(route('staff.rentals.charges.store', $rental), [
                'charge_type' => 'fuel_fee',
                'description' => 'Kekurangan bensin 2 liter',
                'amount' => 25000,
                'is_paid' => true,
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('staff.rentals.show', $rental))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('additional_charges', 2);
    }

    public function test_late_fee_estimate_respects_grace_period_and_hourly_rate_settings(): void
    {
        Setting::setValue('late_return_grace_minutes', '60');
        Setting::setValue('late_fee_per_hour', '30000');

        $rental = $this->createScheduledRental();
        $expected = now()->subMinutes(50);
        $rental->update(['expected_return_at' => $expected, 'status' => RentalStatus::Ongoing]);

        /** @var RentalService $service */
        $service = app(RentalService::class);

        // 50 minutes late <= 60 minutes grace -> no fee
        $withinGrace = $service->calculateLateFeeEstimate($rental, $expected->copy()->addMinutes(50));
        $this->assertFalse($withinGrace['is_late']);
        $this->assertSame(0, $withinGrace['billable_hours']);
        $this->assertEquals(0.0, $withinGrace['suggested_fee']);

        // 130 minutes late -> 70 minutes over grace -> ceil(70/60) = 2 billable hours * 30000 = 60000
        $overGrace = $service->calculateLateFeeEstimate($rental, $expected->copy()->addMinutes(130));
        $this->assertTrue($overGrace['is_late']);
        $this->assertSame(2, $overGrace['billable_hours']);
        $this->assertEquals(60000.0, $overGrace['suggested_fee']);
    }

    public function test_rbac_protects_staff_and_admin_rental_routes(): void
    {
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $rental = $this->createScheduledRental();

        // Only staff can access /staff/rentals
        $this->actingAs($staff)->get(route('staff.rentals.index'))->assertOk();
        $this->actingAs($staff)->get(route('staff.rentals.show', $rental))->assertOk();
        $this->actingAs($customer)->get(route('staff.rentals.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('staff.rentals.index'))->assertForbidden();

        // Only admin can access /admin/rentals
        $this->actingAs($admin)->get(route('admin.rentals.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.rentals.show', $rental))->assertOk();
        $this->actingAs($customer)->get(route('admin.rentals.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.rentals.index'))->assertForbidden();
    }
}
