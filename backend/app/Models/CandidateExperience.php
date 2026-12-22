<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateExperience extends Model
{
    protected $table = 'candidate_experience';

    protected $fillable = [
        'candidate_id',
        'resume_id',
        'company',
        'job_title',
        'start_date',
        'end_date',
        'duration_months',
        'is_current',
        'responsibilities',
        'achievements',
        'technologies',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'is_current' => 'boolean',
            'technologies' => 'array',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
