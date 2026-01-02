<?php
// app/Models/NetPointsBalance.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NetPointsBalance extends Model
{
    protected $table = 'netpoints_balances';
    
    protected $fillable = [
        'customer_id',
        'created_by',
        'available_points',
        'lifetime_earned',
        'lifetime_redeemed',
        'referral_count',
        'referral_points_earned',
        'referral_code',
        'referred_by',
    ];

    protected $casts = [
        'available_points' => 'integer',
        'lifetime_earned' => 'integer',
        'lifetime_redeemed' => 'integer',
        'referral_count' => 'integer',
        'referral_points_earned' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->referral_code)) {
                $model->referral_code = self::generateUniqueReferralCode();
            }
        });
    }

    public static function generateUniqueReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (self::where('referral_code', $code)->exists());
        
        return $code;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function referrer()
    {
        return $this->belongsTo(Customer::class, 'referred_by');
    }

    public function transactions()
    {
        return $this->hasMany(NetPointsTransaction::class, 'customer_id', 'customer_id');
    }
}