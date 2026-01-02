<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanInvoice;
use App\Models\User;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceService
{
    /**
     * Minimum hotspot commission amount
     */
    const HOTSPOT_MINIMUM = 500;

    /**
     * Billing cycle in days
     */
    const BILLING_CYCLE_DAYS = 30;

    /**
     * Generate invoice for a company
     */
    public function generateInvoice(User $company, Plan $plan = null, Carbon $periodStart = null, Carbon $periodEnd = null)
    {
        if (!$plan) {
            $plan = Plan::find($company->plan);
        }

        if (!$plan) {
            throw new \Exception('No plan found for company');
        }

        // Set billing period (30 days)
        $periodStart = $periodStart ?? now()->subDays(self::BILLING_CYCLE_DAYS);
        $periodEnd = $periodEnd ?? now();

        $creatorId = $company->creatorId();
        $breakdown = [];

        if ($plan->pricing_type === 'fixed') {
            // Fixed pricing
            $fixedAmount = $plan->price;
            $pppoeAmount = 0;
            $hotspotAmount = 0;
            $pppoeCount = 0;
            $hotspotSales = 0;
            $hotspotCommission = 0;

            $breakdown['fixed'] = [
                'description' => 'Fixed Monthly Fee',
                'amount' => $fixedAmount
            ];
        } else {
            // Hybrid pricing
            $fixedAmount = 0;

            // Calculate PPPoE charges
            $pppoeCount = $this->getActivePPPoECount($creatorId);
            $pppoeAmount = $this->calculatePPPoEAmount($plan, $pppoeCount);

            $breakdown['pppoe'] = [
                'client_count' => $pppoeCount,
                'tier1_limit' => $plan->pppoe_tier1_limit,
                'tier1_rate' => $plan->pppoe_rate_tier1,
                'tier2_rate' => $plan->pppoe_rate_tier2,
                'calculation' => $this->getPPPoECalculationDescription($plan, $pppoeCount),
                'amount' => $pppoeAmount
            ];

            // Calculate Hotspot charges
            $hotspotSales = $this->getHotspotSales($creatorId, $periodStart, $periodEnd);
            $hotspotCommission = ($hotspotSales * $plan->hotspot_percentage) / 100;
            
            // Apply minimum of KSH 500 if there are any hotspot sales
            if ($hotspotSales > 0) {
                $hotspotAmount = max($hotspotCommission, self::HOTSPOT_MINIMUM);
            } else {
                $hotspotAmount = 0;
            }

            $breakdown['hotspot'] = [
                'sales' => $hotspotSales,
                'percentage' => $plan->hotspot_percentage,
                'commission_calculated' => $hotspotCommission,
                'minimum' => self::HOTSPOT_MINIMUM,
                'minimum_applied' => $hotspotSales > 0 && $hotspotCommission < self::HOTSPOT_MINIMUM,
                'amount' => $hotspotAmount,
                'description' => $this->getHotspotDescription($hotspotSales, $plan->hotspot_percentage, $hotspotCommission, $hotspotAmount)
            ];
        }

        // Calculate totals
        $subtotal = $fixedAmount + $pppoeAmount + $hotspotAmount;
        $tax = 0; // Add tax calculation if needed
        $totalAmount = $subtotal + $tax;

        // Create invoice
        $invoice = PlanInvoice::create([
            'invoice_number' => PlanInvoice::generateInvoiceNumber(),
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'billing_period_start' => $periodStart,
            'billing_period_end' => $periodEnd,
            'pppoe_client_count' => $pppoeCount ?? 0,
            'pppoe_amount' => $pppoeAmount ?? 0,
            'hotspot_sales' => $hotspotSales ?? 0,
            'hotspot_percentage' => $plan->hotspot_percentage ?? 0,
            'hotspot_commission' => $hotspotCommission ?? 0,
            'hotspot_minimum' => self::HOTSPOT_MINIMUM,
            'hotspot_amount' => $hotspotAmount ?? 0,
            'fixed_amount' => $fixedAmount,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
            'balance' => $totalAmount,
            'status' => 'pending',
            'due_date' => now()->addDays(7), // 7 days to pay
            'breakdown' => $breakdown,
        ]);

        return $invoice;
    }

    /**
     * Get active PPPoE customer count
     */
    protected function getActivePPPoECount($creatorId)
    {
        return Customer::where('created_by', $creatorId)
            ->where(function ($query) {
                $query->where('type', 'PPPoE')
                    ->orWhere('type', 'pppoe');
            })
            ->where('is_active', 1)
            ->count();
    }

    /**
     * Calculate PPPoE amount based on tiered pricing
     */
    protected function calculatePPPoEAmount(Plan $plan, $clientCount)
    {
        if ($clientCount <= 0) {
            return 0;
        }

        $tier1Limit = $plan->pppoe_tier1_limit ?? 100;
        $tier1Rate = $plan->pppoe_rate_tier1 ?? 23;
        $tier2Rate = $plan->pppoe_rate_tier2 ?? 20;

        if ($clientCount <= $tier1Limit) {
            return $clientCount * $tier1Rate;
        } else {
            $tier1Cost = $tier1Limit * $tier1Rate;
            $tier2Cost = ($clientCount - $tier1Limit) * $tier2Rate;
            return $tier1Cost + $tier2Cost;
        }
    }

    /**
     * Get PPPoE calculation description
     */
    protected function getPPPoECalculationDescription(Plan $plan, $clientCount)
    {
        if ($clientCount <= 0) {
            return 'No active PPPoE clients';
        }

        $tier1Limit = $plan->pppoe_tier1_limit ?? 100;
        $tier1Rate = $plan->pppoe_rate_tier1 ?? 23;
        $tier2Rate = $plan->pppoe_rate_tier2 ?? 20;

        if ($clientCount <= $tier1Limit) {
            return "{$clientCount} clients × KSH {$tier1Rate} = KSH " . number_format($clientCount * $tier1Rate);
        } else {
            $tier1Cost = $tier1Limit * $tier1Rate;
            $tier2Count = $clientCount - $tier1Limit;
            $tier2Cost = $tier2Count * $tier2Rate;
            return "{$tier1Limit} × KSH {$tier1Rate} + {$tier2Count} × KSH {$tier2Rate} = KSH " . number_format($tier1Cost + $tier2Cost);
        }
    }

    /**
     * Get hotspot sales for period (30 days)
     */
    protected function getHotspotSales($creatorId, Carbon $startDate, Carbon $endDate)
    {
        return DB::table('transactions')
            ->where('created_by', $creatorId)
            ->where(function ($query) {
                $query->where('type', 'hotspot')
                    ->orWhere('payment_type', 'hotspot')
                    ->orWhere('description', 'like', '%hotspot%');
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->sum('amount');
    }

    /**
     * Get hotspot description
     */
    protected function getHotspotDescription($sales, $percentage, $commission, $finalAmount)
    {
        if ($sales <= 0) {
            return 'No hotspot sales in this period';
        }

        $desc = "{$percentage}% of KSH " . number_format($sales) . " = KSH " . number_format($commission, 2);
        
        if ($commission < self::HOTSPOT_MINIMUM) {
            $desc .= " (Minimum KSH " . number_format(self::HOTSPOT_MINIMUM) . " applied)";
        }

        return $desc;
    }

    /**
     * Generate invoices for all companies (to be run by scheduler)
     */
    public function generateAllInvoices()
    {
        $companies = User::where('type', 'company')
            ->whereNotNull('plan')
            ->where('plan', '>', 0)
            ->get();

        $generated = 0;
        $errors = [];

        foreach ($companies as $company) {
            try {
                // Check if invoice already exists for this period
                $existingInvoice = PlanInvoice::where('company_id', $company->id)
                    ->where('billing_period_end', '>=', now()->subDays(self::BILLING_CYCLE_DAYS))
                    ->first();

                if (!$existingInvoice) {
                    $this->generateInvoice($company);
                    $generated++;
                }
            } catch (\Exception $e) {
                $errors[] = [
                    'company_id' => $company->id,
                    'error' => $e->getMessage()
                ];
                Log::error('Invoice generation failed', [
                    'company_id' => $company->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return [
            'generated' => $generated,
            'errors' => $errors
        ];
    }

    /**
     * Mark overdue invoices
     */
    public function markOverdueInvoices()
    {
        return PlanInvoice::where('status', 'pending')
            ->where('due_date', '<', now())
            ->update(['status' => 'overdue']);
    }

    /**
     * Get current bill estimate (without creating invoice)
     */
    public function getCurrentBillEstimate(User $company, Plan $plan = null)
    {
        if (!$plan) {
            $plan = Plan::find($company->plan);
        }

        if (!$plan) {
            return null;
        }

        $creatorId = $company->creatorId();
        $periodStart = now()->subDays(self::BILLING_CYCLE_DAYS);
        $periodEnd = now();

        if ($plan->pricing_type === 'fixed') {
            return [
                'type' => 'fixed',
                'fixed_amount' => $plan->price,
                'total' => $plan->price,
                'breakdown' => [
                    'fixed' => [
                        'description' => 'Fixed Monthly Fee',
                        'amount' => $plan->price
                    ]
                ]
            ];
        }

        // Hybrid pricing
        $pppoeCount = $this->getActivePPPoECount($creatorId);
        $pppoeAmount = $this->calculatePPPoEAmount($plan, $pppoeCount);

        $hotspotSales = $this->getHotspotSales($creatorId, $periodStart, $periodEnd);
        $hotspotCommission = ($hotspotSales * $plan->hotspot_percentage) / 100;
        $hotspotAmount = $hotspotSales > 0 ? max($hotspotCommission, self::HOTSPOT_MINIMUM) : 0;

        $total = $pppoeAmount + $hotspotAmount;

        return [
            'type' => 'hybrid',
            'pppoe' => [
                'count' => $pppoeCount,
                'amount' => $pppoeAmount,
                'description' => $this->getPPPoECalculationDescription($plan, $pppoeCount)
            ],
            'hotspot' => [
                'sales' => $hotspotSales,
                'percentage' => $plan->hotspot_percentage,
                'commission' => $hotspotCommission,
                'minimum' => self::HOTSPOT_MINIMUM,
                'minimum_applied' => $hotspotSales > 0 && $hotspotCommission < self::HOTSPOT_MINIMUM,
                'amount' => $hotspotAmount,
                'description' => $this->getHotspotDescription($hotspotSales, $plan->hotspot_percentage, $hotspotCommission, $hotspotAmount)
            ],
            'total' => $total,
            'period' => [
                'start' => $periodStart->format('M d, Y'),
                'end' => $periodEnd->format('M d, Y'),
                'days' => self::BILLING_CYCLE_DAYS
            ]
        ];
    }
}