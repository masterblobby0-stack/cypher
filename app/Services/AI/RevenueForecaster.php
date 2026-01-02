<?php
// app/Services/AI/RevenueForecaster.php

namespace App\Services\AI;

use App\Models\AIModel;
use App\Models\AIPrediction;
use App\Models\RevenueAnalytics;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RevenueForecaster
{
    protected int $createdBy;
    protected array $config;

    public function __construct(int $createdBy)
    {
        $this->createdBy = $createdBy;
        $this->config = [
            'min_data_points' => 30,
            'forecast_days' => 30,
            'seasonality_period' => 7, // weekly
            'trend_window' => 14,
            'smoothing_factor' => 0.3,
        ];
    }

    /**
     * Generate revenue forecast using exponential smoothing with trend and seasonality
     */
    public function forecast(int $days = 30): array
    {
        $historicalData = $this->getHistoricalRevenue(180); // 6 months of data

        if ($historicalData->count() < $this->config['min_data_points']) {
            return $this->generateBasicForecast($historicalData, $days);
        }

        // Triple Exponential Smoothing (Holt-Winters)
        $forecast = $this->holtWintersForecast($historicalData, $days);

        // Store predictions
        $this->storePredictions($forecast);

        return $forecast;
    }

    /**
     * Holt-Winters Triple Exponential Smoothing
     */
    protected function holtWintersForecast(Collection $data, int $periods): array
    {
        $values = $data->pluck('total_revenue')->toArray();
        $dates = $data->pluck('date')->toArray();
        $n = count($values);
        $seasonLength = $this->config['seasonality_period'];

        // Ensure we have enough data for seasonal decomposition
        if ($n < $seasonLength * 2) {
            return $this->generateBasicForecast($data, $periods);
        }

        // Initialize parameters
        $alpha = 0.3; // Level smoothing
        $beta = 0.1;  // Trend smoothing
        $gamma = 0.2; // Seasonal smoothing

        // Initialize level, trend, and seasonal components
        $level = array_sum(array_slice($values, 0, $seasonLength)) / $seasonLength;
        $trend = 0;
        for ($i = 0; $i < $seasonLength; $i++) {
            $trend += ($values[$seasonLength + $i] - $values[$i]) / $seasonLength;
        }
        $trend /= $seasonLength;

        // Initialize seasonal indices
        $seasonal = [];
        for ($i = 0; $i < $seasonLength; $i++) {
            $sum = 0;
            $count = 0;
            for ($j = $i; $j < $n; $j += $seasonLength) {
                $avgSlice = array_sum(array_slice($values, max(0, $j - $seasonLength + 1), $seasonLength)) / $seasonLength;
                if ($avgSlice > 0) {
                    $sum += $values[$j] / $avgSlice;
                    $count++;
                }
            }
            $seasonal[$i] = $count > 0 ? $sum / $count : 1;
        }

        // Normalize seasonal indices
        $seasonalSum = array_sum($seasonal);
        if ($seasonalSum > 0) {
            $seasonal = array_map(fn($s) => $s * $seasonLength / $seasonalSum, $seasonal);
        } else {
            $seasonal = array_fill(0, $seasonLength, 1);
        }

        // Apply smoothing
        $smoothedLevel = [$level];
        $smoothedTrend = [$trend];
        $smoothedSeasonal = $seasonal;

        for ($i = $seasonLength; $i < $n; $i++) {
            $lastLevel = end($smoothedLevel);
            $lastTrend = end($smoothedTrend);
            $seasonalIndex = $i % $seasonLength;

            // Prevent division by zero
            $seasonalValue = $smoothedSeasonal[$seasonalIndex] > 0 ? $smoothedSeasonal[$seasonalIndex] : 1;

            // Update level
            $newLevel = $alpha * ($values[$i] / $seasonalValue) + (1 - $alpha) * ($lastLevel + $lastTrend);
            $smoothedLevel[] = $newLevel;

            // Update trend
            $newTrend = $beta * ($newLevel - $lastLevel) + (1 - $beta) * $lastTrend;
            $smoothedTrend[] = $newTrend;

            // Update seasonal
            if ($newLevel > 0) {
                $smoothedSeasonal[$seasonalIndex] = $gamma * ($values[$i] / $newLevel) + (1 - $gamma) * $smoothedSeasonal[$seasonalIndex];
            }
        }

        // Generate forecast
        $lastLevel = end($smoothedLevel);
        $lastTrend = end($smoothedTrend);
        $lastDate = Carbon::parse(end($dates));

        $forecast = [
            'historical' => [],
            'predictions' => [],
            'confidence_intervals' => [],
            'metrics' => [],
        ];

        // Add historical data with fitted values
        for ($i = 0; $i < $n; $i++) {
            $seasonalVal = $smoothedSeasonal[$i % $seasonLength] ?? 1;
            $forecast['historical'][] = [
                'date' => $dates[$i],
                'actual' => $values[$i],
                'fitted' => $i >= $seasonLength ? ($smoothedLevel[$i - $seasonLength] ?? $level) * $seasonalVal : null,
            ];
        }

        // Calculate error for confidence intervals
        $errors = [];
        for ($i = $seasonLength; $i < $n; $i++) {
            $seasonalVal = $smoothedSeasonal[$i % $seasonLength] ?? 1;
            $fitted = ($smoothedLevel[$i - $seasonLength] ?? $level) * $seasonalVal;
            $errors[] = abs($values[$i] - $fitted);
        }
        
        $avgValue = count($values) > 0 ? array_sum($values) / count($values) : 1;
        $mape = count($errors) > 0 && $avgValue > 0 ? array_sum($errors) / count($errors) / $avgValue : 0.1;
        $stdError = count($errors) > 0 ? sqrt(array_sum(array_map(fn($e) => $e * $e, $errors)) / count($errors)) : 0;

        // Generate future predictions
        for ($i = 1; $i <= $periods; $i++) {
            $forecastDate = $lastDate->copy()->addDays($i);
            $seasonalIndex = ($n + $i - 1) % $seasonLength;
            $seasonalVal = $smoothedSeasonal[$seasonalIndex] ?? 1;
            $prediction = ($lastLevel + $i * $lastTrend) * $seasonalVal;
            $prediction = max(0, $prediction); // Ensure non-negative

            // Confidence interval widens with forecast horizon
            $confidenceMultiplier = 1.96 * sqrt($i); // 95% confidence
            $lowerBound = max(0, $prediction - $confidenceMultiplier * $stdError);
            $upperBound = $prediction + $confidenceMultiplier * $stdError;

            $forecast['predictions'][] = [
                'date' => $forecastDate->format('Y-m-d'),
                'predicted' => round($prediction, 2),
                'confidence' => max(0.5, 1 - ($mape * sqrt($i) / 10)),
            ];

            $forecast['confidence_intervals'][] = [
                'date' => $forecastDate->format('Y-m-d'),
                'lower' => round($lowerBound, 2),
                'upper' => round($upperBound, 2),
            ];
        }

        // Calculate metrics
        $forecast['metrics'] = [
            'mape' => round($mape * 100, 2),
            'trend' => $lastTrend > 0 ? 'increasing' : ($lastTrend < 0 ? 'decreasing' : 'stable'),
            'trend_value' => round($lastTrend, 2),
            'seasonality_strength' => round(max($smoothedSeasonal) - min($smoothedSeasonal), 2),
            'data_points' => $n,
            'forecast_period' => $periods,
        ];

        // Calculate summary statistics
        $totalPredicted = array_sum(array_column($forecast['predictions'], 'predicted'));
        $avgDaily = $periods > 0 ? $totalPredicted / $periods : 0;
        $forecast['summary'] = [
            'total_forecasted_revenue' => round($totalPredicted, 2),
            'average_daily_revenue' => round($avgDaily, 2),
            'projected_monthly_revenue' => round($avgDaily * 30, 2),
            'projected_annual_revenue' => round($avgDaily * 365, 2),
            'growth_rate' => $this->calculateGrowthRate($data, $forecast['predictions']),
        ];

        return $forecast;
    }

    /**
     * Basic forecast for limited data
     */
    protected function generateBasicForecast(Collection $data, int $days): array
    {
        if ($data->isEmpty()) {
            return $this->generateEmptyForecast($days);
        }

        // Convert stdClass objects to arrays and calculate average
        $avgRevenue = $data->avg('total_revenue') ?? 0;
        
        // Get last date - handle both object and array access
        $lastItem = $data->last();
        $lastDate = is_object($lastItem) ? ($lastItem->date ?? Carbon::now()) : ($lastItem['date'] ?? Carbon::now());

        $predictions = [];
        for ($i = 1; $i <= $days; $i++) {
            $predictions[] = [
                'date' => Carbon::parse($lastDate)->addDays($i)->format('Y-m-d'),
                'predicted' => round($avgRevenue, 2),
                'confidence' => 0.5,
            ];
        }

        // Build historical array with proper object/array handling
        $historical = $data->map(function ($d) use ($avgRevenue) {
            $date = is_object($d) ? ($d->date ?? null) : ($d['date'] ?? null);
            $revenue = is_object($d) ? ($d->total_revenue ?? 0) : ($d['total_revenue'] ?? 0);
            return [
                'date' => $date,
                'actual' => $revenue,
                'fitted' => $avgRevenue,
            ];
        })->toArray();

        return [
            'historical' => $historical,
            'predictions' => $predictions,
            'confidence_intervals' => array_map(fn($p) => [
                'date' => $p['date'],
                'lower' => round($p['predicted'] * 0.7, 2),
                'upper' => round($p['predicted'] * 1.3, 2),
            ], $predictions),
            'metrics' => [
                'mape' => 30,
                'trend' => 'insufficient_data',
                'data_points' => $data->count(),
                'forecast_period' => $days,
            ],
            'summary' => [
                'total_forecasted_revenue' => round($avgRevenue * $days, 2),
                'average_daily_revenue' => round($avgRevenue, 2),
                'projected_monthly_revenue' => round($avgRevenue * 30, 2),
                'growth_rate' => 0,
                'note' => 'Limited historical data - basic forecast used',
            ],
        ];
    }

    protected function generateEmptyForecast(int $days): array
    {
        $predictions = [];
        for ($i = 1; $i <= $days; $i++) {
            $predictions[] = [
                'date' => Carbon::now()->addDays($i)->format('Y-m-d'),
                'predicted' => 0,
                'confidence' => 0,
            ];
        }

        return [
            'historical' => [],
            'predictions' => $predictions,
            'confidence_intervals' => [],
            'metrics' => [
                'note' => 'No historical data available',
                'data_points' => 0,
                'forecast_period' => $days,
            ],
            'summary' => [
                'total_forecasted_revenue' => 0,
                'average_daily_revenue' => 0,
                'projected_monthly_revenue' => 0,
                'growth_rate' => 0,
                'note' => 'No data to generate forecast',
            ],
        ];
    }

    protected function getHistoricalRevenue(int $days): Collection
    {
        return DB::table('transactions')
            ->select(
                DB::raw('DATE(date) as date'),
                DB::raw('SUM(amount) as total_revenue'),
                DB::raw('COUNT(*) as transaction_count')
            )
            ->where('created_by', $this->createdBy)
            ->where('status', 1)
            ->where('amount', '>', 0)
            ->where('date', '>=', Carbon::now()->subDays($days))
            ->groupBy(DB::raw('DATE(date)'))
            ->orderBy('date')
            ->get();
    }

    protected function calculateGrowthRate(Collection $historical, array $predictions): float
    {
        if ($historical->isEmpty() || empty($predictions)) {
            return 0;
        }

        $thirtyDaysAgo = Carbon::now()->subDays(30)->format('Y-m-d');
        $lastMonthActual = $historical->filter(function ($item) use ($thirtyDaysAgo) {
            $date = is_object($item) ? ($item->date ?? '') : ($item['date'] ?? '');
            return $date >= $thirtyDaysAgo;
        })->sum(function ($item) {
            return is_object($item) ? ($item->total_revenue ?? 0) : ($item['total_revenue'] ?? 0);
        });

        $nextMonthPredicted = array_sum(array_slice(array_column($predictions, 'predicted'), 0, 30));

        if ($lastMonthActual == 0) {
            return 0;
        }

        return round((($nextMonthPredicted - $lastMonthActual) / $lastMonthActual) * 100, 2);
    }

    protected function storePredictions(array $forecast): void
    {
        try {
            $model = AIModel::firstOrCreate(
                [
                    'model_type' => 'revenue_forecast',
                    'created_by' => $this->createdBy,
                    'is_active' => true,
                ],
                [
                    'model_name' => 'Holt-Winters Revenue Forecaster',
                    'version' => '1.0',
                    'trained_at' => now(),
                ]
            );

            $model->update([
                'metrics' => $forecast['metrics'] ?? [],
                'last_used_at' => now(),
            ]);

            // Store only next 7 days predictions for tracking
            foreach (array_slice($forecast['predictions'] ?? [], 0, 7) as $prediction) {
                AIPrediction::updateOrCreate(
                    [
                        'model_id' => $model->id,
                        'prediction_type' => 'daily_revenue',
                        'target_date' => $prediction['date'],
                        'created_by' => $this->createdBy,
                    ],
                    [
                        'prediction_date' => now(),
                        'predicted_value' => $prediction['predicted'],
                        'confidence' => $prediction['confidence'],
                    ]
                );
            }
        } catch (\Exception $e) {
            Log::error('Failed to store predictions', ['error' => $e->getMessage()]);
        }
    }
}