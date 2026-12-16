<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = collect();
        $featuredVehicles = collect();
        $stats = [
            'available_vehicles' => 0,
            'total_categories' => 0,
            'lowest_price' => null,
        ];
        $company = [
            'name' => 'RentRide',
            'phone' => '081200000000',
            'address' => 'Jl. Raya Rental No. 1',
            'expiry_minutes' => 120,
            'grace_minutes' => 60,
            'late_fee_per_hour' => 25000,
        ];

        if (Schema::hasTable('vehicle_categories') && Schema::hasTable('vehicles')) {
            $categories = VehicleCategory::query()
                ->withCount([
                    'vehicles as available_vehicles_count' => fn ($q) => $q->where('status', VehicleStatus::Available->value),
                ])
                ->withMin([
                    'vehicles as min_price' => fn ($q) => $q->where('status', VehicleStatus::Available->value),
                ], 'price_per_day')
                ->orderBy('name')
                ->get();

            $featuredVehicles = Vehicle::query()
                ->with(['category', 'primaryImage', 'images'])
                ->where('status', VehicleStatus::Available->value)
                ->latest()
                ->take(6)
                ->get();

            $stats = [
                'available_vehicles' => Vehicle::query()
                    ->where('status', VehicleStatus::Available->value)
                    ->count(),
                'total_categories' => $categories->count(),
                'lowest_price' => Vehicle::query()
                    ->where('status', VehicleStatus::Available->value)
                    ->min('price_per_day'),
            ];
        }

        if (Schema::hasTable('settings')) {
            $company = [
                'name' => (string) Setting::getValue('company_name', 'RentRide'),
                'phone' => (string) Setting::getValue('company_phone', '081200000000'),
                'address' => (string) Setting::getValue('company_address', 'Jl. Raya Rental No. 1'),
                'expiry_minutes' => (int) Setting::getValue('booking_payment_expiry_minutes', 120),
                'grace_minutes' => (int) Setting::getValue('late_return_grace_minutes', 60),
                'late_fee_per_hour' => (float) Setting::getValue('late_fee_per_hour', 25000),
            ];
        }

        return view('welcome', compact('categories', 'featuredVehicles', 'stats', 'company'));
    }
}
