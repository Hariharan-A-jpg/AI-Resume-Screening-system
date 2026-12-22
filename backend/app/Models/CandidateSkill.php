<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateSkill extends Model
{
    protected $fillable = [
        'candidate_id',
        'resume_id',
        'skill_name',
        'normalized_name',
        'category',
        'proficiency',
        'years_used',
    ];

    protected function casts(): array
    {
        return [
            'years_used' => 'float',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
