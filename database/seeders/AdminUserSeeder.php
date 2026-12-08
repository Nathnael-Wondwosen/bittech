<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first administrator.
 * Set ADMIN_EMAIL / ADMIN_PASSWORD in .env, otherwise a strong random password is generated
 * and printed once to the console. Never commit real credentials.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@bittech.local');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists — skipped.");

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false);

        $user = User::create([
            'name' => 'Administrator',
            'email' => $email,
            'password' => $password,
        ]);
        $user->forceFill([
            'role' => UserRole::Admin,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Admin created: {$email} / {$password}  (shown once — change it after first login)");
        }
    }
}
