<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL or ADMIN_PASSWORD is not set. Run: php artisan admin:create');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Kings Enterprises Admin'),
                'password' => Hash::make($password),
                'is_admin' => true,
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->command?->info("Admin account ready: {$email}");
    }
}
