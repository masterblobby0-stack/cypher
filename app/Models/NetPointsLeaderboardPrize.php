<?php
// app/Models/NetPointsLeaderboardPrize.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NetPointsLeaderboardPrize extends Model
{
    protected $table = 'netpoints_leaderboard_prizes';
    
    protected $fillable = [
        'created_by',
        'position',
        'prize_name',
        'prize_description',
        'prize_type',
        'prize_value',
        'is_active',
    ];

    protected $casts = [
        'position' => 'integer',
        'prize_value' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}