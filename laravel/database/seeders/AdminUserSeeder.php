<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Creates the first Super Admin.
 *
 *   ADMIN_EMAIL=you@company.com ADMIN_PASSWORD='long-unique-pass' php artisan db:seed --class=AdminUserSeeder
 *
 * If ADMIN_PASSWORD is not set, a random 24-character password is generated
 * and printed ONCE to the console. There is no default password any more
 * (the old one, "password123", was published in the repository docs).
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL') ?: 'admin@synovainfo.com';

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists — password left unchanged.");
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: null;
        $generated = false;
        if (! $password) {
            $password = Str::password(24);
            $generated = true;
        }

        $attributes = [
            'id' => Str::ulid()->toBase32(),
            'name' => 'Super Admin',
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ];
        if (Schema::hasColumn('users', 'role')) {
            $attributes['role'] = 'SUPER_ADMIN';
        }

        $user = User::forceCreate($attributes);

        try {
            $user->assignRole('Super Admin');
        } catch (\Throwable $e) {
            // Spatie roles not seeded yet; the role column is authoritative.
        }

        if ($generated) {
            $this->command?->warn("Generated password for {$email}: {$password}");
            $this->command?->warn('Store it in a password manager now — it will not be shown again.');
        }
    }
}
