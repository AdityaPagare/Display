<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bio-rad.com'], // Condition to check existence
            [
                'name' => 'System Administrator',
                'password' => Hash::make(env('ADMIN_SEED_PASSWORD')),
                'email_verified_at' => now(),
                'must_change_password' => true,
                // 'role' => 'admin', // Uncomment if you have a role column in your users table
            ]
        );
    }
}
