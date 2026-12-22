<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningResult extends Model
{
    protected $fillable = [
        'application_id',
        'job_id',
        'candidate_id',
        'resume_id',
        'ai_model_version_id',
        'scoring_configuration_id',
        'overall_score',
        'matched_skills',
        'missing_required_skills',
        'additional_relevant_skills',
        'strengths',
        'skill_gaps',
        'limitations',
        'explanation_summary',
        'is_latest',
        'screened_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'float',
            'matched_skills' => 'array',
            'missing_required_skills' => 'array',
            'additional_relevant_skills' => 'array',
            'strengths' => 'array',
            'skill_gaps' => 'array',
            'limitations' => 'array',
            'is_latest' => 'boolean',
            'screened_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function aiModelVersion(): BelongsTo
    {
        return $this->belongsTo(AiModelVersion::class);
    }

    public function scoringConfiguration(): BelongsTo
    {
        return $this->belongsTo(ScoringConfiguration::class);
    }

    public function breakdowns(): HasMany
    {
        return $this->hasMany(ScreeningScoreBreakdown::class);
    }
}
