<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'pricing_type',
        'hotspot_percentage',
        'pppoe_rate_tier1',
        'pppoe_rate_tier2',
        'pppoe_rate_tier3',
        'pppoe_tier1_limit',
        'pppoe_tier2_limit',
        'duration',
        'max_customers',
        'trial_days',
        'initial_fee',
        'max_unpaid_invoices',
        'grace_period_days',
        'is_disable',
        'created_by'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'initial_fee' => 'decimal:2',
        'hotspot_percentage' => 'decimal:2',
        'pppoe_rate_tier1' => 'decimal:2',
        'pppoe_rate_tier2' => 'decimal:2',
        'pppoe_rate_tier3' => 'decimal:2',
        'pppoe_tier1_limit' => 'integer',
        'pppoe_tier2_limit' => 'integer',
        'max_customers' => 'integer',
        'trial_days' => 'integer',
        'max_unpaid_invoices' => 'integer',
        'grace_period_days' => 'integer',
        'is_disable' => 'boolean',
    ];

    public static $arrDuration = [
        'Lifetime' => 'Lifetime',
        'Customer' => 'Per Customer',
        'Month' => 'Per Month',
        'Year' => 'Per Year',
    ];

    /**
     * Two pricing types only:
     * - fixed: Traditional flat monthly price
     * - hybrid: PPPoE per client (tiered) + Hotspot percentage commission
     */
    public static $pricingTypes = [
        'fixed' => 'Fixed Price',
        'hybrid' => 'PPPoE Per Client + Hotspot Commission',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Get all companies subscribed to this plan
     */
    public function companies()
    {
        return $this->hasMany(User::class, 'plan', 'id');
    }

    /**
     * Get only active companies on this plan
     */
    public function activeCompanies()
    {
        return $this->hasMany(User::class, 'plan', 'id')
            ->where('type', 'company')
            ->where('company_status', 'active');
    }

    /**
     * Get companies on trial for this plan
     */
    public function trialCompanies()
    {
        return $this->hasMany(User::class, 'plan', 'id')
            ->where('type', 'company')
            ->where('company_status', 'trial');
    }

    /**
     * Get all invoices for this plan
     */
    public function invoices()
    {
        return $this->hasMany(PlanInvoice::class, 'plan_id');
    }

    /**
     * Get the creator of this plan
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Static Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Get plan by ID
     */
    public static function getPlan($planId)
    {
        return self::find($planId);
    }

    /**
     * Get total number of plans
     */
    public static function total_plan()
    {
        return self::count();
    }

    /**
     * Get total active plans
     */
    public static function total_active_plan()
    {
        return self::where('is_disable', 1)->count();
    }

    /**
     * Get default plan (usually the first/free plan)
     */
    public static function getDefaultPlan()
    {
        return self::where('is_disable', 1)->orderBy('price', 'asc')->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Pricing Calculation Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate PPPoE pricing based on number of clients (FLAT RATE by tier)
     * All clients are charged at the rate of the tier they fall into
     * 
     * Example with tier1_limit=100, tier2_limit=500:
     * - 50 clients = 50 × tier1_rate (in tier 1)
     * - 150 clients = 150 × tier2_rate (in tier 2)
     * - 600 clients = 600 × tier3_rate (in tier 3)
     */
    public function calculatePPPoEPrice($clientCount)
    {
        if ($clientCount <= 0) {
            return [
                'cost' => 0,
                'rate' => 0,
                'tier' => 'None',
                'description' => 'No active clients'
            ];
        }

        $tier1Limit = $this->pppoe_tier1_limit ?? 100;
        $tier2Limit = $this->pppoe_tier2_limit ?? 500;
        $tier1Rate = $this->pppoe_rate_tier1 ?? 23;
        $tier2Rate = $this->pppoe_rate_tier2 ?? 20;
        $tier3Rate = $this->pppoe_rate_tier3 ?? 15;

        if ($clientCount <= $tier1Limit) {
            // Tier 1: 0 to tier1_limit
            $cost = $clientCount * $tier1Rate;
            return [
                'cost' => $cost,
                'rate' => $tier1Rate,
                'tier' => 'Tier 1',
                'description' => "{$clientCount} clients × KSH {$tier1Rate} (0-{$tier1Limit} range)"
            ];
        } elseif ($clientCount <= $tier2Limit) {
            // Tier 2: tier1_limit+1 to tier2_limit
            $cost = $clientCount * $tier2Rate;
            return [
                'cost' => $cost,
                'rate' => $tier2Rate,
                'tier' => 'Tier 2',
                'description' => "{$clientCount} clients × KSH {$tier2Rate} (" . ($tier1Limit + 1) . "-{$tier2Limit} range)"
            ];
        } else {
            // Tier 3: tier2_limit+1 and above
            $cost = $clientCount * $tier3Rate;
            return [
                'cost' => $cost,
                'rate' => $tier3Rate,
                'tier' => 'Tier 3',
                'description' => "{$clientCount} clients × KSH {$tier3Rate} ({$tier2Limit}+ range)"
            ];
        }
    }

    /**
     * Simple PPPoE cost calculation (returns just the cost)
     */
    public function getPPPoECost($clientCount)
    {
        $result = $this->calculatePPPoEPrice($clientCount);
        return $result['cost'];
    }

    /**
     * Calculate Hotspot commission based on sales amount
     * Minimum commission is KSH 500 if there are any sales
     */
    public function calculateHotspotCommission($salesAmount)
    {
        if ($salesAmount <= 0) {
            return [
                'cost' => 0,
                'percentage' => $this->hotspot_percentage ?? 0,
                'commission' => 0,
                'minimum_applied' => false,
                'description' => 'No hotspot sales'
            ];
        }

        $percentage = $this->hotspot_percentage ?? 0;
        $commission = ($salesAmount * $percentage) / 100;
        $minimum = 500;
        $finalCost = max($commission, $minimum);
        $minimumApplied = $commission < $minimum;

        return [
            'cost' => $finalCost,
            'percentage' => $percentage,
            'commission' => $commission,
            'minimum' => $minimum,
            'minimum_applied' => $minimumApplied,
            'sales' => $salesAmount,
            'description' => $minimumApplied 
                ? "Minimum KSH {$minimum} applied (calculated: KSH " . number_format($commission, 2) . ")"
                : "{$percentage}% of KSH " . number_format($salesAmount) . " = KSH " . number_format($commission, 2)
        ];
    }

    /**
     * Simple hotspot cost calculation (returns just the cost)
     */
    public function getHotspotCost($salesAmount)
    {
        $result = $this->calculateHotspotCommission($salesAmount);
        return $result['cost'];
    }

    /**
     * Calculate total bill for hybrid pricing
     */
    public function calculateHybridTotal($pppoeClientCount, $hotspotSales)
    {
        $pppoeResult = $this->calculatePPPoEPrice($pppoeClientCount);
        $hotspotResult = $this->calculateHotspotCommission($hotspotSales);

        return [
            'total' => $pppoeResult['cost'] + $hotspotResult['cost'],
            'pppoe' => $pppoeResult,
            'hotspot' => $hotspotResult,
        ];
    }

    /**
     * Calculate total monthly bill based on plan type
     */
    public function calculateMonthlyBill($pppoeClientCount = 0, $hotspotSales = 0)
    {
        if ($this->isFixed()) {
            return [
                'total' => $this->price,
                'type' => 'fixed',
                'breakdown' => [
                    'fixed' => [
                        'amount' => $this->price,
                        'description' => 'Fixed monthly subscription'
                    ]
                ]
            ];
        }

        // Hybrid pricing
        $result = $this->calculateHybridTotal($pppoeClientCount, $hotspotSales);
        $result['type'] = 'hybrid';
        $result['breakdown'] = [
            'pppoe' => $result['pppoe'],
            'hotspot' => $result['hotspot'],
        ];

        return $result;
    }

    /**
     * Calculate minimum monthly fee for hybrid plans
     * Used for initial invoice estimation
     */
    public function getMinimumMonthlyFee()
    {
        if ($this->isFixed()) {
            return $this->price;
        }

        // Minimum: tier1 rate for 1 client + hotspot minimum
        $pppoeMin = $this->pppoe_rate_tier1 ?? 0;
        $hotspotMin = 500;

        return max(1000, $pppoeMin + $hotspotMin);
    }

    /*
    |--------------------------------------------------------------------------
    | Display & Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Get pricing display string
     */
    public function getDisplayPrice($clientCount = 0, $salesAmount = 0)
    {
        if ($this->pricing_type === 'fixed') {
            return 'KSH ' . number_format($this->price);
        }

        // Hybrid pricing
        $parts = [];
        $parts[] = 'PPPoE: KSH ' . $this->pppoe_rate_tier1 . '/client';
        $parts[] = 'Hotspot: ' . $this->hotspot_percentage . '% commission';

        return implode(' + ', $parts);
    }

    /**
     * Get per-client rate based on current count
     */
    public function getPerClientRate($clientCount)
    {
        $tier1Limit = $this->pppoe_tier1_limit ?? 100;
        $tier2Limit = $this->pppoe_tier2_limit ?? 500;

        if ($clientCount <= $tier1Limit) {
            return $this->pppoe_rate_tier1 ?? 23;
        } elseif ($clientCount <= $tier2Limit) {
            return $this->pppoe_rate_tier2 ?? 20;
        }
        return $this->pppoe_rate_tier3 ?? 15;
    }

    /**
     * Get pricing type label
     */
    public function getPricingTypeLabel()
    {
        return self::$pricingTypes[$this->pricing_type] ?? 'Fixed Price';
    }

    /**
     * Check if plan uses hybrid pricing
     */
    public function isHybrid(): bool
    {
        return $this->pricing_type === 'hybrid';
    }

    /**
     * Check if plan uses fixed pricing
     */
    public function isFixed(): bool
    {
        return $this->pricing_type === 'fixed' || $this->pricing_type === null;
    }

    /**
     * Get PPPoE breakdown description
     */
    public function getPPPoEBreakdown($clientCount)
    {
        $result = $this->calculatePPPoEPrice($clientCount);
        return $result['description'];
    }

    /**
     * Get full pricing description
     */
    public function getPricingDescription(): string
    {
        if ($this->isFixed()) {
            return "KSH " . number_format($this->price, 2) . " per 30 days";
        }

        $tier1Limit = $this->pppoe_tier1_limit ?? 100;
        $tier2Limit = $this->pppoe_tier2_limit ?? 500;

        return "PPPoE: KSH {$this->pppoe_rate_tier1}/client (0-{$tier1Limit}), " .
               "KSH {$this->pppoe_rate_tier2}/client ({$tier1Limit}-{$tier2Limit})" .
               ($this->pppoe_rate_tier3 ? ", KSH {$this->pppoe_rate_tier3}/client ({$tier2Limit}+)" : "") .
               " + Hotspot: {$this->hotspot_percentage}% commission (min KSH 500)";
    }

    /**
     * Get trial period in days
     */
    public function getTrialDays(): int
    {
        return $this->trial_days ?? 7;
    }

    /**
     * Get initial setup fee
     */
    public function getInitialFee(): float
    {
        return $this->initial_fee ?? 0;
    }

    /**
     * Get max unpaid invoices before suspension
     */
    public function getMaxUnpaidInvoices(): int
    {
        return $this->max_unpaid_invoices ?? 3;
    }

    /**
     * Get grace period in days
     */
    public function getGracePeriodDays(): int
    {
        return $this->grace_period_days ?? 7;
    }

    /**
     * Check if plan has trial period
     */
    public function hasTrial(): bool
    {
        return ($this->trial_days ?? 0) > 0;
    }

    /**
     * Check if plan has initial setup fee
     */
    public function hasInitialFee(): bool
    {
        return ($this->initial_fee ?? 0) > 0;
    }

    /**
     * Get tier information for display
     */
    public function getTierInfo(): array
    {
        return [
            'tier1' => [
                'limit' => $this->pppoe_tier1_limit ?? 100,
                'rate' => $this->pppoe_rate_tier1 ?? 23,
                'range' => '0-' . ($this->pppoe_tier1_limit ?? 100),
            ],
            'tier2' => [
                'limit' => $this->pppoe_tier2_limit ?? 500,
                'rate' => $this->pppoe_rate_tier2 ?? 20,
                'range' => ($this->pppoe_tier1_limit ?? 100) . '-' . ($this->pppoe_tier2_limit ?? 500),
            ],
            'tier3' => [
                'limit' => null,
                'rate' => $this->pppoe_rate_tier3 ?? 15,
                'range' => ($this->pppoe_tier2_limit ?? 500) . '+',
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope to get only active/enabled plans
     */
    public function scopeActive($query)
    {
        return $query->where('is_disable', 1);
    }

    /**
     * Scope to get only disabled plans
     */
    public function scopeDisabled($query)
    {
        return $query->where('is_disable', 0);
    }

    /**
     * Scope to get fixed price plans
     */
    public function scopeFixed($query)
    {
        return $query->where('pricing_type', 'fixed');
    }

    /**
     * Scope to get hybrid plans
     */
    public function scopeHybrid($query)
    {
        return $query->where('pricing_type', 'hybrid');
    }

    /**
     * Scope to get plans with trial
     */
    public function scopeWithTrial($query)
    {
        return $query->where('trial_days', '>', 0);
    }
}