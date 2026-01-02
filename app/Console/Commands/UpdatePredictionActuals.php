<?php
// app/Console/Commands/UpdatePredictionActuals.php

namespace App\Console\Commands;

use App\Models\AIPrediction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class UpdatePredictionActuals extends Command
{
    protected $signature = 'analytics:update-actuals {--date=}';
    protected $description = 'Update prediction records with actual values for self-learning';

    public function handle()
    {
        $date = $this->option('date') 
            ? Carbon::parse($this->option('date')) 
            : Carbon::yesterday();

        $this->info("Updating actuals for {$date->format('Y-m-d')}...");

        // Get all predictions for this date that don't have actual values
        $predictions = AIPrediction::where('target_date', $date->format('Y-m-d'))
            ->whereNull('actual_value')
            ->get();

        foreach ($predictions as $prediction) {
            $actualRevenue = Transaction::where('created_by', $prediction->created_by)
                ->where('status', 1)
                ->where('amount', '>', 0)
                ->whereDate('date', $date)
                ->sum('amount');

            $prediction->update(['actual_value' => $actualRevenue]);
        }

        $this->info("Updated {$predictions->count()} predictions with actual values.");
    }
}