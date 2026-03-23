<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CvVariant extends Model
{
    protected $table = 'cv_variants';

    protected $fillable = [
        'evaluation_id',
        'variant',
        'content_text',
        'storage_uri',
    ];

    /**
     * Get the evaluation.
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
