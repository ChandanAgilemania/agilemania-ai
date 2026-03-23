<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvidenceRubric extends Model
{
    protected $table = 'evidence_rubric';

    protected $fillable = [
        'focus_area_id',
        'dimension_id',
        'level0_absent',
        'level1_keyword_only',
        'level2_responsibility',
        'level3_outcome_metric',
        'level4_ownership_tradeoff_metric',
        'seniority_band_hint',
        'scoring_notes',
    ];

    /**
     * Get the focus area.
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }
}
