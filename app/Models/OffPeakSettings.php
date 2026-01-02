<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OffPeakSettings extends Model
{
    protected $table = 'off_peak_settings';

    protected $fillable = [
        'created_by',
        'is_enabled',
        'start_time',
        'end_time',
        'boost_type',
        'custom_multiplier',
        'days_active',
        'apply_to_all_packages',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'apply_to_all_packages' => 'boolean',
        'days_active' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getSettings($userId)
    {
        return self::where('created_by', $userId)->first();
    }

    /**
     * Check if current time is within off-peak hours 
     */
    public function isOffPeakNow(): bool
    {
        if (!$this->is_enabled) {
            return false;
        }

        $now = now();
        $currentTime = $now->format('H:i:s');
        $currentDay = strtolower($now->format('l'));

        // Check if today is an active day (empty means all days)
        if (!empty($this->days_active) && !in_array($currentDay, $this->days_active)) {
            return false;
        }

        $start = $this->start_time;
        $end = $this->end_time;

        // Handle overnight ranges (e.g., 22:00 to 06:00)
        if ($start > $end) {
            return $currentTime >= $start || $currentTime <= $end;
        }

        return $currentTime >= $start && $currentTime <= $end;
    }
}