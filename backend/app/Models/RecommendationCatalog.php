<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendationCatalog extends Model
{
    protected $table = 'recommendation_catalog';

    protected $fillable = [
        'focus_area_code',
        'dimension_alias',
        'dimension_code',
        'gap_type',
        'short_term_fix',
        'near_term_plan',
        'long_term_proof_builder',
        'suggested_certifications',
        'agilemania_mapping',
        'mentoring_option',
        'content_portfolio_idea',
        'notes',
    ];
}
