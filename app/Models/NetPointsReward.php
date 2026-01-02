<?php
// app/Models/NetPointsReward.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetPointsReward extends Model
{
    protected $table = 'netpoints_rewards';
    
    protected $fillable = [
        'created_by',
        'name',
        'description',
        'type',
        'points_required',
        'value',
        'time_unit',
        'data_amount_mb',
        'package_id',
        'is_active',
        'usage_limit',
        'times_redeemed',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'points_required' => 'integer',
        'value' => 'decimal:2',
        'data_amount_mb' => 'integer',
        'usage_limit' => 'integer',
        'times_redeemed' => 'integer',
        'sort_order' => 'integer',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isAvailable(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->usage_limit !== null && $this->times_redeemed >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * Get formatted value display
     */
    public function getFormattedValueAttribute(): string
    {
        return match($this->type) {
            'account_credit' => 'KES ' . number_format($this->value, 2),
            'time_extension' => $this->formatTimeValue(),
            'data_bonus' => $this->formatDataValue(),
            default => (string) $this->value,
        };
    }

    protected function formatTimeValue(): string
    {
        $minutes = (int) $this->value;
        
        if ($this->time_unit === 'hours' || $minutes >= 60) {
            $hours = floor($minutes / 60);
            $remainingMinutes = $minutes % 60;
            
            if ($remainingMinutes > 0) {
                return "{$hours} hr" . ($hours > 1 ? 's' : '') . " {$remainingMinutes} min";
            }
            return "{$hours} hour" . ($hours > 1 ? 's' : '');
        }
        
        if ($this->time_unit === 'days' || $minutes >= 1440) {
            $days = floor($minutes / 1440);
            return "{$days} day" . ($days > 1 ? 's' : '');
        }
        
        return "{$minutes} minute" . ($minutes > 1 ? 's' : '');
    }

    protected function formatDataValue(): string
    {
        $mb = $this->data_amount_mb ?? (int) $this->value;
        
        if ($mb >= 1024) {
            return round($mb / 1024, 2) . ' GB';
        }
        
        return "{$mb} MB";
    }
}