<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $table = 'reports';

    protected $fillable = [
        'evaluation_id',
        'report_type',
        'format',
        'storage_uri',
        'content_text',
        'content_json',
        'version',
    ];

    protected $casts = [
        'content_json' => 'array',
    ];

    /**
     * Get the evaluation.
     */
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
