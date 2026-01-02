<?php
// app/Http/Controllers/AIRevenueDashboardController.php

namespace App\Http\Controllers;

use App\Services\AI\RevenueForecaster;
use App\Services\AI\ChurnPredictor;
use App\Services\AI\RevenueAnalyticsService;
use App\Models\AIPrediction;
use App\Models\CustomerAnalytics;
use App\Models\RevenueAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Devrabiul\ToastMagic\Facades\ToastMagic;

class AIRevenueDashboardController extends Controller
{
    /**
     * Display the AI Revenue Dashboard
     */
    public function index()
    {
        if (!Auth::user()->can('manage dashboard')) {
            ToastMagic::error('Permission denied.');
            return redirect()->back();
        }

        return view('dashboard.ai-revenue');
    }

    /**
     * Get dashboard data via API
     */
    public function getDashboardData(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $analyticsService = new RevenueAnalyticsService($createdBy);

        return response()->json([
            'success' => true,
            'data' => $analyticsService->getDashboardData(),
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get revenue forecast
     */
    public function getForecast(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $days = $request->input('days', 30);

        $forecaster = new RevenueForecaster($createdBy);
        $forecast = $forecaster->forecast($days);

        return response()->json([
            'success' => true,
            'data' => $forecast,
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get churn predictions
     */
    public function getChurnPredictions(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        
        $predictor = new ChurnPredictor($createdBy);
        $predictions = $predictor->predictAll();

        return response()->json([
            'success' => true,
            'data' => $predictions,
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Get revenue trends
     */
    public function getTrends(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $period = $request->input('period', 30);

        $analyticsService = new RevenueAnalyticsService($createdBy);

        return response()->json([
            'success' => true,
            'data' => [
                'trends' => $analyticsService->getTrends(),
                'breakdown' => $analyticsService->getRevenueBreakdown(),
            ],
        ]);
    }

    /**
     * Get customer segments
     */
    public function getSegments(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $analyticsService = new RevenueAnalyticsService($createdBy);

        return response()->json([
            'success' => true,
            'data' => $analyticsService->getCustomerSegments(),
        ]);
    }

    /**
     * Get prediction accuracy (for model evaluation)
     */
    public function getModelAccuracy(Request $request)
    {
        $createdBy = Auth::user()->creatorId();

        // Get predictions that have actual values
        $predictions = AIPrediction::where('created_by', $createdBy)
            ->whereNotNull('actual_value')
            ->orderByDesc('target_date')
            ->limit(30)
            ->get();

        if ($predictions->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'mape' => null,
                    'accuracy' => null,
                    'note' => 'No predictions with actual values yet',
                ],
            ]);
        }

        // Calculate MAPE
        $totalError = 0;
        foreach ($predictions as $pred) {
            if ($pred->actual_value > 0) {
                $totalError += abs($pred->predicted_value - $pred->actual_value) / $pred->actual_value;
            }
        }
        $mape = ($totalError / $predictions->count()) * 100;

        return response()->json([
            'success' => true,
            'data' => [
                'mape' => round($mape, 2),
                'accuracy' => round(100 - $mape, 2),
                'sample_size' => $predictions->count(),
            ],
        ]);
    }

    /**
     * Update prediction with actual value (for self-learning)
     */
    public function updatePredictionActual(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $date = $request->input('date', Carbon::yesterday()->format('Y-m-d'));

        // Get actual revenue for the date
        $actualRevenue = \App\Models\Transaction::where('created_by', $createdBy)
            ->where('status', 1)
            ->where('amount', '>', 0)
            ->whereDate('date', $date)
            ->sum('amount');

        // Update predictions for this date
        $updated = AIPrediction::where('created_by', $createdBy)
            ->where('prediction_type', 'daily_revenue')
            ->where('target_date', $date)
            ->update(['actual_value' => $actualRevenue]);

        return response()->json([
            'success' => true,
            'date' => $date,
            'actual_value' => $actualRevenue,
            'predictions_updated' => $updated,
        ]);
    }


// Add this method to AIRevenueDashboardController.php

/**
 * Get extended analytics data
 */
public function getExtendedData(Request $request)
{
    $createdBy = Auth::user()->creatorId();
    $analyticsService = new RevenueAnalyticsService($createdBy);

    return response()->json([
        'success' => true,
        'data' => $analyticsService->getExtendedAnalytics(),
        'generated_at' => now()->toIso8601String(),
    ]);
}


    /**
     * Export dashboard data
     */
    public function export(Request $request)
    {
        $createdBy = Auth::user()->creatorId();
        $type = $request->input('type', 'overview');

        $analyticsService = new RevenueAnalyticsService($createdBy);
        $data = $analyticsService->getDashboardData();

        // For now, return as JSON (can be extended for Excel/PDF)
        return response()->json([
            'success' => true,
            'data' => $data,
            'exported_at' => now()->toIso8601String(),
        ]);
    }
}