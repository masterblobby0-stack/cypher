<?php
// app/Models/RevenueAnalytics.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RevenueAnalytics extends Model
{
    protected $fillable = [
        'date',
        'period_type',
        'total_revenue',
        'pppoe_revenue',
        'hotspot_revenue',
        'total_transactions',
        'new_customers',
        'churned_customers',
        'active_customers',
        'arpu',
        'arr',
        'mrr',
        'package_breakdown',
        'site_breakdown',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'package_breakdown' => 'array',
        'site_breakdown' => 'array',
    ];
}