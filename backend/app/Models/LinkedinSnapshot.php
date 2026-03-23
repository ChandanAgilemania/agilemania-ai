<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkedinSnapshot extends Model
{
    public $timestamps = false;

    protected $table = 'linkedin_snapshots';

    protected $fillable = [
        'user_id',
        'source',
        'headline',
        'about',
        'experience',
        'skills',
        'raw_json',
        'sha256',
        'captured_at',
    ];

    protected $casts = [
        'raw_json' => 'array',
        'captured_at' => 'datetime',
    ];

    /**
     * Get the user who owns this snapshot.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
