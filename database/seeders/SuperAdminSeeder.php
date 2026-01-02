<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Create super admin role
        $role = Role::firstOrCreate(['name' => 'super admin', 'guard_name' => 'web']);

        // Create super admin user
        $user = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@radiaxisp.com',
            'password' => Hash::make('Admin@123456'),
            'type' => 'super admin',
            'email_verified_at' => now(),
            'is_enable_login' => 1,
            'created_by' => 0,
        ]);

        $user->assignRole($role);
    }
}
