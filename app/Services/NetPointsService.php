<?php
// app/Services/NetPointsService.php

namespace App\Services;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Bandwidth;
use App\Models\NetPointsSettings;
use App\Models\NetPointsBalance;
use App\Models\NetPointsTransaction;
use App\Models\NetPointsPackageRule;
use App\Models\NetPointsReward;
use App\Models\NetPointsRedemption;
use App\Models\NetPointsLeaderboardPrize;
use App\Helpers\CustomHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NetPointsService
{
    /**
     * Award points to customer for a purchase
     */
    public function awardPointsForPurchase(Customer $customer, Package $package, float $amountPaid, string $referenceType = 'package_purchase', $referenceId = null)
    {
        $settings = NetPointsSettings::getSettings($customer->created_by);
        
        if (!$settings->is_enabled || !$settings->enable_purchase_points) {
            return null;
        }

   if ($referenceId) {
        $existingTransaction = NetPointsTransaction::where('customer_id', $customer->id)
            ->where('created_by', $customer->created_by)
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('type', 'earned')
            ->exists();

        if ($existingTransaction) {
            Log::info("NetPoints: Duplicate award prevented for customer {$customer->id}, ref: {$referenceId}");
            return null;
        }
    }


        // Check if NetPoints is enabled for this package
        $packageRule = NetPointsPackageRule::where('package_id', $package->id)
            ->where('created_by', $customer->created_by)
            ->first();

        if ($packageRule && !$packageRule->is_active) {
            return null; // NetPoints disabled for this package
        }

        // Check if it's first purchase
        $isFirstPurchase = !NetPointsTransaction::where('customer_id', $customer->id)
            ->where('created_by', $customer->created_by)
            ->where('reference_type', 'package_purchase')
            ->exists();

        if (!$isFirstPurchase && !$settings->award_on_renewal) {
            return null;
        }

        if ($isFirstPurchase && !$settings->award_on_first_purchase) {
            return null;
        }

        // Calculate base points
        $basePoints = (int) floor($amountPaid * $settings->points_per_shilling);

        // Apply package-specific rules
        if ($packageRule) {
            $basePoints = (int) floor($basePoints * $packageRule->multiplier);
            $basePoints += $packageRule->bonus_points;
        }

        // Apply promo multiplier
        $basePoints = (int) floor($basePoints * $settings->getCurrentMultiplier());

        // Award new client bonus if first time and enabled
        if ($isFirstPurchase && $settings->enable_new_client_bonus && $settings->new_client_bonus_on_first_purchase) {
            $this->awardNewClientBonus($customer);
        }

        // Award purchase points
        $transaction = $this->addTransaction(
            $customer,
            'earned',
            $basePoints,
            "Earned points for purchasing {$package->name_plan}",
            $referenceType,
            $referenceId,
            $settings->points_expiry_days
        );

        // Process referral bonus if customer was referred
        if ($isFirstPurchase) {
            $this->processReferralBonus($customer, $settings);
        }

        return $transaction;
    }

    /**
     * Award new client bonus
     */
    public function awardNewClientBonus(Customer $customer)
    {
        $settings = NetPointsSettings::getSettings($customer->created_by);
        
        if (!$settings->is_enabled || !$settings->enable_new_client_bonus) {
            return null;
        }

        if ($settings->new_client_bonus_points <= 0) {
            return null;
        }

        // Check if bonus already awarded
        $alreadyAwarded = NetPointsTransaction::where('customer_id', $customer->id)
            ->where('created_by', $customer->created_by)
            ->where('type', 'new_client')
            ->exists();

        if ($alreadyAwarded) {
            return null;
        }

        return $this->addTransaction(
            $customer,
            'new_client',
            $settings->new_client_bonus_points,
            'Welcome bonus for joining!',
            'new_client_bonus',
            null,
            $settings->points_expiry_days
        );
    }

    /**
     * Process referral bonus when new customer makes first purchase
     */
    protected function processReferralBonus(Customer $customer, NetPointsSettings $settings)
    {
        if (!$settings->enable_referral_bonus) {
            return;
        }

        $balance = $this->getOrCreateBalance($customer);
        
        if (!$balance->referred_by) {
            return;
        }

        $referrer = Customer::find($balance->referred_by);
        if (!$referrer) {
            return;
        }

        // Award points to referrer
        if ($settings->referral_bonus_points > 0) {
            $this->addTransaction(
                $referrer,
                'referral',
                $settings->referral_bonus_points,
                "Referral bonus: {$customer->fullname} made their first purchase",
                'referral_bonus',
                $customer->id,
                $settings->points_expiry_days
            );

            // Update referrer's balance stats
            $referrerBalance = $this->getOrCreateBalance($referrer);
            $referrerBalance->increment('referral_count');
            $referrerBalance->increment('referral_points_earned', $settings->referral_bonus_points);
        }

        // Award bonus to referee (the new customer)
        if ($settings->referee_bonus_points > 0) {
            $this->addTransaction(
                $customer,
                'referral',
                $settings->referee_bonus_points,
                "Referral welcome bonus from {$referrer->fullname}",
                'referee_bonus',
                $referrer->id,
                $settings->points_expiry_days
            );
        }
    }

    /**
     * Apply referral code to customer
     */
    public function applyReferralCode(Customer $customer, string $referralCode)
    {
        $settings = NetPointsSettings::getSettings($customer->created_by);
        
        if (!$settings->is_enabled || !$settings->enable_referral_bonus) {
            return ['success' => false, 'message' => 'Referral program is not available'];
        }

        $balance = $this->getOrCreateBalance($customer);

        // Check if customer already has a referrer
        if ($balance->referred_by) {
            return ['success' => false, 'message' => 'You have already been referred by someone'];
        }

        // Find referrer by code
        $referrerBalance = NetPointsBalance::where('referral_code', strtoupper($referralCode))
            ->where('created_by', $customer->created_by)
            ->first();

        if (!$referrerBalance) {
            return ['success' => false, 'message' => 'Invalid referral code'];
        }

        // Can't refer yourself
        if ($referrerBalance->customer_id === $customer->id) {
            return ['success' => false, 'message' => 'You cannot use your own referral code'];
        }

        // Apply referral
        $balance->referred_by = $referrerBalance->customer_id;
        $balance->save();

        return ['success' => true, 'message' => 'Referral code applied successfully!'];
    }

    /**
     * Award bonus points manually
     */
    public function awardBonusPoints(Customer $customer, int $points, string $description, string $referenceType = 'manual', $referenceId = null)
    {
        $settings = NetPointsSettings::getSettings($customer->created_by);
        
        if (!$settings->is_enabled) {
            return null;
        }

        return $this->addTransaction(
            $customer,
            'bonus',
            $points,
            $description,
            $referenceType,
            $referenceId,
            $settings->points_expiry_days
        );
    }

    /**
     * Redeem points for a reward
     */
    public function redeemPoints(Customer $customer, NetPointsReward $reward)
    {
        $settings = NetPointsSettings::getSettings($customer->created_by);
        
        if (!$settings->is_enabled) {
            return ['success' => false, 'message' => 'NetPoints is not enabled'];
        }

        // Check if reward type is enabled
        $typeEnabled = match($reward->type) {
            'account_credit' => $settings->enable_balance_rewards,
            'time_extension' => $settings->enable_time_rewards,
            'data_bonus' => $settings->enable_data_rewards,
            default => false,
        };

        if (!$typeEnabled) {
            return ['success' => false, 'message' => 'This reward type is currently not available'];
        }

        $balance = $this->getOrCreateBalance($customer);

        if ($balance->available_points < $reward->points_required) {
            return [
                'success' => false, 
                'message' => 'Insufficient points. You have ' . number_format($balance->available_points) . ' points but need ' . number_format($reward->points_required)
            ];
        }

        if (!$reward->isAvailable()) {
            return ['success' => false, 'message' => 'This reward is no longer available'];
        }

        if ($reward->points_required < $settings->min_redemption_points) {
            return ['success' => false, 'message' => "Minimum {$settings->min_redemption_points} points required for redemption"];
        }

        DB::beginTransaction();
        try {
            // Create redemption record
            $redemption = NetPointsRedemption::create([
                'customer_id' => $customer->id,
                'reward_id' => $reward->id,
                'created_by' => $customer->created_by,
                'points_used' => $reward->points_required,
                'status' => 'pending',
                'reward_details' => [
                    'name' => $reward->name,
                    'type' => $reward->type,
                    'value' => $reward->value,
                    'time_unit' => $reward->time_unit,
                    'data_amount_mb' => $reward->data_amount_mb,
                ],
            ]);

            // Deduct points
            $this->addTransaction(
                $customer,
                'redeemed',
                -$reward->points_required,
                "Redeemed: {$reward->name}",
                'redemption',
                $redemption->id
            );

            // Update reward usage count
            $reward->increment('times_redeemed');

            // Apply the reward based on type
            $applyResult = $this->applyReward($customer, $reward, $redemption);

            if (!$applyResult['success']) {
                DB::rollBack();
                return $applyResult;
            }

            DB::commit();

            return [
                'success' => true,
                'message' => $applyResult['message'] ?? 'Points redeemed successfully!',
                'redemption' => $redemption,
                'details' => $applyResult['details'] ?? null,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('NetPoints redemption failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Redemption failed: ' . $e->getMessage()];
        }
    }

    /**
     * Apply the reward to customer account
     */
    protected function applyReward(Customer $customer, NetPointsReward $reward, NetPointsRedemption $redemption)
    {
        return match($reward->type) {
            'account_credit' => $this->applyAccountCredit($customer, $reward, $redemption),
            'time_extension' => $this->applyTimeExtension($customer, $reward, $redemption),
            'data_bonus' => $this->applyDataBonus($customer, $reward, $redemption),
            default => ['success' => false, 'message' => 'Unknown reward type'],
        };
    }

    /**
     * Apply account credit reward (Points to KES)
     */
    protected function applyAccountCredit(Customer $customer, NetPointsReward $reward, NetPointsRedemption $redemption)
    {
        $creditAmount = $reward->value;
        
        // Add to customer balance
        $customer->balance += $creditAmount;
        $customer->save();

        // Mark redemption as completed
        $redemption->status = 'completed';
        $redemption->used_at = now();
        $redemption->save();

        Log::info("NetPoints: Applied KES {$creditAmount} credit to customer {$customer->id}");

        return [
            'success' => true,
            'message' => "KES " . number_format($creditAmount, 2) . " has been added to your account balance!",
            'details' => [
                'type' => 'account_credit',
                'amount' => $creditAmount,
                'new_balance' => $customer->balance,
            ]
        ];
    }

    /**
     * Apply time extension reward (Points to Time/Minutes)
     */
    protected function applyTimeExtension(Customer $customer, NetPointsReward $reward, NetPointsRedemption $redemption)
    {
        // Value is stored in minutes
        $minutesToExtend = (int) $reward->value;
        $secondsToAdd = $minutesToExtend * 60;

        $currentExpiry = $customer->expiry ? Carbon::parse($customer->expiry) : Carbon::now();
        
        // If already expired, start from now
        if ($currentExpiry->isPast()) {
            $currentExpiry = Carbon::now();
        }

        $newExpiry = $currentExpiry->copy()->addSeconds($secondsToAdd);
        
        $customer->expiry = $newExpiry;
        $customer->status = 'on';
        $customer->save();

        // Update RADIUS
        CustomHelper::editExpiry($customer->id);

        $redemption->status = 'completed';
        $redemption->used_at = now();
        $redemption->save();

        // Format the extension nicely
        $extensionText = $this->formatMinutes($minutesToExtend);

        Log::info("NetPoints: Extended expiry by {$minutesToExtend} minutes for customer {$customer->id}, new expiry: {$newExpiry}");

        return [
            'success' => true,
            'message' => "Your subscription has been extended by {$extensionText}!",
            'details' => [
                'type' => 'time_extension',
                'minutes_extended' => $minutesToExtend,
                'new_expiry' => $newExpiry->format('Y-m-d H:i:s'),
            ]
        ];
    }

    /**
     * Apply data bonus reward (Points to Data/MBs)
     */
    protected function applyDataBonus(Customer $customer, NetPointsReward $reward, NetPointsRedemption $redemption)
    {
        $dataMB = $reward->data_amount_mb ?? (int) $reward->value;
        
        // For ISPs that track data usage, you would add to their data allowance
        // For now, we'll convert to account credit based on a standard rate
        // Or you can implement actual data tracking
        
        // Option 1: Add to customer's data_bonus field if you have one
        // $customer->data_bonus_mb = ($customer->data_bonus_mb ?? 0) + $dataMB;
        // $customer->save();
        
        // Option 2: Convert to credit (fallback)
        // Assuming 1 MB = KES 0.10 (adjust based on your rates)
        $dataValue = $reward->value; // Use the value field as KES equivalent
        $customer->balance += $dataValue;
        $customer->save();

        $redemption->status = 'completed';
        $redemption->used_at = now();
        $redemption->save();

        // Format data amount nicely
        $dataText = $this->formatDataSize($dataMB);

        Log::info("NetPoints: Applied {$dataText} data bonus to customer {$customer->id}");

        return [
            'success' => true,
            'message' => "{$dataText} data bonus has been added to your account! (Equivalent to KES " . number_format($dataValue, 2) . " credit)",
            'details' => [
                'type' => 'data_bonus',
                'data_mb' => $dataMB,
                'data_text' => $dataText,
                'credit_value' => $dataValue,
            ]
        ];
    }

    /**
     * Format minutes to human readable string
     */
    protected function formatMinutes(int $minutes): string
    {
        if ($minutes >= 1440) { // 24 hours
            $days = floor($minutes / 1440);
            $remainingMinutes = $minutes % 1440;
            $hours = floor($remainingMinutes / 60);
            
            $text = $days . ' day' . ($days > 1 ? 's' : '');
            if ($hours > 0) {
                $text .= ' ' . $hours . ' hour' . ($hours > 1 ? 's' : '');
            }
            return $text;
        }
        
        if ($minutes >= 60) {
            $hours = floor($minutes / 60);
            $remainingMinutes = $minutes % 60;
            
            $text = $hours . ' hour' . ($hours > 1 ? 's' : '');
            if ($remainingMinutes > 0) {
                $text .= ' ' . $remainingMinutes . ' minute' . ($remainingMinutes > 1 ? 's' : '');
            }
            return $text;
        }
        
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '');
    }

    /**
     * Format data size to human readable string
     */
    protected function formatDataSize(int $mb): string
    {
        if ($mb >= 1024) {
            return round($mb / 1024, 2) . ' GB';
        }
        return $mb . ' MB';
    }

    /**
     * Add a transaction and update balance
     */
    protected function addTransaction(Customer $customer, string $type, int $points, string $description, string $referenceType = null, $referenceId = null, $expiryDays = null)
    {
        $balance = $this->getOrCreateBalance($customer);
        
        $newBalance = $balance->available_points + $points;

        $transaction = NetPointsTransaction::create([
            'customer_id' => $customer->id,
            'created_by' => $customer->created_by,
            'type' => $type,
            'points' => $points,
            'balance_after' => $newBalance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'expires_at' => $expiryDays ? now()->addDays($expiryDays) : null,
        ]);

        // Update balance
        $balance->available_points = $newBalance;
        
        if ($points > 0 && in_array($type, ['earned', 'bonus', 'referral', 'new_client'])) {
            $balance->lifetime_earned += $points;
        } elseif ($points < 0 && $type === 'redeemed') {
            $balance->lifetime_redeemed += abs($points);
        }
        
        $balance->save();

        return $transaction;
    }

    /**
     * Get or create balance for customer
     */
    public function getOrCreateBalance(Customer $customer)
    {
        return NetPointsBalance::firstOrCreate(
            [
                'customer_id' => $customer->id,
                'created_by' => $customer->created_by,
            ],
            [
                'available_points' => 0,
                'lifetime_earned' => 0,
                'lifetime_redeemed' => 0,
                'referral_count' => 0,
                'referral_points_earned' => 0,
            ]
        );
    }

    /**
     * Get customer points summary
     */
    public function getCustomerSummary(Customer $customer)
    {
        $balance = $this->getOrCreateBalance($customer);
        $settings = NetPointsSettings::getSettings($customer->created_by);

        return [
            'available_points' => $balance->available_points,
            'lifetime_earned' => $balance->lifetime_earned,
            'lifetime_redeemed' => $balance->lifetime_redeemed,
            'referral_code' => $balance->referral_code,
            'referral_count' => $balance->referral_count,
            'referral_points_earned' => $balance->referral_points_earned,
            'promo_active' => $settings->isPromoActive(),
            'current_multiplier' => $settings->getCurrentMultiplier(),
            'features_enabled' => [
                'referral' => $settings->enable_referral_bonus,
                'leaderboard' => $settings->enable_leaderboard,
                'time_rewards' => $settings->enable_time_rewards,
                'data_rewards' => $settings->enable_data_rewards,
                'balance_rewards' => $settings->enable_balance_rewards,
            ],
        ];
    }

    /**
     * Get leaderboard data
     */
    public function getLeaderboard($createdBy, $limit = null)
    {
        $settings = NetPointsSettings::getSettings($createdBy);
        
        if (!$settings->enable_leaderboard) {
            return collect();
        }

        $limit = $limit ?? $settings->leaderboard_top_count;

        $query = NetPointsBalance::where('created_by', $createdBy)
            ->with('customer:id,fullname,username,account')
            ->orderBy('lifetime_earned', 'desc');

        // Filter by period
        if ($settings->leaderboard_period !== 'all_time') {
            $startDate = match($settings->leaderboard_period) {
                'weekly' => Carbon::now()->startOfWeek(),
                'monthly' => Carbon::now()->startOfMonth(),
                default => null,
            };

            if ($startDate) {
                // Get points earned in the period
                $query = NetPointsBalance::where('netpoints_balances.created_by', $createdBy)
                    ->with('customer:id,fullname,username,account')
                    ->select('netpoints_balances.*')
                    ->selectRaw('(SELECT COALESCE(SUM(points), 0) FROM netpoints_transactions 
                        WHERE netpoints_transactions.customer_id = netpoints_balances.customer_id 
                        AND netpoints_transactions.type IN ("earned", "bonus", "referral", "new_client")
                        AND netpoints_transactions.created_at >= ?) as period_points', [$startDate])
                    ->orderBy('period_points', 'desc');
            }
        }

        return $query->limit($limit)->get();
    }

    /**
     * Get leaderboard prizes
     */
    public function getLeaderboardPrizes($createdBy)
    {
        return NetPointsLeaderboardPrize::where('created_by', $createdBy)
            ->where('is_active', true)
            ->orderBy('position')
            ->get();
    }

    /**
     * Calculate points preview for a package
     */
    public function calculatePointsPreview(Package $package, $createdBy)
    {
        $settings = NetPointsSettings::getSettings($createdBy);
        
        if (!$settings->is_enabled || !$settings->enable_purchase_points) {
            return 0;
        }

        // Check if NetPoints is enabled for this package
        $packageRule = NetPointsPackageRule::where('package_id', $package->id)
            ->where('created_by', $createdBy)
            ->first();

        if ($packageRule && !$packageRule->is_active) {
            return 0;
        }

        $basePoints = (int) floor($package->price * $settings->points_per_shilling);

        if ($packageRule) {
            $basePoints = (int) floor($basePoints * $packageRule->multiplier);
            $basePoints += $packageRule->bonus_points;
        }

        $basePoints = (int) floor($basePoints * $settings->getCurrentMultiplier());

        return $basePoints;
    }

    /**
     * Expire old points
     */
    public function expirePoints()
    {
        $expiredTransactions = NetPointsTransaction::where('type', 'earned')
            ->where('expires_at', '<', now())
            ->where('points', '>', 0)
            ->get();

        foreach ($expiredTransactions as $transaction) {
            $customer = Customer::find($transaction->customer_id);
            if (!$customer) continue;

            $balance = $this->getOrCreateBalance($customer);
            
            // Only expire if there are available points
            $pointsToExpire = min($transaction->points, $balance->available_points);
            
            if ($pointsToExpire > 0) {
                $this->addTransaction(
                    $customer,
                    'expired',
                    -$pointsToExpire,
                    'Points expired',
                    'expiry',
                    $transaction->id
                );
            }

            // Mark original transaction as processed
            $transaction->expires_at = null;
            $transaction->save();
        }
    }

    /**
     * Get available rewards for customer
     */
    public function getAvailableRewards($createdBy, Customer $customer = null)
    {
        $settings = NetPointsSettings::getSettings($createdBy);
        
        $query = NetPointsReward::where('created_by', $createdBy)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('points_required');

        // Filter by enabled reward types
        $enabledTypes = [];
        if ($settings->enable_balance_rewards) $enabledTypes[] = 'account_credit';
        if ($settings->enable_time_rewards) $enabledTypes[] = 'time_extension';
        if ($settings->enable_data_rewards) $enabledTypes[] = 'data_bonus';

        $query->whereIn('type', $enabledTypes);

        $rewards = $query->get();

        // Add affordability info if customer provided
        if ($customer) {
            $balance = $this->getOrCreateBalance($customer);
            $rewards->each(function ($reward) use ($balance) {
                $reward->can_afford = $balance->available_points >= $reward->points_required;
                $reward->points_needed = max(0, $reward->points_required - $balance->available_points);
            });
        }

        return $rewards;
    }
}