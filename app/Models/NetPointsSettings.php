<?php
// app/Models/NetPointsSettings.php 

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class NetPointsSettings extends Model
{
    protected $table = 'netpoints_settings';
    
    protected $fillable = [
        'created_by',
        'is_enabled',
        'points_per_shilling',
        'points_expiry_days',
        'enable_purchase_points',
        'enable_referral_bonus',
        'enable_new_client_bonus',
        'enable_leaderboard',
        'enable_time_rewards',
        'enable_data_rewards',
        'enable_balance_rewards',
        'award_on_first_purchase',
        'award_on_renewal',
        'referral_bonus_points',
        'referee_bonus_points',
        'min_referrals_for_bonus',
        'new_client_bonus_points',
        'new_client_bonus_on_first_purchase',
        'leaderboard_period',
        'leaderboard_top_count',
        'leaderboard_show_prizes',
        'bonus_multiplier',
        'bonus_start_date',
        'bonus_end_date',
        'min_redemption_points',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'enable_purchase_points' => 'boolean',
        'enable_referral_bonus' => 'boolean',
        'enable_new_client_bonus' => 'boolean',
        'enable_leaderboard' => 'boolean',
        'enable_time_rewards' => 'boolean',
        'enable_data_rewards' => 'boolean',
        'enable_balance_rewards' => 'boolean',
        'award_on_first_purchase' => 'boolean',
        'award_on_renewal' => 'boolean',
        'new_client_bonus_on_first_purchase' => 'boolean',
        'leaderboard_show_prizes' => 'boolean',
        'points_per_shilling' => 'decimal:4',
        'bonus_multiplier' => 'decimal:2',
        'bonus_start_date' => 'datetime',
        'bonus_end_date' => 'datetime',
    ];

    public static function getSettings($createdBy)
    {
        return self::firstOrCreate(
            ['created_by' => $createdBy],
            [
                'is_enabled' => false,
                'points_per_shilling' => 1.0,
                'enable_purchase_points' => true,
                'enable_referral_bonus' => false,
                'enable_new_client_bonus' => false,
                'enable_leaderboard' => false,
                'enable_time_rewards' => true,
                'enable_data_rewards' => true,
                'enable_balance_rewards' => true,
                'award_on_first_purchase' => true,
                'award_on_renewal' => true,
                'referral_bonus_points' => 100,
                'referee_bonus_points' => 50,
                'new_client_bonus_points' => 50,
                'bonus_multiplier' => 1.0,
                'min_redemption_points' => 100,
            ]
        );
    }

    public function isPromoActive(): bool
    {
        if ($this->bonus_multiplier <= 1) {
            return false;
        }
        
        $now = Carbon::now();
        
        if ($this->bonus_start_date && $now->lt($this->bonus_start_date)) {
            return false;
        }
        
        if ($this->bonus_end_date && $now->gt($this->bonus_end_date)) {
            return false;
        }
        
        return true;
    }

    public function getCurrentMultiplier(): float
    {
        return $this->isPromoActive() ? (float) $this->bonus_multiplier : 1.0;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}