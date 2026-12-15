<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(LibrarySeeder::class);

        // First admin login comes from .env (ADMIN_EMAIL / ADMIN_PASSWORD), never from the repo.
        $email = env('ADMIN_EMAIL');
        if ($email && ! User::where('email', $email)->exists()) {
            $password = env('ADMIN_PASSWORD') ?: Str::password(16);
            User::create([
                'name' => env('ADMIN_NAME', 'Admin'),
                'email' => $email,
                'password' => $password,
                'is_admin' => true,
            ]);
            $this->command?->info("Admin created: {$email}".(env('ADMIN_PASSWORD') ? '' : " / password: {$password}"));
        }
    }
}
