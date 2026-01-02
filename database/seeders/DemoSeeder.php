<?php
// database/seeders/DemoSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class DemoSeeder extends Seeder
{
    protected int $demoUserId;

    public function run(): void
    {
        $this->command->info('?? Starting Demo Seeder...');
        $this->command->newLine();

        // Step 1: Create demo company user
        $this->demoUserId = $this->createDemoUser();
        
        // Step 2: Assign permissions to demo user
        $this->assignPermissions();
        
        // Step 3: Create packages for demo user
        $packageIds = $this->createPackages();
        
        // Step 4: Create customers
        $this->createCustomers($packageIds);
        
        // Step 5: Create transactions
        $this->createTransactions();
        
        // Step 6: Create NAS/Router entries
        $this->createNasEntries();

        $this->command->newLine();
        $this->command->info('? Demo seeding complete!');
        $this->command->info('');
        $this->command->table(
            ['Field', 'Value'],
            [
                ['Email', 'demo@radiaxisp.com'],
                ['Password', 'demo1234'],
                ['Company', 'Demo ISP Company'],
            ]
        );
    }

    /**
     * Safely insert data - only uses columns that exist
     */
    protected function safeInsert(string $table, array $data): int
    {
        $columns = Schema::getColumnListing($table);
        $filtered = array_intersect_key($data, array_flip($columns));
        
        if (in_array('created_at', $columns) && !isset($filtered['created_at'])) {
            $filtered['created_at'] = now();
        }
        if (in_array('updated_at', $columns) && !isset($filtered['updated_at'])) {
            $filtered['updated_at'] = now();
        }
        
        return DB::table($table)->insertGetId($filtered);
    }

    /**
     * Safely delete from a table using a column (only if column exists)
     */
    protected function safeDelete(string $table, string $column, $value): void
    {
        if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
            if (is_array($value) || $value instanceof \Illuminate\Support\Collection) {
                DB::table($table)->whereIn($column, $value)->delete();
            } else {
                DB::table($table)->where($column, $value)->delete();
            }
        }
    }

    /**
     * Create the demo company user
     */
    protected function createDemoUser(): int
    {
        $this->command->info('?? Creating demo user...');

        $existingDemo = DB::table('users')->where('email', 'demo@radiaxisp.com')->first();
        if ($existingDemo) {
            $this->cleanupDemoData($existingDemo->id);
        }

        $superAdmin = DB::table('users')->where('type', 'super admin')->first();
        $creatorId = $superAdmin ? $superAdmin->id : 1;

        $defaultPlan = DB::table('plans')->where('price', '>', 0)->first() 
            ?? DB::table('plans')->first();

        return $this->safeInsert('users', [
            'name' => 'Demo Admin',
            'email' => 'demo@radiaxisp.com',
            'password' => Hash::make('demo1234'),
            'email_verified_at' => now(),
            'type' => 'company',
            'plan' => $defaultPlan->id ?? 1,
            'plan_expire_date' => now()->addYear(),
            'is_active' => 1,
            'is_enable_login' => 1,
            'created_by' => $creatorId,
            'mode' => 'light',
            'lang' => 'en',
            'delete_status' => 1,
            'is_disable' => 0,
        ]);
    }

    /**
     * Assign role and permissions to demo user
     */
    protected function assignPermissions(): void
    {
        $this->command->info('?? Assigning permissions...');

        $user = User::find($this->demoUserId);
        
        if (!$user) {
            $this->command->error('   Could not find demo user!');
            return;
        }

        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Find an existing company user to copy permissions from
        $existingCompany = User::where('type', 'company')
            ->where('id', '!=', $this->demoUserId)
            ->first();

        if ($existingCompany) {
            $this->command->info('   Found existing company user to copy permissions from...');
            
            $roles = $existingCompany->roles;
            
            if ($roles->isNotEmpty()) {
                foreach ($roles as $role) {
                    $user->assignRole($role);
                    $this->command->info("   Assigned role: {$role->name}");
                }
            }

            $permissions = $existingCompany->getDirectPermissions();
            if ($permissions->isNotEmpty()) {
                $user->syncPermissions($permissions);
                $this->command->info("   Synced {$permissions->count()} direct permissions");
            }

            $this->command->info('   ? Permissions copied from existing company');
            return;
        }

        $companyRole = Role::where('name', 'company')->first();
        
        if ($companyRole) {
            $user->assignRole($companyRole);
            $this->command->info('   Assigned "company" role');
        } else {
            $this->command->warn('   No "company" role found. Creating one...');
            
            $companyRole = Role::create(['name' => 'company', 'guard_name' => 'web']);
            $user->assignRole($companyRole);
            
            $allPermissions = Permission::all();
            
            if ($allPermissions->isNotEmpty()) {
                $companyRole->syncPermissions($allPermissions);
                $this->command->info("   Assigned all {$allPermissions->count()} existing permissions to company role");
            }
        }

        $allPermissions = Permission::all();
        if ($allPermissions->isNotEmpty()) {
            $user->syncPermissions($allPermissions);
            $this->command->info("   Synced {$allPermissions->count()} permissions directly to user");
        }

        $this->command->info('   ? Permissions assigned');
    }

    /**
     * Cleanup existing demo data
     */
    protected function cleanupDemoData(int $userId): void
    {
        $this->command->info('?? Cleaning up old demo data...');

        // Remove role/permission assignments
        DB::table('model_has_roles')->where('model_id', $userId)->delete();
        DB::table('model_has_permissions')->where('model_id', $userId)->delete();

        // Get customer IDs for this demo user
        $customerIds = DB::table('customers')->where('created_by', $userId)->pluck('id');
        
        if ($customerIds->isNotEmpty()) {
            // Delete transactions - use safeDelete to check column exists
            $this->safeDelete('transactions', 'user_id', $customerIds);
            $this->safeDelete('transactions', 'customer_id', $customerIds);
        }

        // Also delete transactions by created_by
        $this->safeDelete('transactions', 'created_by', $userId);

        // Delete other related data
        $tables = ['invoices', 'vouchers', 'customers', 'packages', 'nas'];
        
        foreach ($tables as $table) {
            $this->safeDelete($table, 'created_by', $userId);
        }
        
        DB::table('users')->where('id', $userId)->delete();
    }

    /**
     * Create demo packages
     */
    protected function createPackages(): array
    {
        $this->command->info('?? Creating packages...');

        $packages = [
            ['name_plan' => 'Bronze 5Mbps', 'price' => 1500, 'speed_limit' => '5M/5M', 'validity' => 30, 'type' => 'PPPoE', 'pool' => 'pppoe-pool'],
            ['name_plan' => 'Silver 10Mbps', 'price' => 2500, 'speed_limit' => '10M/10M', 'validity' => 30, 'type' => 'PPPoE', 'pool' => 'pppoe-pool'],
            ['name_plan' => 'Gold 20Mbps', 'price' => 4000, 'speed_limit' => '20M/20M', 'validity' => 30, 'type' => 'PPPoE', 'pool' => 'pppoe-pool'],
            ['name_plan' => 'Platinum 50Mbps', 'price' => 7500, 'speed_limit' => '50M/50M', 'validity' => 30, 'type' => 'PPPoE', 'pool' => 'pppoe-pool'],
            ['name_plan' => 'Hotspot 1 Hour', 'price' => 20, 'speed_limit' => '4M/4M', 'validity' => 0, 'validity_unit' => 'hours', 'type' => 'Hotspot', 'pool' => 'hotspot-pool'],
            ['name_plan' => 'Hotspot Daily', 'price' => 100, 'speed_limit' => '6M/6M', 'validity' => 1, 'type' => 'Hotspot', 'pool' => 'hotspot-pool'],
            ['name_plan' => 'Hotspot Weekly', 'price' => 500, 'speed_limit' => '8M/8M', 'validity' => 7, 'type' => 'Hotspot', 'pool' => 'hotspot-pool'],
            ['name_plan' => 'Hotspot Monthly', 'price' => 1500, 'speed_limit' => '10M/10M', 'validity' => 30, 'type' => 'Hotspot', 'pool' => 'hotspot-pool'],
        ];

        $ids = [];
        foreach ($packages as $pkg) {
            $ids[] = $this->safeInsert('packages', [
                ...$pkg,
                'created_by' => $this->demoUserId,
                'is_active' => 1,
            ]);
        }

        $this->command->info("   Created " . count($ids) . " packages");
        return $ids;
    }

    /**
     * Create demo customers
     */
    protected function createCustomers(array $packageIds): void
    {
        $this->command->info('?? Creating customers...');

        $firstNames = ['John', 'Jane', 'Michael', 'Sarah', 'David', 'Emily', 'James', 'Mary', 'Robert', 'Patricia', 
                       'Brian', 'Grace', 'Peter', 'Lucy', 'Kevin', 'Faith', 'Daniel', 'Ann', 'Paul', 'Joy',
                       'Samuel', 'Rose', 'Charles', 'Alice', 'George', 'Betty', 'Thomas', 'Diana', 'Andrew', 'Carol'];
        
        $lastNames = ['Kamau', 'Wanjiku', 'Ochieng', 'Muthoni', 'Kiprop', 'Akinyi', 'Mwangi', 'Njeri', 'Otieno', 'Wambui',
                      'Kibet', 'Chebet', 'Mutua', 'Nyambura', 'Korir', 'Auma', 'Njenga', 'Moraa', 'Kiptoo', 'Nekesa'];
        
        $locations = ['Westlands', 'Kilimani', 'Lavington', 'Karen', 'Kileleshwa', 'Parklands', 'South B', 'South C',
                      'Langata', 'Ngong Road', 'Upperhill', 'Hurlingham', 'Kasarani', 'Ruaka', 'Kikuyu', 'Rongai'];

        $customerCount = 75;
        
        for ($i = 1; $i <= $customerCount; $i++) {
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $packageId = $packageIds[array_rand($packageIds)];
            $package = DB::table('packages')->find($packageId);
            
            $isActive = rand(0, 10) > 2;
            $daysOffset = rand(-10, 30);

            $this->safeInsert('customers', [
                'fullname' => "$firstName $lastName",
                'username' => strtolower($firstName) . rand(100, 999),
                'password' => 'demo' . rand(1000, 9999),
                'contact' => '07' . rand(10, 29) . rand(100000, 999999),
                'email' => strtolower($firstName) . '.' . strtolower($lastName) . rand(1, 99) . '@example.com',
                'account' => 'DEMO' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'package' => $package->name_plan ?? 'Bronze 5Mbps',
                'package_id' => $packageId,
                'location' => $locations[array_rand($locations)],
                'service' => $package->type ?? 'PPPoE',
                'balance' => rand(0, 1) ? rand(0, 5000) : 0,
                'charges' => rand(0, 5) === 0 ? rand(500, 2000) : 0,
                'is_active' => $isActive ? 1 : 0,
                'status' => $isActive && $daysOffset > 0 ? 'on' : 'off',
                'expiry' => Carbon::now()->addDays($daysOffset),
                'corporate' => rand(0, 15) === 0 ? 1 : 0,
                'created_by' => $this->demoUserId,
                'created_at' => Carbon::now()->subDays(rand(30, 365)),
            ]);
        }

        $this->command->info("   Created $customerCount customers");
    }

    /**
     * Create demo transactions
     */
    protected function createTransactions(): void
    {
        $this->command->info('?? Creating transactions...');

        $customers = DB::table('customers')->where('created_by', $this->demoUserId)->get();
        $amounts = [20, 100, 500, 1500, 2500, 4000, 7500];
        $transactionCount = 0;

        // Get transaction table columns
        $columns = Schema::getColumnListing('transactions');

        foreach ($customers as $customer) {
            $count = rand(1, 8);
            
            for ($t = 0; $t < $count; $t++) {
                $daysAgo = rand(0, 90);
                $amount = $amounts[array_rand($amounts)];
                $transactionDate = Carbon::now()->subDays($daysAgo);
                
                $transactionData = [
                    'user_id' => $customer->id,  // This is the FK to customers
                    'amount' => $amount,
                    'mpesa_code' => 'S' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 9)),
                    'phone' => $customer->contact ?? '0712345678',
                    'date' => $transactionDate,
                    'status' => rand(0, 20) > 1 ? 1 : 0,
                    'payment_id' => 'ws_CO_' . $transactionDate->format('dmYHis') . rand(10000, 99999),
                    'created_by' => $this->demoUserId,
                    'created_at' => $transactionDate,
                ];

                // Add optional fields if they exist
                if (in_array('customer_id', $columns)) {
                    $transactionData['customer_id'] = $customer->id;
                }
                if (in_array('customer_name', $columns)) {
                    $transactionData['customer_name'] = $customer->fullname;
                }
                if (in_array('name', $columns)) {
                    $transactionData['name'] = $customer->fullname;
                }
                if (in_array('account', $columns)) {
                    $transactionData['account'] = $customer->account;
                }
                if (in_array('package', $columns)) {
                    $transactionData['package'] = $customer->package;
                }
                if (in_array('package_id', $columns)) {
                    $transactionData['package_id'] = $customer->package_id;
                }

                try {
                    $this->safeInsert('transactions', $transactionData);
                    $transactionCount++;
                } catch (\Exception $e) {
                    if ($transactionCount === 0) {
                        $this->command->warn("   First transaction error: " . $e->getMessage());
                    }
                }
            }
        }

        $this->command->info("   Created $transactionCount transactions");
    }

    /**
     * Create demo NAS/Router entries
     */
    protected function createNasEntries(): void
    {
        $this->command->info('?? Creating NAS entries...');

        $routers = [
            ['nasname' => '192.168.88.1', 'shortname' => 'Main Office Router', 'type' => 'mikrotik', 'secret' => 'demo123'],
            ['nasname' => '192.168.1.1', 'shortname' => 'Branch Router', 'type' => 'mikrotik', 'secret' => 'demo123'],
            ['nasname' => '10.0.0.1', 'shortname' => 'Hotspot Gateway', 'type' => 'mikrotik', 'secret' => 'demo123'],
        ];

        foreach ($routers as $router) {
            $this->safeInsert('nas', [
                ...$router,
                'ports' => '8728',
                'community' => null,
                'description' => 'Demo router - ' . $router['shortname'],
                'created_by' => $this->demoUserId,
            ]);
        }

        $this->command->info("   Created " . count($routers) . " NAS entries");
    }
}