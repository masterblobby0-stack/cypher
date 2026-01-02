<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NoticeBoard extends Model
{
    use HasFactory;

    // No need for $table since notice_boards is the default for NoticeBoard model

    protected $fillable = [
        'title',
        'content',
        'type',
        'priority',
        'status',
        'version',
        'is_pinned',
        'is_dismissible',
        'show_on_dashboard',
        'superadmin_only',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'is_dismissible' => 'boolean',
        'show_on_dashboard' => 'boolean',
        'superadmin_only' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Get all notice types with their configurations
     */
    public static function getTypes(): array
    {
        return [
            'announcement' => [
                'label' => 'Announcement',
                'icon' => 'ri-megaphone-line',
                'bg' => 'bg-blue-100 dark:bg-blue-900/30',
                'text' => 'text-blue-600 dark:text-blue-400',
                'border' => 'border-l-blue-500',
            ],
            'changelog' => [
                'label' => 'Changelog',
                'icon' => 'ri-file-list-3-line',
                'bg' => 'bg-purple-100 dark:bg-purple-900/30',
                'text' => 'text-purple-600 dark:text-purple-400',
                'border' => 'border-l-purple-500',
            ],
            'bug_report' => [
                'label' => 'Bug Report',
                'icon' => 'ri-bug-line',
                'bg' => 'bg-red-100 dark:bg-red-900/30',
                'text' => 'text-red-600 dark:text-red-400',
                'border' => 'border-l-red-500',
            ],
            'resolved' => [
                'label' => 'Resolved',
                'icon' => 'ri-check-double-line',
                'bg' => 'bg-emerald-100 dark:bg-emerald-900/30',
                'text' => 'text-emerald-600 dark:text-emerald-400',
                'border' => 'border-l-emerald-500',
            ],
            'maintenance' => [
                'label' => 'Maintenance',
                'icon' => 'ri-tools-line',
                'bg' => 'bg-amber-100 dark:bg-amber-900/30',
                'text' => 'text-amber-600 dark:text-amber-400',
                'border' => 'border-l-amber-500',
            ],
            'feature' => [
                'label' => 'New Feature',
                'icon' => 'ri-sparkle-line',
                'bg' => 'bg-indigo-100 dark:bg-indigo-900/30',
                'text' => 'text-indigo-600 dark:text-indigo-400',
                'border' => 'border-l-indigo-500',
            ],
        ];
    }

    /**
     * Get all priority levels
     */
    public static function getPriorities(): array
    {
        return [
            'low' => [
                'label' => 'Low',
                'bg' => 'bg-slate-100 dark:bg-slate-900/30',
                'text' => 'text-slate-600 dark:text-slate-400',
            ],
            'medium' => [
                'label' => 'Medium',
                'bg' => 'bg-blue-100 dark:bg-blue-900/30',
                'text' => 'text-blue-600 dark:text-blue-400',
            ],
            'high' => [
                'label' => 'High',
                'bg' => 'bg-amber-100 dark:bg-amber-900/30',
                'text' => 'text-amber-600 dark:text-amber-400',
            ],
            'critical' => [
                'label' => 'Critical',
                'bg' => 'bg-red-100 dark:bg-red-900/30',
                'text' => 'text-red-600 dark:text-red-400',
            ],
        ];
    }

    /**
     * Get the type configuration attribute
     */
    public function getTypeConfigAttribute(): array
    {
        return self::getTypes()[$this->type] ?? [
            'label' => ucfirst($this->type),
            'icon' => 'ri-information-line',
            'bg' => 'bg-gray-100 dark:bg-gray-900/30',
            'text' => 'text-gray-600 dark:text-gray-400',
            'border' => 'border-l-gray-500',
        ];
    }

    /**
     * Get the priority configuration attribute
     */
    public function getPriorityConfigAttribute(): array
    {
        return self::getPriorities()[$this->priority] ?? [
            'label' => ucfirst($this->priority),
            'bg' => 'bg-gray-100',
            'text' => 'text-gray-600',
        ];
    }

    /**
     * Scope for active notices
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for currently active notices (within date range)
     * Handles 0000-00-00 dates as NULL
     */
    public function scopeCurrentlyActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('start_date')
                ->orWhere('start_date', '<=', now())
                ->orWhere('start_date', '0000-00-00')
                ->orWhere('start_date', '0000-00-00 00:00:00');
        })->where(function ($q) {
            $q->whereNull('end_date')
                ->orWhere('end_date', '>=', now())
                ->orWhere('end_date', '0000-00-00')
                ->orWhere('end_date', '0000-00-00 00:00:00');
        });
    }

    /**
     * Scope for notices visible to a user
     */
    public function scopeForUser($query, $user)
    {
        if (!$user || $user->type !== 'super admin') {
            $query->where('superadmin_only', false);
        }
        return $query;
    }

    /**
     * Users who dismissed this notice
     */
    public function dismissedBy()
    {
        return $this->belongsToMany(\App\Models\User::class, 'notice_board_dismissals', 'notice_board_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Dismiss this notice for a specific user
     */
    public function dismissFor($userId)
    {
        if (\Schema::hasTable('notice_board_dismissals')) {
            if (!$this->dismissedBy()->where('user_id', $userId)->exists()) {
                $this->dismissedBy()->attach($userId);
            }
        }
    }

    /**
     * Check if dismissed by a user
     */
    public function isDismissedBy($userId): bool
    {
        if (!\Schema::hasTable('notice_board_dismissals')) {
            return false;
        }
        return $this->dismissedBy()->where('user_id', $userId)->exists();
    }

    /**
     * Created by user
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}