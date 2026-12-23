<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        $this->call([
            AdminUserSeeder::class,
            CatalogSeeder::class,
        ]);

        if (app()->environment('local')) {
            $customer = User::firstOrNew(['email' => 'customer@divyashree.local']);
            if (! $customer->exists) {
                $customer->name = 'Sample Customer';
                $customer->phone = '9123456789';
                $customer->password = 'password';
                $customer->email_verified_at = now();
                $customer->role = UserRole::Customer;
                $customer->is_active = true;
                $customer->save();
            }
        }
    }
}
