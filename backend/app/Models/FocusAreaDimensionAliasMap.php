<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FocusAreaDimensionAliasMap extends Model
{
    protected $table = 'focus_area_dimension_alias_map';

    protected $fillable = [
        'focus_area_code',
        'dimension_alias',
        'dimension_code',
    ];
}
