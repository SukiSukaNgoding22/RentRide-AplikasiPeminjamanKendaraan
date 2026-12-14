<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'company_name' => 'RentRide',
            'company_phone' => '081200000000',
            'company_address' => 'Jl. Raya Rental No. 1',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'PT RentRide Indonesia',
            'booking_payment_expiry_minutes' => '120',
            'late_return_grace_minutes' => '60',
            'late_fee_per_hour' => '25000',
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value]
            );
        }
    }
}
