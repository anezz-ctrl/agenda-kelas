<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@mail.com'],
            [
                'name' => 'Administrator',
                'email_verified_at' => now(),
                'password' => 'password',
                'role' => 'admin',
            ]
        );

        User::factory()->count(5)->manager()->create();
        User::factory()->count(50)->create();
    }
}