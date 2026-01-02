<?php
// app/Models/AIModel.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIModel extends Model
{
    protected $table = 'ai_models';
    
    protected $fillable = [
        'model_type',
        'model_name',
        'version',
        'model_data',
        'hyperparameters',
        'metrics',
        'accuracy',
        'trained_at',
        'last_used_at',
        'training_samples',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'hyperparameters' => 'array',
        'metrics' => 'array',
        'trained_at' => 'datetime',
        'last_used_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function predictions()
    {
        return $this->hasMany(AIPrediction::class, 'model_id');
    }

    public static function getActiveModel(string $type, int $createdBy): ?self
    {
        return self::where('model_type', $type)
            ->where('created_by', $createdBy)
            ->where('is_active', true)
            ->orderBy('accuracy', 'desc')
            ->first();
    }
}