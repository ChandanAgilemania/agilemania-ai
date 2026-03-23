<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrsQuestion extends Model
{
    protected $table = 'crs_questions';

    protected $fillable = [
        'section_number',
        'section_name',
        'question_number',
        'question_text',
        'options',
        'is_profile_only',
        'is_optional',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'is_profile_only' => 'boolean',
        'is_optional' => 'boolean',
    ];

    public function scopeBySection($query, int $section)
    {
        return $query->where('section_number', $section);
    }
}
