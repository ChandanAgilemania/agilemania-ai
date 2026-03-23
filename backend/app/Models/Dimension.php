<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dimension extends Model
{
    protected $table = 'dimensions';

    public $timestamps = false;

    protected $fillable = [
        'focus_area_id',
        'code',
        'name',
    ];

    /**
     * Get the focus area this dimension belongs to.
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Get the focus area dimension pivots for this dimension.
     */
    public function focusAreaDimensions(): HasMany
    {
        return $this->hasMany(FocusAreaDimension::class);
    }

    /**
     * Get the evaluation dimension scores for this dimension.
     */
    public function evaluationDimensions(): HasMany
    {
        return $this->hasMany(EvaluationDimension::class);
    }

    /**
     * Get JD dimension weights for this dimension.
     */
    public function jdDimensionWeights(): HasMany
    {
        return $this->hasMany(JdDimensionWeight::class);
    }
}
