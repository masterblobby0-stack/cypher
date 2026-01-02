<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'copy invoice', 'manage invoice', 'create invoice', 'edit invoice', 'delete invoice', 'show invoice',
            'manage user', 'create user', 'edit user', 'delete user',
            'manage permission', 'create permission', 'edit permission', 'delete permission',
            'manage company settings',
            'manage role', 'create role', 'edit role', 'delete role',
            'manage customer', 'create customer', 'edit customer', 'delete customer', 'show customer',
            'manage package', 'create package', 'edit package', 'delete package',
            'manage plan', 'create plan', 'edit plan', 'delete plan',
            'manage transaction', 'create transaction', 'delete transaction',
            'manage payment', 'create payment', 'edit payment', 'delete payment',
            'manage setting', 'manage system setting',
            'manage report',
            'manage ticket', 'create ticket', 'edit ticket', 'delete ticket',
            'manage nas', 'create nas', 'edit nas', 'delete nas',
            'manage voucher', 'create voucher', 'delete voucher',
            'manage sms', 'create sms', 'send sms',
            'manage expense', 'create expense', 'edit expense', 'delete expense',
            'manage lead', 'create lead', 'edit lead', 'delete lead', 'convert lead',
            'manage coupon', 'create coupon', 'delete coupon',
            'manage router', 'create router', 'edit router', 'delete router',
            'manage bandwidth', 'create bandwidth', 'edit bandwidth', 'delete bandwidth',
            'manage notice', 'create notice', 'edit notice', 'delete notice',
            'manage support', 'create support', 'reply support', 'delete support',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Super Admin Role
        $superAdminRole = Role::firstOrCreate(['name' => 'super admin', 'guard_name' => 'web']);
        $superAdminRole->syncPermissions(Permission::all());

        // Company Role
        $companyRole = Role::firstOrCreate(['name' => 'company', 'guard_name' => 'web']);
        $companyPermissions = Permission::whereNotIn('name', [
            'manage plan', 'create plan', 'edit plan', 'delete plan',
            'manage permission', 'create permission', 'edit permission', 'delete permission',
        ])->get();
        $companyRole->syncPermissions($companyPermissions);

        // Update super admin user
        $admin = User::where('type', 'super admin')->first();
        if ($admin) {
            $admin->syncRoles(['super admin']);
            $admin->syncPermissions(Permission::all());
        }
    }
}
