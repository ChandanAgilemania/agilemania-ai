<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JdCluster extends Model
{
    protected $table = 'jd_clusters';

    protected $fillable = [
        'run_week',
        'focus_area_id',
        'country',
        'job_count',
        'top_keywords',
        'industries',
        'company_type_mix',
    ];

    protected $casts = [
        'run_week' => 'date',
        'job_count' => 'integer',
        'top_keywords' => 'array',
        'industries' => 'array',
        'company_type_mix' => 'array',
    ];

    /**
     * Get the focus area.
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Get the dimension weights for this cluster.
     */
    public function dimensionWeights(): HasMany
    {
        return $this->hasMany(JdDimensionWeight::class);
    }
}
