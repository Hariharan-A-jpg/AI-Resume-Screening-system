<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'created_by',
        'scoring_configuration_id',
        'title',
        'department',
        'description',
        'required_education',
        'min_experience_years',
        'max_experience_years',
        'employment_type',
        'location',
        'salary_min',
        'salary_max',
        'salary_currency',
        'vacancies',
        'application_deadline',
        'status',
        'extracted_requirements',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'min_experience_years' => 'float',
            'max_experience_years' => 'float',
            'salary_min' => 'float',
            'salary_max' => 'float',
            'vacancies' => 'integer',
            'application_deadline' => 'date',
            'extracted_requirements' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scoringConfiguration(): BelongsTo
    {
        return $this->belongsTo(ScoringConfiguration::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(JobSkill::class);
    }

    public function requiredSkills(): HasMany
    {
        return $this->hasMany(JobSkill::class)->where('requirement_level', 'required');
    }

    public function preferredSkills(): HasMany
    {
        return $this->hasMany(JobSkill::class)->where('requirement_level', 'preferred');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function screeningResults(): HasMany
    {
        return $this->hasMany(ScreeningResult::class);
    }
}
