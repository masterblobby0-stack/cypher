<?php
// app/Models/NetPointsRedemption.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NetPointsRedemption extends Model
{
    protected $table = 'netpoints_redemptions';
    
    protected $fillable = [
        'customer_id',
        'reward_id',
        'created_by',
        'points_used',
        'status',
        'redemption_code',
        'reward_details',
        'used_at',
        'notes',
    ];

    protected $casts = [
        'points_used' => 'integer',
        'reward_details' => 'array',
        'used_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->redemption_code)) {
                $model->redemption_code = 'RDM-' . strtoupper(Str::random(12));
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function reward()
    {
        return $this->belongsTo(NetPointsReward::class, 'reward_id');
    }
}