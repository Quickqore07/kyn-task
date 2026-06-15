<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminRole = Role::query()->create([
            'name' => 'Super Admin',
            'permission' => ['*'],
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'username' => 'admin',
            'email' => 'test@example.com',
            'role_id' => $adminRole->id,
            'password' => 'Quickqore7@123',
            'view_password' => 'Quickqore7@123',
        ]);
    }
}
