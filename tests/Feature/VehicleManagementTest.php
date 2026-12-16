<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_crud_vehicle_categories_and_cannot_delete_used_category(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Mobil',
                'description' => 'Kendaraan roda empat',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = VehicleCategory::query()->where('name', 'Mobil')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Mobil Keluarga',
                'description' => 'MPV & SUV',
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('vehicle_categories', ['id' => $category->id, 'name' => 'Mobil Keluarga']);

        // Create a vehicle in this category -> deletion must be prevented
        Vehicle::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('vehicle_categories', ['id' => $category->id]);

        // Empty category can be deleted
        $emptyCategory = VehicleCategory::factory()->create(['name' => 'Sepeda Listrik']);
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $emptyCategory))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('vehicle_categories', ['id' => $emptyCategory->id]);
    }

    public function test_admin_can_create_vehicle_with_multiple_images_and_manage_gallery(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = VehicleCategory::factory()->create(['name' => 'Mobil']);

        $response = $this->actingAs($admin)->post(route('admin.vehicles.store'), [
            'category_id' => $category->id,
            'name' => 'Toyota Avanza G',
            'brand' => 'Toyota',
            'type' => 'MPV',
            'production_year' => 2024,
            'plate_number' => 'b 1234 rrd',
            'passenger_capacity' => 7,
            'transmission' => 'automatic',
            'fuel_type' => 'bensin',
            'price_per_day' => 400000,
            'description' => 'Kondisi sangat baik',
            'status' => VehicleStatus::Available->value,
            'images' => [
                UploadedFile::fake()->image('front.jpg', 800, 600),
                UploadedFile::fake()->image('side.jpg', 800, 600),
            ],
        ]);

        $vehicle = Vehicle::query()->where('plate_number', 'B 1234 RRD')->firstOrFail();
        $response->assertRedirect(route('admin.vehicles.edit', $vehicle));

        $images = $vehicle->images()->orderBy('id')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->image_path);
        Storage::disk('public')->assertExists($images[1]->image_path);

        // Switch primary image to the second image
        $this->actingAs($admin)
            ->patch(route('admin.vehicles.images.primary', [$vehicle, $images[1]]))
            ->assertRedirect(route('admin.vehicles.edit', $vehicle));

        $this->assertFalse($images[0]->fresh()->is_primary);
        $this->assertTrue($images[1]->fresh()->is_primary);

        // Delete primary image -> remaining image becomes primary
        $deletedPath = $images[1]->image_path;
        $this->actingAs($admin)
            ->delete(route('admin.vehicles.images.destroy', [$vehicle, $images[1]]))
            ->assertRedirect(route('admin.vehicles.edit', $vehicle));

        Storage::disk('public')->assertMissing($deletedPath);
        $this->assertDatabaseMissing('vehicle_images', ['id' => $images[1]->id]);
        $this->assertTrue($images[0]->fresh()->is_primary);

        // Soft delete vehicle
        $this->actingAs($admin)
            ->delete(route('admin.vehicles.destroy', $vehicle))
            ->assertRedirect(route('admin.vehicles.index'));

        $this->assertSoftDeleted('vehicles', ['id' => $vehicle->id]);
    }

    public function test_non_admin_cannot_access_admin_vehicle_or_category_routes(): void
    {
        $customer = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();

        foreach ([$customer, $staff] as $user) {
            $this->actingAs($user)->get(route('admin.vehicles.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
        }
    }

    public function test_public_catalog_filters_sorts_and_respects_date_availability(): void
    {
        $mobil = VehicleCategory::factory()->create(['name' => 'Mobil']);
        $motor = VehicleCategory::factory()->create(['name' => 'Motor']);

        $avanza = Vehicle::factory()->create([
            'category_id' => $mobil->id,
            'name' => 'Toyota Avanza',
            'brand' => 'Toyota',
            'price_per_day' => 400000,
            'status' => VehicleStatus::Available,
        ]);

        $vario = Vehicle::factory()->create([
            'category_id' => $motor->id,
            'name' => 'Honda Vario 160',
            'brand' => 'Honda',
            'price_per_day' => 110000,
            'status' => VehicleStatus::Available,
        ]);

        $inactive = Vehicle::factory()->inactive()->create([
            'category_id' => $mobil->id,
            'name' => 'Hidden Inactive Car',
        ]);

        $maintenance = Vehicle::factory()->maintenance()->create([
            'category_id' => $mobil->id,
            'name' => 'Broken Car',
        ]);

        // Catalog shows only available vehicles
        $this->get(route('vehicles.index'))
            ->assertOk()
            ->assertSee('Toyota Avanza')
            ->assertSee('Honda Vario 160')
            ->assertDontSee('Hidden Inactive Car')
            ->assertDontSee('Broken Car');

        // Filter by category
        $this->get(route('vehicles.index', ['category_id' => $motor->id]))
            ->assertOk()
            ->assertSee('Honda Vario 160')
            ->assertDontSee('Toyota Avanza');

        // Search by brand
        $this->get(route('vehicles.index', ['search' => 'Toyota']))
            ->assertOk()
            ->assertSee('Toyota Avanza')
            ->assertDontSee('Honda Vario 160');

        // Sort price ascending: Vario appears before Avanza
        $this->get(route('vehicles.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Honda Vario 160', 'Toyota Avanza']);

        // Book Avanza for overlapping future dates -> Avanza excluded when filtering those dates
        $customer = User::factory()->customer()->create();
        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(5)->toDateString();

        Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $avanza->id,
            'booking_code' => 'RR-TEST-0001',
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => 3,
            'price_per_day' => 400000,
            'total_price' => 1200000,
            'status' => BookingStatus::Confirmed,
        ]);

        $this->get(route('vehicles.index', [
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Honda Vario 160')
            ->assertDontSee('Toyota Avanza');

        // Detail page checks availability & hides inactive vehicles
        $this->get(route('vehicles.show', $inactive))->assertNotFound();

        $this->get(route('vehicles.show', [
            'vehicle' => $avanza,
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Tidak Tersedia pada Tanggal Ini');

        $this->get(route('vehicles.show', [
            'vehicle' => $vario,
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Kendaraan Tersedia!')
            ->assertSee('2 hari')
            ->assertSee('220.000');
    }

    public function test_catalog_validates_partial_dates_filters_by_capacity_and_shows_total_estimate(): void
    {
        $mobil = VehicleCategory::factory()->create(['name' => 'Mobil']);
        $motor = VehicleCategory::factory()->create(['name' => 'Motor']);

        Vehicle::factory()->create([
            'category_id' => $mobil->id,
            'name' => 'Toyota Innova Zenix',
            'passenger_capacity' => 7,
            'price_per_day' => 650000,
            'status' => VehicleStatus::Available,
        ]);

        Vehicle::factory()->create([
            'category_id' => $motor->id,
            'name' => 'Yamaha NMAX',
            'passenger_capacity' => 2,
            'price_per_day' => 125000,
            'status' => VehicleStatus::Available,
        ]);

        // Partial date (start_date without end_date) must fail validation
        $this->from(route('vehicles.index'))
            ->get(route('vehicles.index', [
                'start_date' => now()->addDay()->toDateString(),
            ]))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHasErrors('end_date');

        // Over 30 days duration must fail validation
        $this->from(route('vehicles.index'))
            ->get(route('vehicles.index', [
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDays(35)->toDateString(),
            ]))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHasErrors('end_date');

        // Filter by minimum passenger capacity
        $this->get(route('vehicles.index', ['min_passengers' => 5]))
            ->assertOk()
            ->assertSee('Toyota Innova Zenix')
            ->assertDontSee('Yamaha NMAX');

        // Valid date range renders multi-day total price preview on cards
        $this->get(route('vehicles.index', [
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Total 3 hari:')
            ->assertSee('1.950.000')
            ->assertSee('375.000');
    }

    public function test_catalog_excludes_vehicle_with_overdue_ongoing_rental_for_today(): void
    {
        $mobil = VehicleCategory::factory()->create(['name' => 'Mobil']);
        $customer = User::factory()->customer()->create();

        $overdueCar = Vehicle::factory()->create([
            'category_id' => $mobil->id,
            'name' => 'Honda Brio Overdue',
            'status' => VehicleStatus::Available,
        ]);

        $readyCar = Vehicle::factory()->create([
            'category_id' => $mobil->id,
            'name' => 'Daihatsu Terios Ready',
            'status' => VehicleStatus::Available,
        ]);

        $overdueBooking = Booking::query()->create([
            'user_id' => $customer->id,
            'vehicle_id' => $overdueCar->id,
            'booking_code' => 'RR-OVERDUE-001',
            'start_date' => now()->subDays(4)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'total_days' => 3,
            'price_per_day' => 300000,
            'total_price' => 900000,
            'status' => BookingStatus::Confirmed,
        ]);

        Rental::query()->create([
            'booking_id' => $overdueBooking->id,
            'pickup_at' => now()->subDays(4),
            'expected_return_at' => now()->subDay(),
            'status' => RentalStatus::Ongoing,
        ]);

        // Checking availability starting today must exclude the unreturned overdue vehicle
        $this->get(route('vehicles.index', [
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Daihatsu Terios Ready')
            ->assertDontSee('Honda Brio Overdue');
    }
}
