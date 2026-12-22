<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningScoreBreakdown extends Model
{
    protected $fillable = [
        'screening_result_id',
        'category',
        'raw_score',
        'weight',
        'weighted_score',
        'explanation',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'float',
            'weight' => 'float',
            'weighted_score' => 'float',
            'details' => 'array',
        ];
    }

    public function screeningResult(): BelongsTo
    {
        return $this->belongsTo(ScreeningResult::class);
    }
}
