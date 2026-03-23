<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NarrativeBuild extends Model
{
    protected $table = 'narrative_builds';

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'evaluation_id',
        'user_id',
        'status',
        'progress_step',
        'error_message',
        'narrative_json',
        'prompt_version',
        'model_name',
        'tokens_used',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'narrative_json' => 'array',
        'tokens_used' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
