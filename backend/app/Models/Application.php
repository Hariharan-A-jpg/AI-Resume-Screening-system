<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'job_id',
        'candidate_id',
        'resume_id',
        'status',
        'screening_status',
        'human_review_status',
        'overall_score',
        'rank_position',
        'is_shortlisted',
        'interview_scheduled_at',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'float',
            'rank_position' => 'integer',
            'is_shortlisted' => 'boolean',
            'interview_scheduled_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
        ];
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function screeningResults(): HasMany
    {
        return $this->hasMany(ScreeningResult::class);
    }

    public function latestScreening(): HasOne
    {
        return $this->hasOne(ScreeningResult::class)->where('is_latest', true);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(CandidateStatusHistory::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(RecruiterNote::class);
    }
}
