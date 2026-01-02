<?php
// app/Models/CustomerAnalytics.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerAnalytics extends Model
{
    protected $fillable = [
        'customer_id',
        'lifetime_value',
        'tenure_days',
        'total_payments',
        'late_payments',
        'support_tickets',
        'package_changes',
        'suspensions',
        'avg_payment_delay',
        'churn_probability',
        'risk_segment',
        'value_segment',
        'behavior_features',
        'last_calculated_at',
        'created_by',
    ];

    protected $casts = [
        'behavior_features' => 'array',
        'last_calculated_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}