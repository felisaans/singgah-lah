<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /** Hanya admin lokal dari .env (ADMIN_EMAIL / ADMIN_PASSWORD). Tidak ada ulasan contoh. */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD kosong di .env: admin tidak dibuat.');

            return;
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?: 'Admin';
        $admin->password = Hash::make($password);
        $admin->role = 'admin';
        $admin->save();
    }
}
