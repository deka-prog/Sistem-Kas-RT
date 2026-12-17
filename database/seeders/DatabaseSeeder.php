<?php

namespace Database\Seeders;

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
        $admin = User::query()->firstOrCreate([
            'email' => env('ADMIN_EMAIL', 'admin@kasrt.test'),
        ], [
            'name' => env('ADMIN_NAME', 'Admin Kas RT'),
            'password' => env('ADMIN_PASSWORD', 'password'),
            'role' => 'admin',
        ]);

        if (! $admin->isAdmin()) {
            $admin->forceFill(['role' => 'admin'])->save();
        }

    }
}
