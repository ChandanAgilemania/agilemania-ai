<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskLayerRule extends Model
{
    protected $table = 'risk_layer_rules';

    protected $fillable = [
        'risk_type',
        'trigger_condition',
        'severity',
        'detection_hint',
        'recommendation_type',
        'notes',
    ];

    protected $casts = [
        'severity' => 'integer',
    ];
}
