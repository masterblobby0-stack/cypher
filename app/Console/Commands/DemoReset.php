<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class DemoReset extends Command
{
    protected $signature = 'demo:reset {--force : Skip confirmation}';
    protected $description = 'Reset demo data to fresh state';

    public function handle(): int
    {
        if (!config('app.demo_mode') && !$this->option('force')) {
            $this->error('Demo mode is not enabled! Set DEMO_MODE=true in .env or access via demo subdomain.');
            return 1;
        }

        if (!$this->option('force') && !$this->confirm('This will reset all demo data. Continue?')) {
            return 0;
        }

        $this->info('');
        $this->info('Resetting Demo Data...');
        $this->info('');

        try {
            // Find demo user
            $demoUser = DB::table('users')->where('email', 'demo@radiaxisp.com')->first();
            
            if ($demoUser) {
                $this->info('Cleaning up existing demo data...');
                
                $tables = ['transactions', 'invoices', 'vouchers', 'customers', 'packages', 'nas', 'leads'];
                
                foreach ($tables as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'created_by')) {
                        $count = DB::table($table)->where('created_by', $demoUser->id)->count();
                        if ($count > 0) {
                            DB::table($table)->where('created_by', $demoUser->id)->delete();
                            $this->line("   Deleted $count from $table");
                        }
                    }
                }
                
                DB::table('users')->where('id', $demoUser->id)->delete();
                $this->line('   Deleted demo user');
            }

            $this->info('');
            $this->info('Seeding fresh demo data...');
            
            Artisan::call('db:seed', [
                '--class' => 'DemoSeeder',
                '--force' => true,
            ]);

            $this->output->write(Artisan::output());

            $this->info('');
            $this->info('Demo reset complete!');
            $this->info('');
            $this->table(['Field', 'Value'], [
                ['Email', 'demo@radiaxisp.com'],
                ['Password', 'demo1234'],
            ]);

            Log::info('Demo data reset completed successfully');

        } catch (\Exception $e) {
            $this->error('Error resetting demo: ' . $e->getMessage());
            Log::error('Demo reset failed: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
