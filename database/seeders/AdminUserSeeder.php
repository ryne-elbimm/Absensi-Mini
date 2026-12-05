<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['identity_number' => 'ADM001'],
            [
                'name' => 'Admin Utama',
                'email' => 'admin@absensimini.local',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'archived_at' => null,
            ]
        );
    }
}
