<?php
// app/Console/Commands/AggregateRevenueAnalytics.php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AI\RevenueAnalyticsService;
use App\Services\AI\ChurnPredictor;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AggregateRevenueAnalytics extends Command
{
    protected $signature = 'analytics:aggregate {--date=}';
    protected $description = 'Aggregate daily revenue analytics for all ISPs';

    public function handle()
    {
        $date = $this->option('date') 
            ? Carbon::parse($this->option('date')) 
            : Carbon::yesterday();

        $this->info("Aggregating analytics for {$date->format('Y-m-d')}...");

        // Get all ISP owners
        $isps = User::where('type', 'owner')->get();

        foreach ($isps as $isp) {
            $this->line("Processing ISP: {$isp->name}");

            try {
                // Aggregate revenue analytics
                $analyticsService = new RevenueAnalyticsService($isp->id);
                $analyticsService->aggregateDailyAnalytics($date);

                // Update churn predictions
                $churnPredictor = new ChurnPredictor($isp->id);
                $churnPredictor->predictAll();

                $this->info("? Completed for {$isp->name}");
            } catch (\Exception $e) {
                $this->error("? Error for {$isp->name}: {$e->getMessage()}");
            }
        }

        $this->info('Analytics aggregation completed!');
    }
}