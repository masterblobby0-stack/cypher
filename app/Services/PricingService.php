<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class PricingService
{
    /**
     * Calculate monthly bill for a company
     */
    public function calculateMonthlyBill(User $company)
    {
        $plan = Plan::find($company->plan);
        
        if (!$plan) {
            return ['total' => 0, 'breakdown' => []];
        }

        $breakdown = [];
        $total = 0;

        // Count PPPoE customers
        $pppoeCount = Customer::where('created_by', $company->creatorId())
            ->where('type', 'PPPoE')
            ->where('status', 'active')
            ->count();

        // Count Hotspot sales for the month
        $hotspotSales = $this->getMonthlyHotspotSales($company->creatorId());

        // Calculate PPPoE cost
        if ($pppoeCount > 0) {
            $pppoeCost = $plan->calculatePPPoEPrice($pppoeCount);
            $breakdown['pppoe'] = [
                'count' => $pppoeCount,
                'rate_tier1' => $plan->pppoe_rate_tier1,
                'rate_tier2' => $plan->pppoe_rate_tier2,
                'tier1_limit' => $plan->pppoe_tier1_limit,
                'cost' => $pppoeCost
            ];
            $total += $pppoeCost;
        }

        // Calculate Hotspot commission
        if ($hotspotSales > 0 && $plan->hotspot_percentage > 0) {
            $hotspotCost = $plan->calculateHotspotCommission($hotspotSales);
            $breakdown['hotspot'] = [
                'sales' => $hotspotSales,
                'percentage' => $plan->hotspot_percentage,
                'cost' => $hotspotCost
            ];
            $total += $hotspotCost;
        }

        return [
            'total' => $total,
            'breakdown' => $breakdown,
            'plan' => $plan
        ];
    }

    /**
     * Get monthly hotspot sales for a company
     */
    protected function getMonthlyHotspotSales($creatorId)
    {
        // Adjust this query based on your actual transactions table structure
        return DB::table('transactions')
            ->where('created_by', $creatorId)
            ->where('type', 'hotspot')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');
    }

    /**
     * Get pricing summary for display
     */
    public function getPricingSummary(User $company)
    {
        $bill = $this->calculateMonthlyBill($company);
        
        $summary = [];
        
        if (isset($bill['breakdown']['pppoe'])) {
            $pppoe = $bill['breakdown']['pppoe'];
            $summary[] = [
                'type' => 'PPPoE Customers',
                'details' => "{$pppoe['count']} clients",
                'rate' => $pppoe['count'] <= $pppoe['tier1_limit'] 
                    ? "KSH {$pppoe['rate_tier1']}/client" 
                    : "Mixed rates",
                'amount' => $pppoe['cost']
            ];
        }

        if (isset($bill['breakdown']['hotspot'])) {
            $hotspot = $bill['breakdown']['hotspot'];
            $summary[] = [
                'type' => 'Hotspot Commission',
                'details' => "KSH " . number_format($hotspot['sales']) . " in sales",
                'rate' => "{$hotspot['percentage']}%",
                'amount' => $hotspot['cost']
            ];
        }

        return [
            'items' => $summary,
            'total' => $bill['total']
        ];
    }
}