<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OffPeakPackageRule extends Model
{
    protected $table = 'off_peak_package_rules';

    protected $fillable = [
        'package_id',
        'created_by',
        'is_enabled',
        'boost_type',
        'custom_multiplier',
        'off_peak_down_speed',
        'off_peak_down_unit',
        'off_peak_up_speed',
        'off_peak_up_unit',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}