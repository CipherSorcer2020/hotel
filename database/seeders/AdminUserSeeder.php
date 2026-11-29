<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Create one demo account per role so each workspace can be explored.
     */
    public function run(): void
    {
        $accounts = [
            ['admin@hotel.test', 'Hotel Administrator', 'admin', 'Admin@12345'],
            ['manager@hotel.test', 'Hotel Manager', 'manager', 'Demo@12345'],
            ['receptionist@hotel.test', 'Front Desk Agent', 'receptionist', 'Demo@12345'],
            ['housekeeper@hotel.test', 'Housekeeping Lead', 'housekeeper', 'Demo@12345'],
            ['maintenance@hotel.test', 'Maintenance Tech', 'maintenance', 'Demo@12345'],
        ];

        foreach ($accounts as [$email, $name, $role, $password]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($password),
                    'role' => $role,
                    'phone' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
