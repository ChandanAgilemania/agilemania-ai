<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningGoal extends Model
{
    protected $table = 'learning_goals';

    protected $fillable = [
        'focus_area_id',
        'core',
        'agile',
        'ai',
        'mentoring',
        'coaching',
    ];

    public function focusArea(): BelongsTo
    {
        return $this->belongsTo(FocusArea::class);
    }

    /**
     * Split a multi-line text field into an array of items.
     */
    public function toItemsArray(string $field): array
    {
        $value = $this->{$field} ?? '';
        if (empty(trim($value))) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", $value)),
            fn($item) => !empty($item)
        ));
    }
}
