<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = (string) env('SEED_DEFAULT_PASSWORD', 'password');

        $accounts = [
            [
                'name' => 'Admin RentRide',
                'email' => 'admin@rentride.local',
                'role' => UserRole::Admin,
                'phone' => '081200000001',
                'address' => 'Kantor Pusat RentRide',
            ],
            [
                'name' => 'Petugas Operasional',
                'email' => 'staff@rentride.local',
                'role' => UserRole::Staff,
                'phone' => '081200000002',
                'address' => 'Garasi Utama RentRide',
            ],
            [
                'name' => 'Customer Demo',
                'email' => 'customer@rentride.local',
                'role' => UserRole::Customer,
                'phone' => '081200000003',
                'address' => 'Jl. Merdeka No. 10',
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'email_verified_at' => now(),
                    'password' => Hash::make($defaultPassword),
                    'role' => $account['role'],
                    'phone' => $account['phone'],
                    'address' => $account['address'],
                    'is_active' => true,
                ]
            );
        }
    }
}
