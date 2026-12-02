<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@example.com');
        $password = (string) env('ADMIN_PASSWORD', '');
        $name = (string) env('ADMIN_NAME', 'Abdul Rehman');

        if ($email === '' || $password === '') {
            $this->command?->warn('ADMIN_EMAIL and ADMIN_PASSWORD are required to seed the admin user.');

            return;
        }

        User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => $password],
        );
    }
}
