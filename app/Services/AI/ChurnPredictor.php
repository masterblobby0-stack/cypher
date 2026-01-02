<?php
// app/Services/AI/ChurnPredictor.php

namespace App\Services\AI;

use App\Models\Customer;
use App\Models\CustomerAnalytics;
use App\Models\Package;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChurnPredictor
{
    protected int $createdBy;
    protected array $weights;

    public function __construct(int $createdBy)
    {
        $this->createdBy = $createdBy;
        
        // Feature weights for churn prediction
        $this->weights = [
            'payment_consistency' => 0.25,
            'usage_trend' => 0.20,
            'tenure' => 0.15,
            'support_issues' => 0.10,
            'package_value' => 0.10,
            'payment_delays' => 0.15,
            'suspension_history' => 0.05,
        ];
    }

    /**
     * Calculate churn probability for all customers
     */
    public function predictAll(): array
    {
        try {
            // Don't use ->with('package') since relationship doesn't exist
            // Instead, we'll fetch package data separately
            $customers = Customer::where('created_by', $this->createdBy)
                ->where('is_active', 1)
                ->get();

            $results = [
                'high_risk' => [],
                'medium_risk' => [],
                'low_risk' => [],
                'summary' => [
                    'total_analyzed' => $customers->count(),
                    'high_risk_count' => 0,
                    'medium_risk_count' => 0,
                    'low_risk_count' => 0,
                    'average_churn_probability' => 0,
                ],
            ];

            $totalProbability = 0;

            foreach ($customers as $customer) {
                try {
                    $features = $this->extractFeatures($customer);
                    $probability = $this->calculateChurnProbability($features);
                    
                    // Get package name - customer stores it as a string field
                    $packageName = $customer->package ?? 'N/A';
                    
                    $customerData = [
                        'id' => $customer->id,
                        'name' => $customer->fullname ?? 'Unknown',
                        'account' => $customer->account ?? '-',
                        'package' => $packageName,
                        'churn_probability' => round($probability * 100, 1),
                        'risk_factors' => $this->identifyRiskFactors($features),
                        'recommendations' => $this->generateRecommendations($features, $probability),
                    ];

                    // Categorize by risk level
                    if ($probability >= 0.7) {
                        $results['high_risk'][] = $customerData;
                        $results['summary']['high_risk_count']++;
                    } elseif ($probability >= 0.4) {
                        $results['medium_risk'][] = $customerData;
                        $results['summary']['medium_risk_count']++;
                    } else {
                        $results['low_risk'][] = $customerData;
                        $results['summary']['low_risk_count']++;
                    }

                    $totalProbability += $probability;

                    // Update customer analytics
                    $this->updateCustomerAnalytics($customer, $features, $probability);
                    
                } catch (\Exception $e) {
                    Log::warning('Failed to process customer for churn prediction', [
                        'customer_id' => $customer->id,
                        'error' => $e->getMessage()
                    ]);
                    continue;
                }
            }

            $results['summary']['average_churn_probability'] = $customers->count() > 0 
                ? round(($totalProbability / $customers->count()) * 100, 1) 
                : 0;

            // Sort by probability
            usort($results['high_risk'], fn($a, $b) => $b['churn_probability'] <=> $a['churn_probability']);
            usort($results['medium_risk'], fn($a, $b) => $b['churn_probability'] <=> $a['churn_probability']);

            return $results;
            
        } catch (\Exception $e) {
            Log::error('Churn prediction failed', ['error' => $e->getMessage()]);
            return [
                'high_risk' => [],
                'medium_risk' => [],
                'low_risk' => [],
                'summary' => [
                    'total_analyzed' => 0,
                    'high_risk_count' => 0,
                    'medium_risk_count' => 0,
                    'low_risk_count' => 0,
                    'average_churn_probability' => 0,
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Extract features for a single customer
     */
    protected function extractFeatures(Customer $customer): array
    {
        $now = Carbon::now();
        $tenureDays = $customer->created_at ? $customer->created_at->diffInDays($now) : 0;

        // Payment history
        $payments = Transaction::where('user_id', $customer->id)
            ->where('user_type', 'Customer')
            ->where('status', 1)
            ->where('amount', '>', 0)
            ->orderBy('date', 'desc')
            ->take(12)
            ->get();

        $totalPayments = $payments->count();
        $avgPaymentAmount = $payments->avg('amount') ?? 0;

        // Calculate payment consistency (standard deviation of payment intervals)
        $paymentDates = $payments->pluck('date')->map(fn($d) => Carbon::parse($d));
        $paymentIntervals = [];
        for ($i = 0; $i < $paymentDates->count() - 1; $i++) {
            $paymentIntervals[] = $paymentDates[$i]->diffInDays($paymentDates[$i + 1]);
        }
        $paymentConsistency = count($paymentIntervals) > 1 
            ? 1 - min(1, $this->standardDeviation($paymentIntervals) / 30) 
            : 0.5;

        // Days since last payment
        $daysSinceLastPayment = $payments->isNotEmpty() 
            ? Carbon::parse($payments->first()->date)->diffInDays($now) 
            : 999;

        // Package value relative to average
        $avgPackagePrice = DB::table('customers')
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->where('customers.created_by', $this->createdBy)
            ->avg('packages.price') ?? 0;
        
        $packagePrice = 0;
        if ($customer->package_id) {
            $packagePrice = DB::table('packages')->where('id', $customer->package_id)->value('price') ?? 0;
        }
        
        $packageValueScore = $avgPackagePrice > 0 ? min(1, $packagePrice / $avgPackagePrice) : 0.5;

        // Suspension history
        $suspensionCount = $customer->is_suspended ? 1 : 0;

        // Balance status
        $hasNegativeBalance = ($customer->balance ?? 0) < 0;
        $balanceScore = $hasNegativeBalance ? 0.3 : 1;

        // Expiry status
        $daysToExpiry = 0;
        if ($customer->expiry) {
            $daysToExpiry = Carbon::now()->diffInDays(Carbon::parse($customer->expiry), false);
        }
        $expiryScore = $daysToExpiry < 0 ? 0.2 : ($daysToExpiry < 3 ? 0.5 : 1);

        return [
            'tenure_days' => $tenureDays,
            'tenure_score' => min(1, $tenureDays / 365), // Normalize to 1 year
            'total_payments' => $totalPayments,
            'payment_consistency' => $paymentConsistency,
            'days_since_last_payment' => $daysSinceLastPayment,
            'payment_recency_score' => max(0, 1 - ($daysSinceLastPayment / 60)),
            'avg_payment_amount' => $avgPaymentAmount,
            'package_value_score' => $packageValueScore,
            'suspension_count' => $suspensionCount,
            'balance_score' => $balanceScore,
            'expiry_score' => $expiryScore,
            'has_negative_balance' => $hasNegativeBalance,
            'is_expired' => $customer->status === 'off',
        ];
    }

    /**
     * Calculate churn probability using weighted scoring
     */
    protected function calculateChurnProbability(array $features): float
    {
        $scores = [];

        // Payment consistency (lower consistency = higher churn risk)
        $scores['payment_consistency'] = 1 - ($features['payment_consistency'] ?? 0.5);

        // Payment recency (longer since last payment = higher risk)
        $scores['usage_trend'] = 1 - ($features['payment_recency_score'] ?? 0.5);

        // Tenure (shorter tenure = higher risk)
        $scores['tenure'] = 1 - ($features['tenure_score'] ?? 0.5);

        // Balance issues
        $scores['payment_delays'] = ($features['has_negative_balance'] ?? false) ? 0.8 : 0.2;

        // Package value (lower value packages may have less commitment)
        $scores['package_value'] = 1 - ($features['package_value_score'] ?? 0.5);

        // Suspension history
        $scores['suspension_history'] = ($features['suspension_count'] ?? 0) > 0 ? 0.9 : 0.1;

        // Support issues (placeholder - you can expand this)
        $scores['support_issues'] = 0.3;

        // Calculate weighted probability
        $probability = 0;
        foreach ($this->weights as $feature => $weight) {
            $probability += ($scores[$feature] ?? 0.5) * $weight;
        }

        // Adjust for expired accounts
        if ($features['is_expired'] ?? false) {
            $probability = min(1, $probability + 0.3);
        }

        // Adjust for very new customers (higher uncertainty)
        if (($features['tenure_days'] ?? 0) < 30) {
            $probability = $probability * 0.8 + 0.2; // Regression toward mean
        }

        return min(1, max(0, $probability));
    }

    /**
     * Identify top risk factors
     */
    protected function identifyRiskFactors(array $features): array
    {
        $factors = [];

        if (($features['days_since_last_payment'] ?? 0) > 45) {
            $factors[] = 'No recent payments (' . ($features['days_since_last_payment'] ?? 0) . ' days)';
        }

        if ($features['has_negative_balance'] ?? false) {
            $factors[] = 'Negative account balance';
        }

        if ($features['is_expired'] ?? false) {
            $factors[] = 'Subscription expired';
        }

        if (($features['payment_consistency'] ?? 1) < 0.5) {
            $factors[] = 'Inconsistent payment history';
        }

        if (($features['tenure_days'] ?? 365) < 60) {
            $factors[] = 'New customer (< 60 days)';
        }

        if (($features['suspension_count'] ?? 0) > 0) {
            $factors[] = 'Previous suspension';
        }

        return array_slice($factors, 0, 3);
    }

    /**
     * Generate retention recommendations
     */
    protected function generateRecommendations(array $features, float $probability): array
    {
        $recommendations = [];

        if ($probability >= 0.7) {
            $recommendations[] = 'Immediate outreach required';
            
            if ($features['has_negative_balance'] ?? false) {
                $recommendations[] = 'Offer payment plan for outstanding balance';
            }
            
            if ($features['is_expired'] ?? false) {
                $recommendations[] = 'Offer reactivation discount';
            }
        }

        if (($features['payment_consistency'] ?? 1) < 0.5) {
            $recommendations[] = 'Set up automatic payment reminders';
        }

        if (($features['tenure_days'] ?? 365) < 90) {
            $recommendations[] = 'Schedule onboarding follow-up call';
        }

        if (($features['package_value_score'] ?? 1) < 0.5) {
            $recommendations[] = 'Consider package upgrade offer';
        }

        return array_slice($recommendations, 0, 3);
    }

    protected function updateCustomerAnalytics(Customer $customer, array $features, float $probability): void
    {
        try {
            $riskSegment = $probability >= 0.7 ? 'high' : ($probability >= 0.4 ? 'medium' : 'low');
            
            // Value segmentation based on total payments
            $lifetimeValue = Transaction::where('user_id', $customer->id)
                ->where('user_type', 'Customer')
                ->where('status', 1)
                ->sum('amount');

            $valueSegment = match(true) {
                $lifetimeValue >= 50000 => 'platinum',
                $lifetimeValue >= 20000 => 'gold',
                $lifetimeValue >= 5000 => 'silver',
                default => 'bronze',
            };

            CustomerAnalytics::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'created_by' => $this->createdBy,
                ],
                [
                    'lifetime_value' => $lifetimeValue,
                    'tenure_days' => $features['tenure_days'] ?? 0,
                    'total_payments' => $features['total_payments'] ?? 0,
                    'churn_probability' => $probability,
                    'risk_segment' => $riskSegment,
                    'value_segment' => $valueSegment,
                    'behavior_features' => $features,
                    'last_calculated_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            Log::warning('Failed to update customer analytics', [
                'customer_id' => $customer->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function standardDeviation(array $values): float
    {
        if (count($values) < 2) return 0;
        
        $mean = array_sum($values) / count($values);
        $variance = array_sum(array_map(fn($v) => pow($v - $mean, 2), $values)) / count($values);
        
        return sqrt($variance);
    }
}