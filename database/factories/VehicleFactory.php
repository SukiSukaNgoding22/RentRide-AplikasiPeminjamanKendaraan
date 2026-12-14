<?php

namespace Database\Factories;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $brand = fake()->randomElement(['Toyota', 'Honda', 'Yamaha', 'Suzuki', 'Mitsubishi', 'Daihatsu']);

        return [
            'category_id' => VehicleCategory::factory(),
            'name' => $brand.' '.fake()->words(2, true),
            'brand' => $brand,
            'type' => fake()->randomElement(['MPV', 'SUV', 'City Car', 'Skutik', 'Sport']),
            'production_year' => fake()->numberBetween(2019, 2026),
            'plate_number' => 'B '.fake()->unique()->numberBetween(1000, 9999).' '.strtoupper(fake()->lexify('???')),
            'passenger_capacity' => fake()->randomElement([2, 4, 5, 7]),
            'transmission' => fake()->randomElement(['manual', 'automatic']),
            'fuel_type' => fake()->randomElement(['bensin', 'diesel', 'listrik', 'hybrid']),
            'price_per_day' => fake()->randomElement([90000, 125000, 300000, 400000, 550000]),
            'description' => fake()->paragraph(),
            'status' => VehicleStatus::Available,
        ];
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => VehicleStatus::Maintenance]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => VehicleStatus::Inactive]);
    }
}
