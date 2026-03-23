<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FocusArea extends Model
{
    protected $table = 'focus_areas';

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the dimensions associated with this focus area.
     */
    public function focusAreaDimensions(): HasMany
    {
        return $this->hasMany(FocusAreaDimension::class);
    }

    /**
     * Get the evaluations for this focus area.
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    /**
     * Get evidence rubric entries for this focus area.
     */
    public function evidenceRubrics(): HasMany
    {
        return $this->hasMany(EvidenceRubric::class);
    }

    /**
     * Get JD clusters for this focus area.
     */
    public function jdClusters(): HasMany
    {
        return $this->hasMany(JdCluster::class);
    }

    /**
     * Get the learning goal for this focus area.
     */
    public function learningGoal(): HasOne
    {
        return $this->hasOne(LearningGoal::class);
    }

    /**
     * Scope: only active focus areas.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
