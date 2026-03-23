<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationDimension extends Model
{
    protected $table = 'evaluation_dimensions';

    protected $fillable = [
        'evaluation_id',
        'dimension_id',
        'ats_match_cv',
        'ats_match_li',
        'evidence_cv',
        'evidence_li',
        'fw_listed',
        'fw_applied',
        'value_signal',
        'jd_weight',
        'required_level',
        'must_have',
        'final_dimension_score',
        'gap_type',
        'rec_short',
        'rec_near',
        'rec_long',
    ];

    protected $casts = [
        'ats_match_cv' => 'integer',
        'ats_match_li' => 'integer',
        'evidence_cv' => 'integer',
        'evidence_li' => 'integer',
        'fw_listed' => 'integer',
        'fw_applied' => 'integer',
        'jd_weight' => 'integer',
        'must_have' => 'boolean',
        'final_dimension_score' => 'decimal:2',
    ];

    /**
     * Get the evaluation.
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    /**
     * Get the dimension.
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class);
    }
}
