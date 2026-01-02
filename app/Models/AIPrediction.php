<?php
// app/Models/AIPrediction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIPrediction extends Model
{
    protected $fillable = [
        'model_id',
        'prediction_type',
        'prediction_date',
        'target_date',
        'predicted_value',
        'actual_value',
        'confidence',
        'prediction_details',
        'created_by',
    ];

    protected $casts = [
        'prediction_date' => 'date',
        'target_date' => 'date',
        'prediction_details' => 'array',
    ];

    public function model()
    {
        return $this->belongsTo(AIModel::class, 'model_id');
    }
}