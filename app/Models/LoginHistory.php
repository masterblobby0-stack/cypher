<?php
// app/Models/LoginHistory.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'email',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'platform',
        'country',
        'city',
        'status',
        'failure_reason',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'success', 'google' => 'emerald',
            'logout' => 'slate',
            'failed' => 'red',
            'blocked', 'locked' => 'amber',
            default => 'slate',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'success' => 'Login Success',
            'google' => 'Google Login',
            'logout' => 'Logged Out',
            'failed' => 'Failed',
            'blocked' => 'Blocked',
            'locked' => 'Account Locked',
            default => ucfirst($this->status),
        };
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeFailed($query)
    {
        return $query->whereIn('status', ['failed', 'blocked', 'locked']);
    }
}