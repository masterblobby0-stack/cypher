<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSession extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'user_sessions';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'device_type',
        'device_name',
        'browser',
        'browser_version',
        'platform',
        'platform_version',
        'country',
        'city',
        'is_current',
        'last_activity_at',
        'login_at',
        'logout_at',
        'revoked_by',
        'revoke_reason',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_current' => 'boolean',
        'last_activity_at' => 'datetime',
        'login_at' => 'datetime',
        'logout_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who revoked this session.
     */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    /**
     * Scope for active sessions.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('logout_at');
    }

    /**
     * Scope for recently active sessions (last 24 hours).
     */
    public function scopeRecentlyActive($query)
    {
        return $query->active()
            ->where('last_activity_at', '>', now()->subHours(24));
    }

    /**
     * Check if session is currently active (last 15 minutes).
     */
    public function isOnline(): bool
    {
        return $this->last_activity_at && 
               $this->last_activity_at->gt(now()->subMinutes(15)) &&
               is_null($this->logout_at);
    }
}