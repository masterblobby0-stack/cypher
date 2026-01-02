<?php
// app/Models/NetPointsPackageRule.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetPointsPackageRule extends Model
{
    protected $table = 'netpoints_package_rules';
    
    protected $fillable = [
        'package_id',
        'created_by',
        'is_active',
        'multiplier',
        'bonus_points',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'multiplier' => 'decimal:2',
        'bonus_points' => 'integer',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
}