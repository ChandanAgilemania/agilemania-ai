<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrsScan extends Model
{
    protected $table = 'crs_scans';

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'answers_json',
        'd1_score',
        'd2_score',
        'd3_score',
        'd4_score',
        'd5_score',
        'd6_score',
        'final_risk_score',
        'risk_band',
        'top_risk_drivers',
        'protective_strengths',
        'confidence_signal',
        'report_json',
        'status',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'answers_json' => 'array',
        'top_risk_drivers' => 'array',
        'protective_strengths' => 'array',
        'report_json' => 'array',
        'd1_score' => 'decimal:2',
        'd2_score' => 'decimal:2',
        'd3_score' => 'decimal:2',
        'd4_score' => 'decimal:2',
        'd5_score' => 'decimal:2',
        'd6_score' => 'decimal:2',
        'final_risk_score' => 'decimal:2',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
