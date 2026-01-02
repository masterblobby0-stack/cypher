<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CaptiveAd extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'content',
        'media_url',
        'link_url',
        'alert_type',
        'is_active',
        'display_order',
        'start_date',
        'end_date',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    public function routers()
    {
        return $this->belongsToMany(Router::class, 'captive_ad_router');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    public function scopeForRouter($query, $routerId)
    {
        return $query->where(function ($q) use ($routerId) {
            $q->whereHas('routers', function ($r) use ($routerId) {
                $r->where('router_id', $routerId);
            })->orWhereDoesntHave('routers'); // Show ads with no router restriction
        });
    }
}