<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first admin account from the ADMIN_* variables.
     * Safe to run on every deploy: does nothing if that email already exists,
     * so a password changed in the web is never overwritten.
     */
    public function run(): void
    {
        $email    = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set, no admin created.');
            return;
        }

        if (DB::table('users')->where('UserEmail', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists, skipped.");
            return;
        }

        DB::table('users')->insert([
            'UserEmail'     => $email,
            'UserName'      => env('ADMIN_NAME', 'Administrator'),
            'Password'      => Hash::make($password),
            'UserRole'      => 'administrator',
            'IsVerify'      => true,
            'AccountStatus' => 'Active',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $this->command?->info("Admin {$email} created.");
    }
}