<?php

namespace Database\Seeders;

use App\Models\VehicleCategory;
use Illuminate\Database\Seeder;

class VehicleCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Mobil',
                'description' => 'Kendaraan roda empat untuk perjalanan keluarga, bisnis, maupun wisata.',
            ],
            [
                'name' => 'Motor',
                'description' => 'Kendaraan roda dua yang praktis dan hemat untuk mobilitas harian.',
            ],
        ];

        foreach ($categories as $category) {
            VehicleCategory::query()->firstOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}
