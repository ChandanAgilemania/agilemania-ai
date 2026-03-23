<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'linkedin_url',
        'cv_path',
        'photo_path',
        'focus_area',
        'target_role',
        'location',
        'parsed_name',
        'parsed_age',
        'parsed_phone',
        'parsed_mobile_country_code',
        'parsed_email',
        'parsed_experience_years',
        'parsed_qualification',
        'parsed_institute',
        'parsed_job_title',
        'parsed_certifications',
        'raw_parse_response',
        'status',
    ];

    protected $casts = [
        'parsed_certifications' => 'array',
        'raw_parse_response' => 'array',
        'parsed_experience_years' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
