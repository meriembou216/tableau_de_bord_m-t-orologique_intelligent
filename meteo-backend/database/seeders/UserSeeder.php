<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@meteo.com'],
            [
                'name'      => 'Administrateur',
                'password'  => 'password123',
                'role'      => 'gestionnaire',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'client@meteo.com'],
            [
                'name'      => 'Client Test',
                'password'  => 'password123',
                'role'      => 'client',
                'is_active' => true,
            ]
        );
    }
}
