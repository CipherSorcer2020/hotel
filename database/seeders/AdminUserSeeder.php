<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            [
                'email' => 'admin@hotel.test',
            ],
            [
                'name' => 'Hotel Administrator',
                'password' => Hash::make('Admin@12345'),
                'role' => 'admin',
                'phone' => null,
                'is_active' => true,
            ]
        );
    }
}