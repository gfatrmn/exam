<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'], // Mencegah duplikasi data jika seeder dijalankan berulang
            [
                'name' => 'admin',
                'password' => Hash::make('password'), // Ganti dengan password yang lebih aman saat deployment
                'email_verified_at' => now(),
            ]
        );
    }
}
