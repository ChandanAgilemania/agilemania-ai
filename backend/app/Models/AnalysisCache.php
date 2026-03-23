<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisCache extends Model
{
    protected $table = 'analysis_cache';

    protected $fillable = [
        'user_id',
        'linkedin_url',
        'focus_area_code',
        'target_role',
        'target_country',
        'input_hash',
        'role_readiness_index',
        'seniority_level',
        'skill_gap_report',
        'improved_cv',
        'improved_linkedin',
        'tokens_used',
        'model_version',
    ];

    protected $casts = [
        'role_readiness_index' => 'decimal:2',
        'skill_gap_report' => 'array',
        'tokens_used' => 'integer',
    ];

    /**
     * Get the user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
