<?php

namespace Database\Seeders;

use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $mobil = VehicleCategory::query()->where('name', 'Mobil')->first();
        $motor = VehicleCategory::query()->where('name', 'Motor')->first();

        if (! $mobil || ! $motor) {
            return;
        }

        $vehicles = [
            [
                'category_id' => $mobil->id,
                'name' => 'Toyota Avanza G',
                'brand' => 'Toyota',
                'type' => 'MPV',
                'production_year' => 2024,
                'plate_number' => 'B 1402 RRD',
                'passenger_capacity' => 7,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 400000,
                'description' => 'MPV keluarga nyaman dengan AC double blower, kabin luas, dan konsumsi bahan bakar efisien.',
                'status' => VehicleStatus::Available,
            ],
            [
                'category_id' => $mobil->id,
                'name' => 'Honda Brio RS',
                'brand' => 'Honda',
                'type' => 'City Car',
                'production_year' => 2023,
                'plate_number' => 'B 2188 RRD',
                'passenger_capacity' => 5,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 320000,
                'description' => 'City car lincah dan irit, cocok untuk mobilitas dalam kota dan perjalanan singkat.',
                'status' => VehicleStatus::Available,
            ],
            [
                'category_id' => $mobil->id,
                'name' => 'Mitsubishi Xpander Ultimate',
                'brand' => 'Mitsubishi',
                'type' => 'MPV',
                'production_year' => 2025,
                'plate_number' => 'B 3590 RRD',
                'passenger_capacity' => 7,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 480000,
                'description' => 'Suspensi empuk dan kabin senyap untuk perjalanan luar kota bersama keluarga atau tim.',
                'status' => VehicleStatus::Available,
            ],
            [
                'category_id' => $motor->id,
                'name' => 'Honda Vario 160 ABS',
                'brand' => 'Honda',
                'type' => 'Skutik',
                'production_year' => 2024,
                'plate_number' => 'B 4412 RRD',
                'passenger_capacity' => 2,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 110000,
                'description' => 'Skutik bertenaga dengan rem ABS dan bagasi luas, sudah termasuk 2 helm SNI dan jas hujan.',
                'status' => VehicleStatus::Available,
            ],
            [
                'category_id' => $motor->id,
                'name' => 'Yamaha NMAX 155 Connected',
                'brand' => 'Yamaha',
                'type' => 'Maxi Skutik',
                'production_year' => 2025,
                'plate_number' => 'B 5821 RRD',
                'passenger_capacity' => 2,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 140000,
                'description' => 'Posisi berkendara santai dan stabil, ideal untuk perjalanan jarak menengah maupun harian.',
                'status' => VehicleStatus::Available,
            ],
            [
                'category_id' => $motor->id,
                'name' => 'Honda Beat Street',
                'brand' => 'Honda',
                'type' => 'Skutik',
                'production_year' => 2023,
                'plate_number' => 'B 6109 RRD',
                'passenger_capacity' => 2,
                'transmission' => 'automatic',
                'fuel_type' => 'bensin',
                'price_per_day' => 85000,
                'description' => 'Motor ringkas dan sangat irit bahan bakar untuk mobilitas harian.',
                'status' => VehicleStatus::Available,
            ],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::query()->firstOrCreate(
                ['plate_number' => $vehicle['plate_number']],
                $vehicle
            );
        }
    }
}
