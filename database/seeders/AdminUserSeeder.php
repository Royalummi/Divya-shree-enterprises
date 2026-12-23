<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the initial Divya Shree Enterprises administrator account.
     */
    public function run(): void
    {
        $email = env('SEED_ADMIN_EMAIL', 'admin@divyashree.local');
        $password = env('SEED_ADMIN_PASSWORD', 'ChangeMe@12345');

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = 'Divya Shree Admin';
        $admin->phone = '9876543210';
        $admin->password = Hash::make($password);
        $admin->email_verified_at = now();
        $admin->role = UserRole::Admin;
        $admin->is_active = true;
        $admin->save();
    }
}
