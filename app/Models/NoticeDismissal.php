<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoticeDismissal extends Model
{
    protected $table = 'notice_dismissals';
    
    public $timestamps = false;

    protected $fillable = [
        'notice_id',
        'user_id',
        'dismissed_at',
    ];

    protected $casts = [
        'dismissed_at' => 'datetime',
    ];

    public function notice()
    {
        return $this->belongsTo(NoticeBoard::class, 'notice_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}