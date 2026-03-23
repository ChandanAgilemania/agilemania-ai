<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FocusAreaDimension extends Model
{
    protected $table = 'focus_area_dimensions';

    protected $fillable = [
        'focus_area_id',
        'dimension_id',
        'ats_skills_area',
        'value_text',
        'evidence_expected',
        'frameworks',
        'ats_weight',
        'capability_weight',
        'ai_relevance_weight',
        'seniority_signal',
        'must_have',
        'industry_sensitivity',
    ];

    protected $casts = [
        'ats_weight' => 'integer',
        'capability_weight' => 'integer',
        'ai_relevance_weight' => 'integer',
        'must_have' => 'boolean',
    ];

    /**
     * Get the focus area.
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Get the dimension.
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class);
    }
}
