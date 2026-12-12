<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('GADAI_ADMIN_EMAIL'));
        $password = (string) env('GADAI_ADMIN_PASSWORD');
        if ($email === '' && $password === '') {
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
            throw new RuntimeException('Isi GADAI_ADMIN_EMAIL dan kata sandi admin minimal 12 karakter.');
        }

        // The bootstrap seeder can never promote an existing user or reset a password.
        if (DB::table('users')->where('role', 'admin')->exists()) {
            return;
        }
        DB::table('users')->insert([
            'name' => 'Administrator',
            'email' => mb_strtolower($email),
            'role' => 'admin',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
