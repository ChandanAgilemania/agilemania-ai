<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromptVersion extends Model
{
    protected $table = 'prompt_versions';

    protected $fillable = [
        'engine_type',
        'focus_area_id',
        'version',
        'model_name',
        'temperature',
        'prompt_content',
        'scoring_logic_version',
        'is_active',
    ];

    protected $casts = [
        'temperature' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the focus area (optional).
     */
    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Scope: only active prompt versions.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
