<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JdDimensionWeight extends Model
{
    protected $table = 'jd_dimension_weights';

    protected $fillable = [
        'jd_cluster_id',
        'dimension_id',
        'jd_weight',
        'required_level',
        'must_have',
        'frequency_score',
    ];

    protected $casts = [
        'jd_weight' => 'integer',
        'must_have' => 'boolean',
        'frequency_score' => 'decimal:2',
    ];

    /**
     * Get the JD cluster.
     */
    public function jdCluster(): BelongsTo
    {
        return $this->belongsTo(JdCluster::class);
    }

    /**
     * Get the dimension.
     */
    public function dimension(): BelongsTo
    {
        return $this->belongsTo(Dimension::class);
    }
}
