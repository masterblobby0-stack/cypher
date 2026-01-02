<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterTask extends Model
{
    protected $fillable = [
        'router_id',
        'type',
        'data',
        'status',
        'priority',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'data' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Task types
     */
    const TYPE_FULL_SETUP = 'full_setup';
    const TYPE_SETUP_BRIDGE = 'setup_bridge';
    const TYPE_SETUP_PPPOE = 'setup_pppoe';
    const TYPE_SETUP_HOTSPOT = 'setup_hotspot';
    const TYPE_SETUP_RADIUS = 'setup_radius';
    const TYPE_SETUP_FIREWALL = 'setup_firewall';
    const TYPE_SETUP_EXPIRY_REDIRECT = 'setup_expiry_redirect';
    const TYPE_UPDATE_HOTSPOT_PAGES = 'update_hotspot_pages';
    const TYPE_CUSTOM = 'custom';

    /**
     * Task statuses
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * Get the router that owns the task
     */
    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    /**
     * Scope for pending tasks
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope for processing tasks
     */
    public function scopeProcessing($query)
    {
        return $query->where('status', self::STATUS_PROCESSING);
    }

    /**
     * Scope for completed tasks
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope for failed tasks
     */
    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Mark task as processing
     */
    public function markAsProcessing(): bool
    {
        return $this->update([
            'status' => self::STATUS_PROCESSING,
            'started_at' => now(),
        ]);
    }

    /**
     * Mark task as completed
     */
    public function markAsCompleted(): bool
    {
        return $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark task as failed
     */
    public function markAsFailed(string $errorMessage = null): bool
    {
        return $this->update([
            'status' => self::STATUS_FAILED,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    /**
     * Check if task is pending
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if task is processing
     */
    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    /**
     * Check if task is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Check if task failed
     */
    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Get human-readable type name
     */
    public function getTypeNameAttribute(): string
    {
        return match($this->type) {
            self::TYPE_FULL_SETUP => 'Full Setup',
            self::TYPE_SETUP_BRIDGE => 'Bridge Setup',
            self::TYPE_SETUP_PPPOE => 'PPPoE Setup',
            self::TYPE_SETUP_HOTSPOT => 'Hotspot Setup',
            self::TYPE_SETUP_RADIUS => 'RADIUS Setup',
            self::TYPE_SETUP_FIREWALL => 'Firewall Setup',
            self::TYPE_SETUP_EXPIRY_REDIRECT => 'Expiry Redirect Setup',
            self::TYPE_UPDATE_HOTSPOT_PAGES => 'Update Hotspot Pages',
            self::TYPE_CUSTOM => 'Custom Task',
            default => ucwords(str_replace('_', ' ', $this->type)),
        };
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            self::STATUS_PENDING => 'yellow',
            self::STATUS_PROCESSING => 'blue',
            self::STATUS_COMPLETED => 'green',
            self::STATUS_FAILED => 'red',
            default => 'gray',
        };
    }
}
