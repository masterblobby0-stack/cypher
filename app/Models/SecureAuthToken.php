<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecureAuthToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'refresh_token_hash',
        'ip_address',
        'user_agent_hash',
        'device_fingerprint',
        'intended_url',
        'type',
        'expires_at',
        'refresh_expires_at',
        'used_at',
        'revoked_at',
        'created_from_ip',
        'used_from_ip',
        'use_count',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'refresh_expires_at' => 'datetime',
        'used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    protected $hidden = [
        'token_hash',
        'refresh_token_hash',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
